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
            $html = match ($file) {
                'project' => self::project($html, $settings),
                'blog'    => self::blog($html, $settings),
                default   => self::page($html, $file, $settings),
            };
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
        $boot = ['settings' => (object)self::bootSettings($settings)];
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
        } elseif ($file === 'career') {
            try {
                // One address per page: /career.html moves to /career
                if (str_ends_with((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/career.html')) {
                    parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $qs);
                    unset($qs['p']);
                    $extra = http_build_query($qs);
                    header('Location: ' . url('career') . ($extra !== '' ? '?' . $extra : ''), true, 301);
                    exit;
                }
                if (!CareerRepository::enabled()) {
                    http_response_code(404);
                    $meta['title'] = 'Page not found — ' . self::siteName($settings);
                    $meta['noindex'] = true;
                    $html = self::fill($html, 'jobsGrid', '<p class="empty-state">This page could not be found.</p>');
                    return self::apply($html, $meta, $settings, $boot);
                }
                $jobs = CareerRepository::publicList();
                $html = self::fill($html, 'jobsGrid', self::jobCards($jobs));
                if ($jobs) {
                    $meta['schema'][] = [
                        '@type' => 'ItemList', 'numberOfItems' => count($jobs),
                        'itemListElement' => array_map(fn($i, $j) => [
                            '@type' => 'ListItem', 'position' => $i + 1, 'name' => $j['job_title'], 'url' => SeoService::pageUrl('career'),
                        ], array_keys($jobs), $jobs),
                    ];
                }
            } catch (Throwable $e) {
                log_line('error', 'Career page rendered without database content', ['error' => $e->getMessage()]);
            }
        } elseif ($file === 'about' && !is_file(SUVASTU_PUBLIC . '/assets/img/md.jpg')
            && trim((string)SettingsRepository::get('about_md_image', '')) === '') {
            // No portrait uploaded yet (neither assets/img/md.jpg nor the admin upload):
            // show the logo panel without requesting a missing file
            $html = self::replaceOnce('#<img id="mdPhoto".*?>#s', '', $html);
            $html = str_replace('class="md-fallback"', 'class="md-fallback on"', $html);
        } elseif ($file === 'studio') {
            $boot['projects'] = self::listing([], 1, 4);
        } elseif ($file === 'blogs') {
            // One address per page: /blogs.html moves to /blogs
            if (str_ends_with((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/blogs.html')) {
                parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $qs);
                unset($qs['p']); // internal rewrite param, not part of the public URL
                $extra = http_build_query($qs);
                header('Location: ' . url('blogs') . ($extra !== '' ? '?' . $extra : ''), true, 301);
                exit;
            }
            try {
                $featured = BlogRepository::featured();
                $html = self::fill($html, 'featuredBlog', $featured ? self::featuredCard($featured) : '');
                if ($featured) {
                    // The section ships hidden so an empty state never shows; reveal it now.
                    $html = str_replace(' aria-label="Featured article" hidden', ' aria-label="Featured article"', $html);
                }
                $first = BlogRepository::publicList([], 1, 9);
                $html = self::fill($html, 'blogsGrid', self::blogCards($first['items']));
                $html = self::fill($html, 'blogCats', self::blogCatPills(BlogRepository::publicCategories(), ''));
            } catch (Throwable $e) {
                log_line('error', 'Blogs rendered without database content', ['error' => $e->getMessage()]);
            }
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
            ], $settings, ['settings' => (object)self::bootSettings($settings), 'project' => false]);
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

        // Plain server-side version; static/project.js replaces it with the full layout
        $body = '<div class="wrap project-hero"><h1>Suvastu ' . e($p['name']) . '</h1>'
            . (!empty($p['tagline']) ? '<p>' . e($p['tagline']) . '</p>' : '')
            . '<p>' . nl2br(e($summary)) . '</p>'
            . '<p>' . e($p['location_name']) . ', Dhaka</p>'
            . (!empty($p['cover_image_large']) ? '<img src="' . e($p['cover_image_large']) . '" alt="Suvastu ' . e($p['name'] . ', ' . $p['location_name']) . '" width="1200">' : '')
            . '<p><a href="' . e(url('projects.html')) . '">All projects</a></p></div>';
        $html = self::fill($html, 'projectDetail', $body);

        return self::apply($html, $meta, $settings, ['settings' => (object)self::bootSettings($settings), 'project' => $p]);
    }

    /** Blog detail: /blogs/{slug} → blog.html filled with the article + related posts. */
    private static function blog(string $html, array $settings): string
    {
        $slug = trim((string)($_GET['slug'] ?? ''));
        $post = $slug !== '' ? BlogRepository::findPublicBySlug($slug) : null;

        if (!$post) {
            http_response_code(404);
            $html = self::fill($html, 'blogArticle', '<p class="empty-state">This article could not be found.</p>');
            return self::apply($html, [
                'title' => 'Article not found — ' . self::siteName($settings), 'description' => 'This article could not be found.',
                'canonical' => SeoService::pageUrl('blogs'), 'noindex' => true,
            ], $settings, ['settings' => (object)self::bootSettings($settings), 'blog' => false]);
        }

        $canonical = SeoService::blogUrl($post['slug']);
        $meta = [
            'title' => ($post['meta_title'] ?? '') ?: $post['title'] . ' — ' . self::siteName($settings),
            'description' => ($post['meta_description'] ?? '') ?: mb_strimwidth(preg_replace('/\s+/', ' ', (string)$post['excerpt']), 0, 300, '…'),
            'canonical' => $canonical,
            'type' => 'article',
            'schema' => [SeoService::blogSchema($post)],
            'breadcrumbs' => [
                ['Home', SeoService::pageUrl('home')], ['Blogs', SeoService::pageUrl('blogs')], [$post['title'], $canonical],
            ],
        ];
        if (!empty($post['image_url'])) $meta['image'] = SeoService::absoluteImage($post['image_path']);

        $html = self::fill($html, 'blogArticle', self::blogArticle($post));

        return self::apply($html, $meta, $settings, [
            'settings' => (object)self::bootSettings($settings),
            'blog' => ['slug' => $post['slug'], 'title' => $post['title']],
        ]);
    }

    /** Full article markup for one published post (server-rendered, SEO-safe). */
    private static function blogArticle(array $p): string
    {
        $cat = '';
        if (!empty($p['category_name'])) {
            $cat = '<a class="blog-cat" href="' . e(url('blogs') . '?category=' . rawurlencode($p['category_slug'])) . '">'
                . e($p['category_name']) . '</a>';
        }
        $img = '';
        if (!empty($p['image_url'])) {
            $img = '<figure class="blog-hero-img">'
                . '<img src="' . e($p['image_large'] ?: $p['image_url']) . '"'
                . ($p['image_srcset'] ? ' srcset="' . e($p['image_srcset']) . '" sizes="(min-width: 1200px) 1080px, 100vw"' : '')
                . ' alt="' . e(trim($p['title'] . ($p['author'] ? ', ' . $p['author'] : ''))) . '"'
                . ' width="1600" height="900" fetchpriority="high">'
                . '</figure>';
        }
        $meta = '<p class="blog-meta">'
            . ($p['date'] ? '<time datetime="' . e(date('c', strtotime($p['published_at'] ?? $p['created_at']))) . '">' . e($p['date']) . '</time>' : '')
            . (!empty($p['author']) ? '<span class="sep" aria-hidden="true">·</span><span>' . e($p['author']) . '</span>' : '')
            . '</p>';
        $content = trim((string)($p['content'] ?? ''));
        if ($content === '') {
            $content = '<p>' . e($p['excerpt']) . '</p>';
        }
        $gallery = '';
        if (!empty($p['gallery']) && is_array($p['gallery'])) {
            $items = '';
            foreach ($p['gallery'] as $g) {
                $items .= '<a href="' . e($g['image_url']) . '" target="_blank" rel="noopener">'
                    . '<img src="' . e($g['image_large'] ?: $g['image_url']) . '"'
                    . ($g['image_srcset'] ? ' srcset="' . e($g['image_srcset']) . '" sizes="(min-width: 1080px) 340px, (min-width: 640px) 44vw, 90vw"' : '')
                    . ' alt="' . e($p['title']) . '" loading="lazy" decoding="async" width="800" height="600"></a>';
            }
            $gallery = '<div class="blog-gallery">' . $items . '</div>';
        }
        $related = BlogRepository::related($p, 3);
        $relatedHtml = '';
        if ($related) {
            $relatedHtml = '<section class="section-tight related-blogs" aria-labelledby="relatedTitle">'
                . '<div class="wrap">'
                . '<div class="section-head"><p class="eyebrow"><span>( More )</span><span class="rule" aria-hidden="true"></span>Keep reading</p>'
                . '<h2 class="title-lg" id="relatedTitle">Related stories</h2></div>'
                . '<div class="card-grid post-grid cols-3">' . self::blogCards($related) . '</div>'
                . '</div></section>';
        }
        $back = '<p class="blog-back"><a class="back-link" href="' . e(url('blogs')) . '">← All articles</a></p>';

        return '<div class="blog-article">'
            . '<div class="wrap">'
            . $back
            . '<header class="blog-head reveal in">'
            . $cat
            . '<h1>' . e($p['title']) . '</h1>'
            . $meta
            . '</header>'
            . $img
            . '<div class="blog-content">' . $content . '</div>'
            . $gallery
            . '</div>'
            . $relatedHtml
            . '</div>';
    }

    /** One blog card. Keep markup in step with SITE.blogCard in site-static.js. */
    private static function blogCard(array $b, int $i = 0): string
    {
        $img = !empty($b['image_url'])
            ? '<img src="' . e($b['image_large'] ?: $b['image_url']) . '"'
                . ($b['image_srcset'] ? ' srcset="' . e($b['image_srcset']) . '" sizes="(min-width: 1200px) 380px, (min-width: 640px) 44vw, 90vw"' : '')
                . ' alt="' . e(trim(($b['title'] ?? '') . (!empty($b['category_name']) ? ', ' . $b['category_name'] : ''))) . '"'
                . ' width="800" height="533" loading="lazy" decoding="async">'
            : '<div class="no-image">No image</div>';
        $cat = !empty($b['category_name'])
            ? '<span class="blog-cat-tag">' . e($b['category_name']) . '</span>' : '';
        $excerpt = trim((string)($b['excerpt'] ?? ''));
        $date = $b['date'] ?? '';
        return '<article class="blog-card-wrap reveal rise" style="--d:' . ($i % 3 * 0.1) . 's">'
            . '<a class="post-card blog-card" href="' . e(url('blogs/' . rawurlencode($b['slug']))) . '">'
            . '<div class="media">' . $img . $cat . '</div>'
            . '<div class="body">'
            . '<h3>' . e($b['title']) . '</h3>'
            . ($excerpt ? '<p class="desc">' . e(mb_strimwidth($excerpt, 0, 160, '…')) . '</p>' : '')
            . '<p class="blog-meta">' . ($date ? '<time>' . e($date) . '</time>' : '') . '</p>'
            . '<span class="read-more">Read article</span>'
            . '</div>'
            . '</a></article>';
    }

    private static function blogCards(array $posts): string
    {
        if (!$posts) return '<p class="empty-state">No articles published yet. Check back soon.</p>';
        $out = '';
        foreach (array_values($posts) as $i => $b) $out .= self::blogCard($b, $i);
        return $out;
    }

    /** Featured post: large editorial split layout. */
    private static function featuredCard(array $b): string
    {
        $img = !empty($b['image_url'])
            ? '<img src="' . e($b['image_large'] ?: $b['image_url']) . '"'
                . ($b['image_srcset'] ? ' srcset="' . e($b['image_srcset']) . '" sizes="(min-width: 1200px) 640px, 100vw"' : '')
                . ' alt="' . e(trim($b['title'] . (!empty($b['category_name']) ? ', ' . $b['category_name'] : ''))) . '"'
                . ' width="1200" height="800" fetchpriority="high" decoding="async">'
            : '<div class="no-image">No image</div>';
        // The whole card is one <a>, so the category is a span — nested links are invalid HTML.
        $cat = !empty($b['category_name'])
            ? '<span class="blog-cat">' . e($b['category_name']) . '</span>' : '';
        $excerpt = trim((string)($b['excerpt'] ?? ''));
        return '<a class="featured-blog reveal in" href="' . e(url('blogs/' . rawurlencode($b['slug']))) . '">'
            . '<div class="media">' . $img . '</div>'
            . '<div class="body">'
            . '<p class="eyebrow"><span>( Featured )</span><span class="rule" aria-hidden="true"></span>Latest story</p>'
            . $cat
            . '<h2>' . e($b['title']) . '</h2>'
            . ($excerpt ? '<p class="desc">' . e(mb_strimwidth($excerpt, 0, 240, '…')) . '</p>' : '')
            . '<p class="blog-meta">'
            . (!empty($b['date']) ? '<time>' . e($b['date']) . '</time>' : '')
            . (!empty($b['author']) ? '<span class="sep" aria-hidden="true">·</span><span>' . e($b['author']) . '</span>' : '')
            . '</p>'
            . '<span class="read-more">Read article</span>'
            . '</div></a>';
    }

    /** Category filter pills; $active is the current category slug. */
    private static function blogCatPills(array $cats, string $active): string
    {
        $out = '<a href="' . e(url('blogs')) . '"' . ($active === '' ? ' class="active" aria-current="true"' : '') . '>All</a>';
        foreach ($cats as $c) {
            $on = $active === $c['slug'];
            $out .= '<a href="' . e(url('blogs') . '?category=' . rawurlencode($c['slug'])) . '" data-category="' . e($c['slug']) . '"'
                . ($on ? ' class="active" aria-current="true"' : '') . '>'
                . e($c['name']) . ' <sup>' . (int)$c['posts'] . '</sup></a>';
        }
        return $out;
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

    /** Server-rendered job cards — keep markup in step with static/career.js jobCard. */
    private static function jobCards(array $jobs): string
    {
        if (!$jobs) return '<p class="empty-state">There are no open positions right now. Please check back soon.</p>';
        $types = ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contractual' => 'Contractual', 'internship' => 'Internship', 'temporary' => 'Temporary'];
        $out = '';
        foreach (array_values($jobs) as $i => $j) {
            $type = $types[$j['employment_type'] ?? ''] ?? ($j['employment_type'] ? ucwords(str_replace('_', ' ', $j['employment_type'])) : '');
            $dl = $j['application_deadline'] ? date('j M Y', strtotime($j['application_deadline'])) : '';
            $pub = !empty($j['created_at']) ? date('j M Y', strtotime($j['created_at'])) : '';
            $meta = '';
            foreach ([['Department', $j['department'] ?? ''], ['Type', $type], ['Location', $j['location'] ?? ''],
                      $j['vacancies'] ? ['Vacancies', (string)$j['vacancies']] : null,
                      ['Published', $pub], ['Deadline', $dl]] as $m) {
                if (!$m || $m[1] === '') continue;
                $meta .= '<div class="job-meta-item"><span class="job-meta-lbl">' . e($m[0]) . '</span><span class="job-meta-val">' . e($m[1]) . '</span></div>';
            }
            $out .= '<article class="job-card reveal rise" style="--d:' . ($i % 3 * 0.08) . 's" data-job="' . (int)$j['id'] . '">'
                . '<div class="job-card-top"><span class="job-card-dept">' . e($j['department'] ?: 'Suvastu') . '</span>'
                . '<span class="job-card-type">' . e($type ?: 'Open') . '</span></div>'
                . '<h3>' . e($j['job_title']) . '</h3>'
                . '<p class="job-card-desc">' . e($j['short_description'] ?? '') . '</p>'
                . '<div class="job-card-meta">' . $meta . '</div>'
                . '<div class="job-card-foot"><span class="job-card-deadline">Apply by ' . e($dl) . '</span>'
                . '<button type="button" class="btn btn-ghost btn-sm" data-view="' . (int)$j['id'] . '">View &amp; Apply</button></div>'
                . '</article>';
        }
        return $out;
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

    /** Public settings plus the career-page flag the JS nav needs. */
    private static function bootSettings(array $settings): array
    {
        $pub = SettingsRepository::publicSettings($settings);
        try {
            $pub['career_enabled'] = CareerRepository::enabled();
        } catch (Throwable $e) {
            $pub['career_enabled'] = true;
        }
        return $pub;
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
