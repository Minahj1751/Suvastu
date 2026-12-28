<?php
/** Validates + normalizes a project create/update payload. Returns [data, errors]. */
final class ProjectInput
{
    public static function validate(array $in): array
    {
        $errors = [];
        $name = Validators::str($in['name'] ?? null, 190);
        $location = Validators::str($in['location_name'] ?? null, 190);
        $short = Validators::str($in['short_description'] ?? null, 500);
        $description = Validators::text($in['description'] ?? null, 20000);
        $category = Validators::in($in['category'] ?? null, ProjectRepository::categories());
        $status = Validators::in($in['status'] ?? null, ProjectRepository::statuses());
        $slug = isset($in['slug']) ? Validators::str($in['slug'], 220) : null;
        if ($slug !== null && !preg_match('/^[a-z0-9\-]+$/', $slug)) $slug = null;
        $published = isset($in['is_published']) ? (in_array($in['is_published'], [1, '1', true, 'true', 'on'], true) ? 1 : 0) : null;

        // Optional presentation + SEO fields (columns added by versioned database migrations)
        $tagline = Validators::str($in['tagline'] ?? null, 300);
        $unitSizes = Validators::str($in['unit_sizes'] ?? null, 300);
        $storeys = (int)($in['storeys'] ?? 0);
        $metaTitle = Validators::str($in['meta_title'] ?? null, 190);
        $metaDescription = Validators::str($in['meta_description'] ?? null, 300);
        $highlightFields = [];
        $highlightLimits = [
            'building_type' => 255,
            'facing' => 255,
            'land_size' => 255,
            'apartment_size' => 255,
            'bedrooms' => 100,
            'bathrooms' => 100,
            'balconies' => 100,
            'available_floors' => 2000,
            'expected_handover' => 100,
        ];
        foreach ($highlightLimits as $key => $max) {
            $raw = $in[$key] ?? null;
            $value = $key === 'available_floors'
                ? Validators::text($raw, $max)
                : Validators::str($raw, $max);
            $highlightFields[$key] = $value;
            if (($raw !== null && !is_string($raw)) || (is_string($raw) && trim($raw) !== '' && $value === null)) {
                $errors[$key] = ucfirst(str_replace('_', ' ', $key)) . " must be text of $max characters or fewer.";
            }
        }
        $rawMapUrl = $in['google_map_embed_url'] ?? null;
        $mapUrl = self::googleMapEmbedUrl($rawMapUrl);
        if (($rawMapUrl !== null && !is_string($rawMapUrl)) || (is_string($rawMapUrl) && trim($rawMapUrl) !== '' && $mapUrl === null)) {
            $errors['google_map_embed_url'] = 'Enter a supported HTTPS Google Maps embed URL or iframe code.';
        }
        foreach (['tagline' => [$tagline, 300], 'unit_sizes' => [$unitSizes, 300], 'meta_title' => [$metaTitle, 190], 'meta_description' => [$metaDescription, 300]] as $k => [$v, $max]) {
            if ($v === null && trim((string)($in[$k] ?? '')) !== '') $errors[$k] = ucfirst(str_replace('_', ' ', $k)) . " must be $max characters or fewer.";
        }
        if (!$name) $errors['name'] = 'Project name is required.';
        if (!$location) $errors['location_name'] = 'Location is required.';
        if (!$short) $errors['short_description'] = 'Short description is required (max 500 chars).';
        if (!$category) $errors['category'] = 'Category must be residential, commercial or residential_commercial.';
        if (!$status) $errors['status'] = 'Status must be ongoing, upcoming or completed.';

        return [[
            'name' => $name, 'slug' => $slug, 'category' => $category, 'status' => $status,
            'location_name' => $location, 'short_description' => $short,
            'description' => $description, 'is_published' => $published,
            'tagline' => $tagline, 'unit_sizes' => $unitSizes, 'storeys' => $storeys ?: null,
            'meta_title' => $metaTitle, 'meta_description' => $metaDescription,
        ] + $highlightFields + ['google_map_embed_url' => $mapUrl], $errors];
    }

    /** Accept only HTTPS URLs that point to supported Google Maps embed endpoints. */
    public static function googleMapEmbedUrl($value): ?string
    {
        $url = Validators::str($value, 2000);
        if ($url === null) return null;
        if (preg_match('~^\s*<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))[^>]*>\s*(?:</iframe\s*>)?\s*$~i', $url, $matches)) {
            $url = $matches[1] ?? '';
            if ($url === '') $url = $matches[2] ?? '';
            if ($url === '') $url = $matches[3] ?? '';
            $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = Validators::str($url, 2000);
        }
        if ($url === null || !filter_var($url, FILTER_VALIDATE_URL)) return null;
        $parts = parse_url($url);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['fragment'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        if (in_array($host, ['www.google.com', 'google.com'], true)
            && !empty($parts['query'])
            && preg_match('#^/maps/embed(?:/v1/(?:place|view|directions|search|streetview))?/?$#', $path)) {
            return $url;
        }

        if ($host === 'maps.google.com' && $path === '/maps') {
            parse_str($parts['query'] ?? '', $query);
            if (($query['output'] ?? '') === 'embed') return $url;
        }
        return null;
    }
}
