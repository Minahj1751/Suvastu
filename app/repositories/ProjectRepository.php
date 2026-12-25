<?php
final class ProjectRepository
{
    private const CATEGORIES = ['residential', 'commercial', 'residential_commercial'];
    private const STATUSES = ['ongoing', 'upcoming', 'completed'];

    public static function categories(): array { return self::CATEGORIES; }
    public static function statuses(): array { return self::STATUSES; }

    /** Distinct locations used by published projects for public search filters. */
    public static function publicLocations(): array
    {
        return array_column(Database::all(
            "SELECT DISTINCT location_name FROM projects
             WHERE is_published = 1 AND TRIM(location_name) <> ''
             ORDER BY location_name"
        ), 'location_name');
    }

    /** Public listing: published only, optional filters + location-only search. */
    public static function publicList(array $filters, int $page, int $perPage): array
    {
        $where = ['p.is_published = 1'];
        $params = [];

        if (!empty($filters['category']) && in_array($filters['category'], self::CATEGORIES, true)) {
            $where[] = 'p.category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'p.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['location'])) {
            if (!empty($filters['location_exact'])) {
                $where[] = 'p.location_name = ?';
                $params[] = $filters['location'];
            } else {
                $where[] = 'p.location_name LIKE ?';
                $params[] = '%' . $filters['location'] . '%';
            }
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)(Database::one("SELECT COUNT(*) c FROM projects p WHERE $whereSql", $params)['c'] ?? 0);
        $offset = ($page - 1) * $perPage;

        $rows = Database::all(
            "SELECT p.id, p.name, p.slug, p.category, p.status, p.location_name,
                    p.land_size, p.apartment_size, p.bedrooms, p.bathrooms, p.balconies,
                    p.short_description, LEFT(p.description, 500) AS description_excerpt,
                    p.cover_image, p.created_at
             FROM projects p WHERE $whereSql
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );
        foreach ($rows as &$r) $r += self::coverFields($r['cover_image']);
        unset($r);
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function findPublic(int $id): ?array
    {
        $p = Database::one('SELECT * FROM projects WHERE id = ? AND is_published = 1', [$id]);
        if (!$p) return null;
        return self::withMedia($p);
    }

    public static function findPublicBySlug(string $slug): ?array
    {
        $p = Database::one('SELECT * FROM projects WHERE slug = ? AND is_published = 1', [$slug]);
        if (!$p) return null;
        return self::withMedia($p);
    }

    /** Everything the public project page needs: gallery, brochure, units, next project. */
    public static function publicDetail(array $p): array
    {
        unset($p['created_by']); // never leak internal fields publicly
        if (!empty($p['brochure_path'])) {
            $p['brochure_url'] = url('api/v1/file.php?path=' . rawurlencode($p['brochure_path']));
        }
        $floorPlans = self::floorPlanImages((int)$p['id']);
        if (!empty($p['floor_plan_image']) && !in_array($p['floor_plan_image'], array_column($floorPlans, 'image_path'), true)) {
            array_unshift($floorPlans, ['id' => null, 'image_path' => $p['floor_plan_image'], 'sort_order' => 0]);
        }
        $p['floor_plan_images'] = array_map(static function (array $image): array {
            $image['image_url'] = url('api/v1/file.php?path=' . rawurlencode($image['image_path']));
            return $image;
        }, $floorPlans);
        $p['floor_plan_url'] = $p['floor_plan_images'][0]['image_url'] ?? null;
        $p['google_map_embed_url'] = ProjectInput::googleMapEmbedUrl($p['google_map_embed_url'] ?? null);
        $p['units'] = self::units((int)$p['id']);
        $next = self::nextPublished((int)$p['id']);
        $p['next'] = $next && (int)$next['id'] !== (int)$p['id'] ? $next : null;
        return $p;
    }

    /** Attach gallery images and responsive image URLs. */
    private static function withMedia(array $p): array
    {
        $p += self::coverFields($p['cover_image']);
        $p['images'] = array_map(function (array $im): array {
            $im['image_url'] = url('api/v1/file.php?path=' . rawurlencode($im['image_path']));
            $im['image_large'] = ImageService::url($im['image_path'], 1800);
            $im['image_srcset'] = ImageService::srcset($im['image_path']);
            return $im;
        }, self::images((int)$p['id']));
        return $p;
    }

