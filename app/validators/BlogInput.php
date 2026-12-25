<?php
/** Validates + normalizes a blog create/update payload. Returns [data, errors]. */
final class BlogInput
{
    public static function validate(array $in): array
    {
        $errors = [];
        $title = Validators::str($in['title'] ?? null, 200);
        $excerpt = Validators::str($in['excerpt'] ?? null, 500);
        $author = Validators::str($in['author'] ?? null, 120);
        $metaTitle = Validators::str($in['meta_title'] ?? null, 190);
        $metaDescription = Validators::str($in['meta_description'] ?? null, 300);
        $status = Validators::in($in['status'] ?? null, BlogRepository::STATUSES) ?? 'draft';
        $featured = in_array($in['is_featured'] ?? null, [1, '1', true, 'true', 'on'], true) ? 1 : 0;

        // Slug: optional on create (generated from title), editable afterwards.
        $slug = null;
        if (isset($in['slug']) && is_string($in['slug']) && trim($in['slug']) !== '') {
            $slug = strtolower(trim($in['slug']));
            $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
            if ($slug === '' || strlen($slug) > 220) {
                $errors['slug'] = 'Slug may only contain letters, numbers and dashes (max 220 chars).';
            }
        }

        // Category: optional, must reference an existing category.
        $categoryId = null;
        $rawCat = $in['category_id'] ?? null;
        if ($rawCat !== null && $rawCat !== '' && $rawCat !== '0') {
            $categoryId = filter_var($rawCat, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($categoryId === false || !BlogRepository::category((int)$categoryId)) {
                $errors['category_id'] = 'Please choose a valid category.';
            } else {
                $categoryId = (int)$categoryId;
            }
        }

        // Published date: datetime-local input -> 'Y-m-d H:i:s'.
        $publishedAt = null;
        $rawDate = trim((string)($in['published_at'] ?? ''));
        if ($rawDate !== '') {
            $ts = strtotime(str_replace('T', ' ', $rawDate));
            if ($ts === false) {
                $errors['published_at'] = 'Enter a valid date and time.';
            } else {
                $publishedAt = date('Y-m-d H:i:s', $ts);
            }
        }

        if (!$title) $errors['title'] = 'Blog title is required (max 200 chars).';
        if (!$excerpt) $errors['excerpt'] = 'A short description is required (max 500 chars).';

        [$galleryPaths, $galleryError] = self::galleryPaths($in);
        if ($galleryError) $errors['gallery'] = $galleryError;

        return [[
            'title' => $title,
            'slug' => $slug,
            'category_id' => $categoryId,
            'excerpt' => $excerpt,
            'content' => is_string($in['content'] ?? null) ? $in['content'] : '',
            'author' => $author,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'status' => $status,
            'is_featured' => $featured,
            'published_at' => $publishedAt,
            'gallery' => $galleryPaths ? json_encode($galleryPaths, JSON_UNESCAPED_SLASHES) : null,
        ], $errors];
    }

    /**
     * Resolve the gallery spec into stored paths.
     * Spec entries are either an existing stored path or "new:N" referencing
     * $_FILES['gallery_files'][N]. Returns [paths, error].
     */
    public static function galleryPaths(array $in): array
    {
        $spec = $in['gallery_spec'] ?? null;
        if (is_string($spec) && trim($spec) !== '') $spec = json_decode($spec, true);
        if (!is_array($spec) && isset($in['gallery'])) {
            // PATCH merges carry the stored JSON column through unchanged.
            $g = $in['gallery'];
            if (is_string($g)) $g = json_decode($g, true);
            $spec = is_array($g) ? $g : null;
        }
        if (!is_array($spec)) return [[], null];

        $newFiles = UploadService::uploadedFiles($_FILES['gallery_files'] ?? []);
        $paths = [];
        foreach (array_slice($spec, 0, 20) as $entry) {
            if (!is_string($entry) || $entry === '') continue;
            if (str_starts_with($entry, 'new:')) {
                $f = $newFiles[(int)substr($entry, 4)] ?? null;
                if (!$f) return [[], 'A gallery image could not be read. Please re-select it.'];
                $up = UploadService::storeImage($f, 'blogs/gallery');
                if (!$up['ok']) return [[], $up['error']];
                $paths[] = $up['path'];
                continue;
            }
            $p = str_replace('\\', '/', $entry);
            // Keep only paths that still resolve; silently drop anything else.
            if (str_contains($p, '..') || str_starts_with($p, '/')) continue;
            if (!(UploadService::resolve($p) || str_starts_with($p, 'assets/'))) continue;
            $paths[] = $p;
        }
        return [$paths, null];
    }
}
