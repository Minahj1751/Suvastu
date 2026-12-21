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

        if (!$name) $errors['name'] = 'Project name is required.';
        if (!$location) $errors['location_name'] = 'Location is required.';
        if (!$short) $errors['short_description'] = 'Short description is required (max 500 chars).';
        if (!$category) $errors['category'] = 'Category must be residential, commercial or residential_commercial.';
        if (!$status) $errors['status'] = 'Status must be ongoing, upcoming or completed.';

        return [[
            'name' => $name, 'slug' => $slug, 'category' => $category, 'status' => $status,
            'location_name' => $location, 'short_description' => $short,
            'description' => $description, 'is_published' => $published,
        ], $errors];
    }
}