    private static function coverFields(?string $path): array
    {
        return [
            'cover_image_url' => self::coverUrl($path),
            'cover_image_large' => ImageService::url($path, 1800),
            'cover_image_srcset' => ImageService::srcset($path),
        ];
    }

    /** Next published project (by id order) for the "next project" footer link. */
    public static function nextPublished(int $id): ?array
    {
        $p = Database::one(
            'SELECT id, name, slug, location_name, cover_image FROM projects
             WHERE is_published = 1 AND id > ? ORDER BY id ASC LIMIT 1',
            [$id]
        ) ?: Database::one(
            'SELECT id, name, slug, location_name, cover_image FROM projects
             WHERE is_published = 1 ORDER BY id ASC LIMIT 1',
            []
        );
        if ($p) $p += self::coverFields($p['cover_image']);
        return $p;
    }

    /** Units belonging to a project (empty array if table/feature absent). */
    public static function units(int $projectId): array
    {
        try {
            return Database::all(
                'SELECT * FROM units WHERE project_id = ? ORDER BY floor, unit_number',
                [$projectId]
            );
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Admin view: all projects regardless of published flag. */
    public static function adminList(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['category'])) { $where[] = 'category = ?'; $params[] = $filters['category']; }
        if (!empty($filters['status'])) { $where[] = 'status = ?'; $params[] = $filters['status']; }
        if (isset($filters['published']) && $filters['published'] !== '') {
            $where[] = 'is_published = ?'; $params[] = (int)$filters['published'];
        }
        $w = implode(' AND ', $where);
        return Database::all(
            "SELECT id, name, slug, category, status, location_name, cover_image, is_published, created_at
             FROM projects WHERE $w ORDER BY id DESC LIMIT 500",
            $params
        );
    }

    public static function findAny(int $id): ?array
    {
        $p = Database::one('SELECT * FROM projects WHERE id = ?', [$id]);
        if ($p) {
            $p['images'] = self::images($id);
            $p['floor_plan_images'] = self::floorPlanImages($id);
            if (!empty($p['floor_plan_image']) && !in_array($p['floor_plan_image'], array_column($p['floor_plan_images'], 'image_path'), true)) {
                array_unshift($p['floor_plan_images'], ['id' => null, 'image_path' => $p['floor_plan_image'], 'sort_order' => 0]);
            }
        }
        return $p;
    }

    public static function create(array $d, int $adminId): int
    {
        return (int)Database::insert(
            'INSERT INTO projects (name, slug, category, status, location_name, short_description,
                description, cover_image, brochure_path, is_published, tagline, unit_sizes,
                storeys, meta_title, meta_description, building_type, facing, land_size,
                apartment_size, bedrooms, bathrooms, balconies, available_floors,
                expected_handover, floor_plan_image, google_map_embed_url, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['slug'], $d['category'], $d['status'], $d['location_name'],
             $d['short_description'], $d['description'], $d['cover_image'],
             $d['brochure_path'] ?? null, $d['is_published'], $d['tagline'] ?? null, $d['unit_sizes'] ?? null,
             $d['storeys'] ?? null, $d['meta_title'] ?? null, $d['meta_description'] ?? null,
             $d['building_type'] ?? null, $d['facing'] ?? null, $d['land_size'] ?? null,
             $d['apartment_size'] ?? null, $d['bedrooms'] ?? null, $d['bathrooms'] ?? null,
             $d['balconies'] ?? null, $d['available_floors'] ?? null, $d['expected_handover'] ?? null,
             $d['floor_plan_image'] ?? null, $d['google_map_embed_url'] ?? null, $adminId]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::run(
            'UPDATE projects SET name=?, slug=?, category=?, status=?, location_name=?,
                short_description=?, description=?, cover_image=?, brochure_path=?, is_published=?,
                tagline=?, unit_sizes=?, storeys=?, meta_title=?, meta_description=?,
                building_type=?, facing=?, land_size=?, apartment_size=?, bedrooms=?, bathrooms=?,
                balconies=?, available_floors=?, expected_handover=?, floor_plan_image=?,
                google_map_embed_url=? WHERE id=?',
            [$d['name'], $d['slug'], $d['category'], $d['status'], $d['location_name'],
             $d['short_description'], $d['description'], $d['cover_image'],
             $d['brochure_path'] ?? null, $d['is_published'], $d['tagline'] ?? null, $d['unit_sizes'] ?? null,
             $d['storeys'] ?? null, $d['meta_title'] ?? null, $d['meta_description'] ?? null,
             $d['building_type'] ?? null, $d['facing'] ?? null, $d['land_size'] ?? null,
             $d['apartment_size'] ?? null, $d['bedrooms'] ?? null, $d['bathrooms'] ?? null,
             $d['balconies'] ?? null, $d['available_floors'] ?? null, $d['expected_handover'] ?? null,
             $d['floor_plan_image'] ?? null, $d['google_map_embed_url'] ?? null, $id]
        );
    }

