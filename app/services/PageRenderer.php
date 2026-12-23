<?php
/**
 * Serves the public .html pages with the parts that must not depend on
 * JavaScript: metadata, structured data, project content for crawlers and
 * link previews, and the first API responses (so the page paints without
 * waiting for extra requests).
 *
 * The .html files in public/ stay the single source of page markup. If this
 * class is bypassed (no mod_rewrite, database offline) they still work alone.
 */
final class PageRenderer
{
    /** @param string $file index|projects|project|studio|landmark|about|contact|land-owner */
    public static function render(string $file): void
    {
        $html = (string)file_get_contents(SUVASTU_PUBLIC . '/' . $file . '.html');
        $settings = [];
        try {
            $settings = SettingsRepository::all();
            $html = $file === 'project'
                ? self::project($html, $settings)
                : self::page($html, $file, $settings);
        } catch (PDOException $e) {
            log_line('error', 'Page rendered without database content', ['page' => $file, 'error' => $e->getMessage()]);
        }
        $html = self::absoluteAssets($html);

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        if (SeoService::isNoindex()) header('X-Robots-Tag: noindex, nofollow');
        echo $html;
    }

    private static function page(string $html, string $file, array $settings): string
    {
        $key = ['index' => 'home', 'land-owner' => 'landowner'][$file] ?? $file;
        $boot = ['settings' => (object)SettingsRepository::publicSettings($settings)];
        $meta = self::defaults($html, $key, $settings);
        $meta['canonical'] = SeoService::pageUrl($key);
        if ($key !== 'home') {
            $meta['breadcrumbs'] = [['Home', SeoService::pageUrl('home')], [SeoService::PAGES[$key][1], $meta['canonical']]];
        }

        if ($file === 'index') {
            $boot['projects'] = self::listing([], 1, 50);
            $html = self::fill($html, 'featuredGrid', self::cards(array_slice($boot['projects']['projects'], 0, 3)));
        } elseif ($file === 'projects') {
            $filters = [
                'category' => in_array($_GET['category'] ?? '', ProjectRepository::categories(), true) ? $_GET['category'] : '',
                'status' => in_array($_GET['status'] ?? '', ProjectRepository::statuses(), true) ? $_GET['status'] : '',
            ];
            // Category and status views are real landing pages; paging and searches are not
            $query = http_build_query(array_filter($filters));
            if ($query !== '') {
                $meta['canonical'] .= '?' . $query;
                $label = trim(ucfirst($filters['status']) . ' ' . ['' => '', 'residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Residential cum Commercial'][$filters['category']]);
                $meta['title'] = $label . ' ' . $meta['title'];
                $meta['breadcrumbs'][] = [$label, $meta['canonical']];
            }
            $all = self::listing($filters, 1, 50);
            $html = self::fill($html, 'projectsGrid', self::cards($all['projects']));
            $meta['schema'][] = [
                '@type' => 'ItemList', 'numberOfItems' => count($all['projects']),
                'itemListElement' => array_map(fn($i, $p) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => 'Suvastu ' . $p['name'], 'url' => SeoService::projectUrl($p['slug']),
                ], array_keys($all['projects']), $all['projects']),
            ];
        } elseif ($file === 'about' && !is_file(SUVASTU_PUBLIC . '/assets/img/md.jpg')) {
            // No portrait uploaded yet: show the logo panel without requesting a missing file
            $html = self::replaceOnce('#<img id="mdPhoto".*?>#s', '', $html);
            $html = str_replace('class="md-fallback"', 'class="md-fallback on"', $html);
        } elseif ($file === 'studio') {
            $boot['projects'] = self::listing([], 1, 4);
        }

