<?php
final class SettingsRepository
{
    /** Settings editable by normal admin (non-sensitive, non-branding). */
    public const ADMIN_EDITABLE = ['contact_phone', 'contact_email', 'contact_address', 'footer_note'];
    /** Settings editable only by super admin. */
    public const SUPER_EDITABLE = ['site_name', 'tagline', 'logo_path', 'social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin', 'hero_title', 'hero_subtitle',
        'about_intro', 'about_what_we_do', 'about_approach',
        'about_md_name', 'about_md_designation', 'about_md_message',
        'landowner_intro',
        'company_address', 'office_hours', 'whatsapp_number', 'map_embed_url',
        'founded_year', 'stat_years', 'stat_projects', 'stat_residents',
        'meta_description_home', 'ga_measurement_id', 'gtm_id', 'meta_pixel_id'];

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
                $out[$k] = is_string($v) ? mb_substr(trim($v), 0, 2000) : null;
            }
        }
        return $out;
    }
}