    public static function delete(int $id): void
    {
        // Project media rows cascade via their foreign keys.
        Database::run('DELETE FROM projects WHERE id = ?', [$id]);
    }

    public static function uniqueSlug(string $base, int $excludeId = 0): string
    {
        $slug = slugify($base);
        $candidate = $slug;
        $i = 2;
        while (Database::one('SELECT id FROM projects WHERE slug = ? AND id != ?', [$candidate, $excludeId])) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    public static function images(int $projectId): array
    {
        return Database::all(
            'SELECT id, image_path, alt_text, sort_order FROM project_images WHERE project_id = ? ORDER BY sort_order, id',
            [$projectId]
        );
    }

    public static function addImage(int $projectId, string $path, ?string $alt, int $order): int
    {
        return (int)Database::insert(
            'INSERT INTO project_images (project_id, image_path, alt_text, sort_order) VALUES (?, ?, ?, ?)',
            [$projectId, $path, $alt, $order]
        );
    }

    public static function deleteImage(int $imageId, int $projectId): ?string
    {
        $img = Database::one('SELECT * FROM project_images WHERE id = ? AND project_id = ?', [$imageId, $projectId]);
        if (!$img) return null;
        Database::run('DELETE FROM project_images WHERE id = ?', [$imageId]);
        return $img['image_path'];
    }

    public static function floorPlanImages(int $projectId): array
    {
        return Database::all(
            'SELECT id, image_path, sort_order FROM project_floor_plan_images WHERE project_id = ? ORDER BY sort_order, id',
            [$projectId]
        );
    }

    public static function addFloorPlanImage(int $projectId, string $path, int $order): int
    {
        return (int)Database::insert(
            'INSERT INTO project_floor_plan_images (project_id, image_path, sort_order) VALUES (?, ?, ?)',
            [$projectId, $path, $order]
        );
    }

    public static function deleteFloorPlanImage(int $imageId, int $projectId): ?string
    {
        $image = Database::one(
            'SELECT image_path FROM project_floor_plan_images WHERE id = ? AND project_id = ?',
            [$imageId, $projectId]
        );
        if (!$image) return null;
        Database::run('DELETE FROM project_floor_plan_images WHERE id = ? AND project_id = ?', [$imageId, $projectId]);
        return $image['image_path'];
    }

    public static function coverUrl(?string $path): ?string
    {
        if (!$path) return null;
        // Public asset paths (e.g. seeded design images) are served directly
        if (str_starts_with($path, 'assets/')) return url($path);
        return url('api/v1/file.php?path=' . rawurlencode($path));
    }

    public static function counts(): array
    {
        $row = Database::one(
            'SELECT COUNT(*) total,
                    SUM(is_published = 1) published,
                    SUM(category = "residential") residential,
                    SUM(category = "commercial") commercial,
                    SUM(category = "residential_commercial") res_com
             FROM projects'
        );
        return $row ?: ['total' => 0];
    }
}
