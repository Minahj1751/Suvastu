<?php
// GET /api/v1/site-settings.php — public site settings for static HTML pages.
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$keys = [
    'site_name', 'tagline', 'hero_subtitle', 'about_intro', 'about_what_we_do',
    'about_approach', 'about_md_name', 'about_md_designation', 'about_md_message',
    'landowner_intro', 'contact_phone', 'contact_email',
    'contact_address', 'company_address', 'office_hours', 'whatsapp_number',
    'map_embed_url', 'founded_year', 'stat_years', 'stat_projects',
    'stat_residents', 'meta_description_home',
    'hero_mode', 'hero_video', 'hero_images', 'hero_show_subtitle', 'hero_show_title', 'hero_title',
];

$settings = SettingsRepository::all();
$out = [];
foreach ($keys as $key) {
    if (array_key_exists($key, $settings)) {
        $out[$key] = $settings[$key];
    }
}

json_ok(['settings' => $out]);
