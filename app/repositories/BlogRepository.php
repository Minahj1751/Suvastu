<?php
/** Blog posts + categories. Public reads only ever see status = 'published'. */
final class BlogRepository
{
    public const STATUSES = ['draft', 'published', 'unpublished'];

    /* ================= Categories ================= */

    public static function categories(bool $withCounts = false): array
    {
        $sql = 'SELECT id, name, slug, created_at FROM blog_categories';
        if ($withCounts) {
            $sql = 'SELECT c.id, c.name, c.slug, c.created_at, COUNT(b.id) AS posts
                    FROM blog_categories c
                    LEFT JOIN blog_posts b ON b.category_id = c.id
                    GROUP BY c.id, c.name, c.slug, c.created_at
                    ORDER BY c.name';
        } else {
            $sql .= ' ORDER BY name';
        }
        return Database::all($sql);
    }

    public static function category(int $id): ?array
    {
        return Database::one('SELECT * FROM blog_categories WHERE id = ?', [$id]);
    }

    public static function categoryBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM blog_categories WHERE slug = ?', [$slug]);
    }

    public static function categorySlugExists(string $slug, int $excludeId = 0): bool
    {
        return (bool)Database::one('SELECT id FROM blog_categories WHERE slug = ? AND id != ?', [$slug, $excludeId]);
    }

    public static function createCategory(string $name, string $slug): int
    {
        return (int)Database::insert(
            'INSERT INTO blog_categories (name, slug) VALUES (?, ?)',
            [$name, $slug]
        );
    }

    public static function updateCategory(int $id, string $name, string $slug): void
    {
        Database::run('UPDATE blog_categories SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
    }

    public static function deleteCategory(int $id): void
    {
        Database::run('DELETE FROM blog_categories WHERE id = ?', [$id]);
    }

    public static function categoryUsage(int $id): int
    {
        return (int)(Database::one('SELECT COUNT(*) c FROM blog_posts WHERE category_id = ?', [$id])['c'] ?? 0);
    }

    public static function uniqueCategorySlug(string $base, int $excludeId = 0): string
    {
        $slug = slugify($base) ?: 'category';
        $candidate = $slug;
        $i = 2;
        while (self::categorySlugExists($candidate, $excludeId)) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    /* ================= Public reads ================= */

    /** Shared SELECT for public blog cards. */
    private const PUBLIC_FIELDS = 'b.id, b.title, b.slug, b.excerpt, b.image_path, b.author,
        b.published_at, b.created_at, b.is_featured, b.category_id,
        c.name AS category_name, c.slug AS category_slug';

    private const PUBLIC_JOINS = 'FROM blog_posts b LEFT JOIN blog_categories c ON c.id = b.category_id';

    /**
     * Published blogs with optional search (title/excerpt/content) and
     * category filter (slug). Ordered newest first.
     */
    public static function publicList(array $filters, int $page, int $perPage): array
    {
        $where = ["b.status = 'published'"];
        $params = [];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(b.title LIKE ? OR b.excerpt LIKE ? OR b.content LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $cat = trim((string)($filters['category'] ?? ''));
        if ($cat !== '') {
            $where[] = 'c.slug = ?';
            $params[] = $cat;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)(Database::one(
            'SELECT COUNT(*) c ' . self::PUBLIC_JOINS . ' WHERE ' . $whereSql,
            $params
        )['c'] ?? 0);

        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            'SELECT ' . self::PUBLIC_FIELDS . ' ' . self::PUBLIC_JOINS . '
             WHERE ' . $whereSql . '
             ORDER BY b.published_at DESC, b.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, $offset])
        );
        foreach ($rows as &$r) {
            $r += self::imageFields($r['image_path']);
            $r['date'] = self::dateLabel($r['published_at'] ?? $r['created_at']);
        }
        unset($r);

        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    /** Featured blog: newest published flagged post, else newest published post. */
    public static function featured(): ?array
    {
        $p = Database::one(
            "SELECT " . self::PUBLIC_FIELDS . " " . self::PUBLIC_JOINS . "
             WHERE b.status = 'published' AND b.is_featured = 1
             ORDER BY b.published_at DESC, b.id DESC LIMIT 1"
        ) ?: Database::one(
            "SELECT " . self::PUBLIC_FIELDS . " " . self::PUBLIC_JOINS . "
             WHERE b.status = 'published'
             ORDER BY b.published_at DESC, b.id DESC LIMIT 1"
        );
        if (!$p) return null;
        $p += self::imageFields($p['image_path']);
        $p['date'] = self::dateLabel($p['published_at'] ?? $p['created_at']);
        return $p;
    }

    /** One published blog by slug, with media fields. */
    public static function findPublicBySlug(string $slug): ?array
    {
        $p = Database::one(
            'SELECT b.*, c.name AS category_name, c.slug AS category_slug
             FROM blog_posts b LEFT JOIN blog_categories c ON c.id = b.category_id
             WHERE b.slug = ? AND b.status = \'published\' LIMIT 1',
            [$slug]
        );
        if (!$p) return null;
        $p['content'] = HtmlSanitizer::clean($p['content'] ?? '');
        $p['gallery'] = self::galleryImages($p['gallery'] ?? null);
        $p += self::imageFields($p['image_path']);
        $p['date'] = self::dateLabel($p['published_at'] ?? $p['created_at']);
        return $p;
    }

    /** Related published posts: same category first, never the current post. */
    public static function related(array $post, int $limit = 3): array
    {
        $same = [];
        if (!empty($post['category_id'])) {
            $same = Database::all(
                'SELECT ' . self::PUBLIC_FIELDS . ' ' . self::PUBLIC_JOINS . "
                 WHERE b.status = 'published' AND b.id != ? AND b.category_id = ?
                 ORDER BY b.published_at DESC, b.id DESC LIMIT ?",
                [(int)$post['id'], (int)$post['category_id'], $limit]
            );
        }
        if (count($same) < $limit) {
            $rest = Database::all(
                'SELECT ' . self::PUBLIC_FIELDS . ' ' . self::PUBLIC_JOINS . "
                 WHERE b.status = 'published' AND b.id != ? AND (b.category_id IS NULL OR b.category_id != ?)
                 ORDER BY b.published_at DESC, b.id DESC LIMIT ?",
                [(int)$post['id'], (int)($post['category_id'] ?? 0), $limit - count($same)]
            );
            $same = array_merge($same, $rest);
        }
        foreach ($same as &$r) {
            $r += self::imageFields($r['image_path']);
            $r['date'] = self::dateLabel($r['published_at'] ?? $r['created_at']);
        }
        unset($r);
        return $same;
    }

    /** Categories with published-post counts, for the public filter pills. */
    public static function publicCategories(): array
    {
        return Database::all(
            "SELECT c.id, c.name, c.slug, COUNT(b.id) AS posts
             FROM blog_categories c
             JOIN blog_posts b ON b.category_id = c.id AND b.status = 'published'
             GROUP BY c.id, c.name, c.slug
             ORDER BY c.name"
        );
    }

    /* ================= Admin reads ================= */

    public static function adminList(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['category_id'])) { $where[] = 'b.category_id = ?'; $params[] = (int)$filters['category_id']; }
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'b.status = ?'; $params[] = $filters['status'];
        }
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') { $where[] = 'b.title LIKE ?'; $params[] = '%' . $q . '%'; }
        $w = implode(' AND ', $where);
        return Database::all(
            'SELECT b.id, b.title, b.slug, b.author, b.status, b.is_featured, b.is_published,
                    b.image_path, b.published_at, b.created_at,
                    c.name AS category_name, c.slug AS category_slug
             FROM blog_posts b LEFT JOIN blog_categories c ON c.id = b.category_id
             WHERE ' . $w . ' ORDER BY b.id DESC LIMIT 500',
            $params
        );
    }

    public static function findAny(int $id): ?array
    {
        $row = Database::one(
            'SELECT b.*, c.name AS category_name, c.slug AS category_slug
             FROM blog_posts b LEFT JOIN blog_categories c ON c.id = b.category_id
             WHERE b.id = ? LIMIT 1',
            [$id]
        );
        if ($row) $row['gallery_paths'] = self::galleryPaths($row['gallery'] ?? null);
        return $row;
    }

    /* ================= Writes ================= */

    public static function create(array $d): int
    {
        return (int)Database::insert(
            'INSERT INTO blog_posts (title, slug, category_id, excerpt, content, image_path, gallery,
                author, meta_title, meta_description, is_published, status, is_featured, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['title'], $d['slug'], $d['category_id'], $d['excerpt'], $d['content'],
             $d['image_path'], $d['gallery'] ?? null, $d['author'], $d['meta_title'], $d['meta_description'],
             $d['status'] === 'published' ? 1 : 0, $d['status'], $d['is_featured'], $d['published_at']]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::run(
            'UPDATE blog_posts SET title=?, slug=?, category_id=?, excerpt=?, content=?, image_path=?, gallery=?,
                author=?, meta_title=?, meta_description=?, is_published=?, status=?, is_featured=?,
                published_at=? WHERE id=?',
            [$d['title'], $d['slug'], $d['category_id'], $d['excerpt'], $d['content'],
             $d['image_path'], $d['gallery'] ?? null, $d['author'], $d['meta_title'], $d['meta_description'],
             $d['status'] === 'published' ? 1 : 0, $d['status'], $d['is_featured'],
             $d['published_at'], $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM blog_posts WHERE id = ?', [$id]);
    }

    public static function slugExists(string $slug, int $excludeId = 0): bool
    {
        return (bool)Database::one('SELECT id FROM blog_posts WHERE slug = ? AND id != ?', [$slug, $excludeId]);
    }

    /** Unique slug for a blog title (or an explicitly supplied slug). */
    public static function uniqueSlug(string $base, int $excludeId = 0): string
    {
        $slug = slugify($base) ?: 'post';
        $candidate = $slug;
        $i = 2;
        while (self::slugExists($candidate, $excludeId)) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    /* ================= Helpers ================= */

    /** Raw stored paths from the gallery JSON column. */
    public static function galleryPaths($json): array
    {
        $paths = is_string($json) ? json_decode($json, true) : $json;
        if (!is_array($paths)) return [];
        return array_values(array_filter(array_map(
            static fn($p) => is_string($p) ? str_replace('\\', '/', $p) : null,
            array_slice($paths, 0, 20)
        ), static fn($p) => $p !== null && $p !== ''));
    }

    /** Gallery entries with responsive image URLs for public rendering. */
    public static function galleryImages($json): array
    {
        $out = [];
        foreach (self::galleryPaths($json) as $p) {
            $f = self::imageFields($p);
            if (empty($f['image_url'])) continue;
            $out[] = ['path' => $p] + $f;
        }
        return $out;
    }

    /** Responsive image URLs for a stored upload path (or public asset). */
    public static function imageFields(?string $path): array
    {
        if (!$path) return ['image_url' => null, 'image_large' => null, 'image_srcset' => null];
        return [
            'image_url'     => ProjectRepository::coverUrl($path),
            'image_large'   => ImageService::url($path, 1200),
            'image_srcset'  => ImageService::srcset($path),
            'image_thumb'   => ImageService::url($path, 480),
        ];
    }

    public static function dateLabel(?string $dt): string
    {
        if (!$dt) return '';
        $ts = strtotime($dt);
        return $ts ? date('j F Y', $ts) : '';
    }
}