        return self::apply($html, $meta, $settings, $boot);
    }

    private static function project(string $html, array $settings): string
    {
        $slug = trim((string)($_GET['slug'] ?? ''));
        $id = (int)($_GET['id'] ?? 0);
        $p = $slug !== '' ? ProjectRepository::findPublicBySlug($slug) : ($id > 0 ? ProjectRepository::findPublic($id) : null);

        if (!$p) {
            http_response_code(404);
            $html = self::fill($html, 'projectDetail', '<p class="empty-state">This project could not be found.</p>');
            return self::apply($html, [
                'title' => 'Project not found — ' . self::siteName($settings), 'description' => 'This project could not be found.',
                'canonical' => SeoService::pageUrl('projects'), 'noindex' => true,
            ], $settings, ['settings' => (object)SettingsRepository::publicSettings($settings), 'project' => false]);
        }

        // One address per project: /project.html?slug= and ?id= move to /project/{slug}
        if (!str_contains((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/project/')) {
            $extra = array_diff_key($_GET, ['slug' => 1, 'id' => 1, 'p' => 1]);
            header('Location: ' . url('project/' . rawurlencode($p['slug'])) . ($extra ? '?' . http_build_query($extra) : ''), true, 301);
            exit;
        }

        $p = ProjectRepository::publicDetail($p);
        $canonical = SeoService::projectUrl($p['slug']);
        $summary = ($p['description'] ?? '') ?: $p['short_description'];
        $meta = [
            'title' => ($p['meta_title'] ?? '') ?: 'Suvastu ' . $p['name'] . ' — ' . self::siteName($settings),
            'description' => ($p['meta_description'] ?? '') ?: mb_strimwidth(preg_replace('/\s+/', ' ', $summary), 0, 300, '…'),
            'canonical' => $canonical,
            'schema' => [SeoService::projectSchema($p)],
            'breadcrumbs' => [
                ['Home', SeoService::pageUrl('home')], ['Projects', SeoService::pageUrl('projects')], [$p['name'], $canonical],
            ],
        ];
        if (!empty($p['cover_image'])) $meta['image'] = SeoService::absoluteImage($p['cover_image']);

        // Plain server-side version; project.js replaces it with the full layout
        $body = '<div class="wrap project-hero"><h1>Suvastu ' . e($p['name']) . '</h1>'
            . (!empty($p['tagline']) ? '<p>' . e($p['tagline']) . '</p>' : '')
            . '<p>' . nl2br(e($summary)) . '</p>'
            . '<p>' . e($p['location_name']) . ', Dhaka</p>'
            . (!empty($p['cover_image_large']) ? '<img src="' . e($p['cover_image_large']) . '" alt="Suvastu ' . e($p['name'] . ', ' . $p['location_name']) . '" width="1200">' : '')
            . '<p><a href="' . e(url('projects.html')) . '">All projects</a></p></div>';
        $html = self::fill($html, 'projectDetail', $body);

        return self::apply($html, $meta, $settings, ['settings' => (object)SettingsRepository::publicSettings($settings), 'project' => $p]);
    }

    /** Same shape as GET /api/v1/projects. */
    private static function listing(array $filters, int $page, int $perPage): array
    {
        $r = ProjectRepository::publicList($filters, $page, $perPage);
        return ['projects' => $r['items'], 'total' => $r['total']];
    }

    private static function cards(array $projects): string
    {
        if (!$projects) return '<p class="empty-state">No projects published yet. Check back soon.</p>';
        ob_start();
        foreach ($projects as $index => $p) include SUVASTU_PUBLIC . '/includes/project-card.php';
        return (string)ob_get_clean();
    }

    /** Title and description: Admin → SEO first, otherwise what the .html file says. */
    private static function defaults(string $html, string $key, array $settings): array
    {
        preg_match('#<title>(.*?)</title>#s', $html, $t);
        preg_match('#<meta name="description" content="([^"]*)"#', $html, $d);
        $description = $key === 'home'
            ? ($settings['meta_description_home'] ?? '')
            : ($settings['seo_desc_' . $key] ?? '');
        return [
            'title' => ($settings['seo_title_' . $key] ?? '') ?: html_entity_decode($t[1] ?? 'Suvastu Real Estate', ENT_QUOTES, 'UTF-8'),
            'description' => $description ?: html_entity_decode($d[1] ?? '', ENT_QUOTES, 'UTF-8'),
        ];
    }

    private static function siteName(array $settings): string
    {
        return ($settings['site_name'] ?? '') ?: 'Suvastu Real Estate';
    }

    private static function apply(string $html, array $meta, array $settings, array $boot): string
    {
        $boot['base'] = base_url() . '/';
        $html = self::replaceOnce('#<title>.*?</title>#s', '<title>' . e($meta['title']) . '</title>', $html);
        $html = self::replaceOnce('#<meta name="description"[^>]*>#', '<meta name="description" content="' . e($meta['description']) . '">', $html);
        $html = self::replaceOnce('#</head>#', SeoService::headTags($meta, $settings)
            . '<script>window.SUVASTU_BOOT=' . json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) . ";</script>\n</head>", $html);

        $gtm = strtoupper(trim((string)($settings['gtm_id'] ?? '')));
        if (!SeoService::isNoindex() && preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) {
            $html = self::replaceOnce('#(<body[^>]*>)#', '$1<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . $gtm . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>', $html, true);
        }
        return $html;
    }

    /** Replace the placeholder inside <… id="$id">…</…> (first child paragraph only). */
    private static function fill(string $html, string $id, string $content): string
    {
        return self::replaceOnce('#(<[a-z]+[^>]*\bid="' . $id . '"[^>]*>)\s*<p class="empty-state">.*?</p>#s', '$1' . addcslashes($content, '\\$'), $html, true);
    }

    private static function replaceOnce(string $pattern, string $replacement, string $html, bool $raw = false): string
    {
        return preg_replace($pattern, $raw ? $replacement : addcslashes($replacement, '\\$'), $html, 1) ?? $html;
    }

    /** Root-relative asset and page links (so /project/{slug} works) with a version stamp on CSS and JS. */
    private static function absoluteAssets(string $html): string
    {
        $base = base_url() . '/';
        $html = preg_replace_callback('#\b(href|src|poster)="(assets/[^"?]+)"#', function ($m) use ($base) {
            $v = preg_match('#\.(css|js)$#', $m[2]) ? '?v=' . (@filemtime(SUVASTU_PUBLIC . '/' . $m[2]) ?: '1') : '';
            return $m[1] . '="' . $base . $m[2] . $v . '"';
        }, $html);
        return preg_replace('#\bhref="([a-z-]+\.html(?:\?[^"]*)?)"#', 'href="' . $base . '$1"', $html);
    }
}
