<?php
/** 301 redirects for addresses that existed on the previous website. */
final class RedirectService
{
    /** Redirect and exit when $path (no base path, any trailing slash) is a known old address. */
    public static function handle(string $path): void
    {
        $key = self::normalize($path);
        $rules = self::rules();
        if ($key === '/' || !isset($rules[$key])) return;

        $target = $rules[$key];
        $status = 301;
        if (str_starts_with($target, 'project:')) {
            $slug = self::projectSlug(substr($target, 8));
            $target = $slug ? '/project/' . $slug : '/projects.html';
            if (!$slug) $status = 302;
        }
        // The old listing page used ?filter_status=
        $status_filter = $_GET['filter_status'] ?? '';
        if ($target === '/projects.html' && in_array($status_filter, ProjectRepository::statuses(), true)) {
            $target .= '?status=' . $status_filter;
        }
        header('Location: ' . (preg_match('#^https?://#i', $target) ? $target : url($target)), true, $status);
        exit;
    }

    /** Built-in map plus "old => new" lines saved in Super Admin → SEO & Analytics (these win). */
    public static function rules(): array
    {
        $rules = require SUVASTU_APP . '/config/redirects.php';
        try {
            $rules = array_merge($rules, self::parse((string)SettingsRepository::get('seo_redirects', '')));
        } catch (Throwable $e) { /* database offline: built-in rules still apply */ }
        return $rules;
    }

    /** @return array<string,string> */
    public static function parse(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (!preg_match('/^\s*(\/\S+|https?:\/\/\S+)\s*(?:=>|->|,|\s)\s*(\/\S*|https?:\/\/\S+)\s*$/', $line, $m)) continue;
            $out[self::normalize((string)parse_url($m[1], PHP_URL_PATH))] = $m[2];
        }
        return $out;
    }

    private static function normalize(string $path): string
    {
        return '/' . strtolower(trim(rawurldecode($path), '/'));
    }

    private static function projectSlug(string $prefix): ?string
    {
        try {
            $row = Database::one(
                'SELECT slug FROM projects WHERE is_published = 1 AND (slug = ? OR slug LIKE ?) ORDER BY slug = ? DESC, id LIMIT 1',
                [$prefix, addcslashes($prefix, '%_\\') . '%', $prefix]
            );
            return $row['slug'] ?? null;
        } catch (Throwable $e) {
            return null;
        }
    }
}
