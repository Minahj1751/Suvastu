<?php
final class SettingsRepository
{
    /** Settings editable by normal admin (non-sensitive, non-branding). */
    public const ADMIN_EDITABLE = ['contact_phone', 'contact_email', 'contact_address', 'footer_note'];
    /** Settings editable only by super admin. */
    public const SUPER_EDITABLE = ['site_name', 'tagline', 'logo_path', 'social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin', 'hero_title', 'hero_subtitle',
        'about_intro', 'about_what_we_do', 'about_approach',
        'about_md_eyebrow', 'about_md_heading', 'about_md_name', 'about_md_designation', 'about_md_message', 'about_md_image', 'about_md_show',
        'about_md2_eyebrow', 'about_md2_heading', 'about_md2_name', 'about_md2_designation',
        'about_md2_message', 'about_md2_image', 'about_md2_show',
        'landowner_intro',
        'company_address', 'office_hours', 'whatsapp_number', 'map_embed_url',
        'founded_year', 'stat_years', 'stat_projects', 'stat_residents',
        'meta_description_home', 'ga_measurement_id', 'gtm_id', 'meta_pixel_id',
        'seo_title_home', 'seo_title_projects', 'seo_desc_projects', 'seo_title_studio', 'seo_desc_studio',
        'seo_title_landmark', 'seo_desc_landmark', 'seo_title_about', 'seo_desc_about',
        'seo_title_contact', 'seo_desc_contact', 'seo_title_landowner', 'seo_desc_landowner',
        'google_site_verification', 'seo_redirects'];
    /** Settings the public website may read. Everything else stays in the admin. */
    public const PUBLIC_KEYS = [
        'site_name', 'tagline', 'hero_subtitle', 'about_intro', 'about_what_we_do',
        'about_approach', 'about_md_eyebrow', 'about_md_heading', 'about_md_name', 'about_md_designation', 'about_md_message', 'about_md_image', 'about_md_show',
        'about_md2_eyebrow', 'about_md2_heading', 'about_md2_name', 'about_md2_designation',
        'about_md2_message', 'about_md2_image', 'about_md2_show',
        'landowner_intro', 'contact_phone', 'contact_email',
        'contact_address', 'company_address', 'office_hours', 'whatsapp_number',
        'map_embed_url', 'founded_year', 'stat_years', 'stat_projects',
        'stat_residents', 'meta_description_home',
        'hero_mode', 'hero_video', 'hero_images', 'hero_show_subtitle', 'hero_show_title', 'hero_title',
        'landmark_hero_mode', 'landmark_hero_video', 'landmark_hero_images',
        'landmark_hero_name', 'landmark_hero_location', 'landmark_hero_description',
        'landmark_hero_show_name', 'landmark_hero_show_location', 'landmark_hero_show_desc',
        'logo_path', 'footer_note', 'social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin',
    ];
    /** Keys allowed to be longer than the default 2000 characters. */
    private const LONG_KEYS = ['seo_redirects' => 20000];

    public static function publicSettings(?array $all = null): array
    {
        return array_intersect_key($all ?? self::all(), array_flip(self::PUBLIC_KEYS));
    }

    public static function all(): array
    {
        $rows = Database::all('SELECT setting_key, setting_value FROM site_settings');
        $out = [];
        foreach ($rows as $r) $out[$r['setting_key']] = $r['setting_value'];
        return $out;
    }

    public static function get(string $key, $default = null)
    {
        $row = Database::one('SELECT setting_value FROM site_settings WHERE setting_key = ?', [$key]);
        return $row ? $row['setting_value'] : $default;
    }

    public static function set(string $key, ?string $value, int $adminId): void
    {
        Database::run(
            'INSERT INTO site_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
            [$key, $value, $adminId]
        );
    }

    /** Filter input to an allowlist of keys; returns [key => value]. */
    public static function filterEditable(array $input, array $allow): array
    {
        $out = [];
        foreach ($allow as $k) {
            if (array_key_exists($k, $input)) {
                $v = $input[$k];
                $out[$k] = is_string($v) ? mb_substr(trim($v), 0, self::LONG_KEYS[$k] ?? 2000) : null;
            }
        }
        return $out;
    }
}
