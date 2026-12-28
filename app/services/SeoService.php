<?php
/** Builds page metadata: titles, descriptions, canonicals, social tags, JSON-LD and analytics. */
final class SeoService
{
    /** Public pages: key => [file, breadcrumb label, change frequency, priority]. */
    public const PAGES = [
        'home'      => ['index.html', 'Home', 'daily', '1.0'],
        'projects'  => ['projects.html', 'Projects', 'weekly', '0.9'],
        'studio'    => ['studio.html', 'Studio', 'monthly', '0.8'],
        'landmark'  => ['landmark.html', 'Landmark', 'monthly', '0.8'],
        'about'     => ['about.html', 'About', 'monthly', '0.7'],
        'contact'   => ['contact.html', 'Contact', 'monthly', '0.7'],
        'landowner' => ['land-owner.html', 'Land Owner', 'monthly', '0.6'],
        'blogs'     => ['blogs', 'Blogs', 'weekly', '0.8'],
        'career'    => ['career', 'Career', 'weekly', '0.6'],
    ];

    /** Canonical absolute URL of a public page. The homepage is the bare domain. */
    public static function pageUrl(string $key): string
    {
        return absolute_base() . '/' . ($key === 'home' ? '' : self::PAGES[$key][0]);
    }

    public static function projectUrl(string $slug): string
    {
        return absolute_base() . '/project/' . rawurlencode($slug);
    }

    public static function blogUrl(string $slug): string
    {
        return absolute_base() . '/blogs/' . rawurlencode($slug);
    }

    /** True on staging copies (SEO_NOINDEX=true in .env): search engines are told to stay away. */
    public static function isNoindex(): bool
    {
        return Config::bool('SEO_NOINDEX', false);
    }

    /**
     * Everything that belongs in <head> beyond the title and description.
     * $meta: title, description, canonical, image, type, breadcrumbs[[name,url]], schema[], noindex
     */
    public static function headTags(array $meta, array $settings): string
    {
        $siteName = $settings['site_name'] ?? '' ?: 'Suvastu Real Estate';
        $image = $meta['image'] ?? absolute_base() . '/assets/img/skyline-avenue.webp';
        $tags = [];
        if (self::isNoindex() || !empty($meta['noindex'])) {
            $tags[] = '<meta name="robots" content="noindex, nofollow">';
        }
        if (empty($meta['noindex'])) {
            $tags[] = '<link rel="canonical" href="' . e($meta['canonical']) . '">';
        }
        foreach ([
            'og:site_name' => $siteName, 'og:type' => $meta['type'] ?? 'website', 'og:locale' => 'en_US',
            'og:title' => $meta['title'], 'og:description' => $meta['description'],
            'og:url' => $meta['canonical'], 'og:image' => $image,
        ] as $k => $v) {
            $tags[] = '<meta property="' . $k . '" content="' . e($v) . '">';
        }
        foreach ([
            'twitter:card' => 'summary_large_image', 'twitter:title' => $meta['title'],
            'twitter:description' => $meta['description'], 'twitter:image' => $image,
        ] as $k => $v) {
            $tags[] = '<meta name="' . $k . '" content="' . e($v) . '">';
        }
        if (!empty($settings['google_site_verification'])) {
            $tags[] = '<meta name="google-site-verification" content="' . e($settings['google_site_verification']) . '">';
        }

        $graph = array_merge([self::organization($settings), self::website($siteName)], $meta['schema'] ?? []);
        if (!empty($meta['breadcrumbs'])) $graph[] = self::breadcrumbs($meta['breadcrumbs']);
        $tags[] = '<script type="application/ld+json">' . json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        ) . '</script>';

        return implode("\n", $tags) . "\n" . self::analytics($settings);
    }

    /** Google Analytics 4, Tag Manager and Meta Pixel — only when an ID is saved, never on staging. */
    private static function analytics(array $s): string
    {
        if (self::isNoindex()) return '';
        $out = '';
        $gtm = strtoupper(trim((string)($s['gtm_id'] ?? '')));
        if (preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) {
            $out .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});"
                . "var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;"
                . "j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','$gtm');</script>\n";
        }
        $ga = strtoupper(trim((string)($s['ga_measurement_id'] ?? '')));
        if (preg_match('/^G-[A-Z0-9]{4,14}$/', $ga)) {
            $out .= "<script async src=\"https://www.googletagmanager.com/gtag/js?id=$ga\"></script>\n"
                . "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','$ga');</script>\n";
        }
        $px = trim((string)($s['meta_pixel_id'] ?? ''));
        if (preg_match('/^\d{8,20}$/', $px)) {
            $out .= "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};"
                . "if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];"
                . "s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','$px');fbq('track','PageView');</script>\n";
        }
        return $out;
    }

    private static function organization(array $s): array
    {
        $org = [
            '@type' => ['Organization', 'RealEstateAgent'],
            '@id' => absolute_base() . '/#organization',
            'name' => ($s['site_name'] ?? '') ?: 'Suvastu Real Estate',
            'url' => absolute_base() . '/',
            'logo' => absolute_base() . '/assets/img/icon-512.png',
            'image' => absolute_base() . '/assets/img/skyline-avenue.webp',
            'foundingDate' => ($s['founded_year'] ?? '') ?: '1994',
            'areaServed' => 'Dhaka, Bangladesh',
        ];
        if (!empty($s['contact_phone'])) $org['telephone'] = $s['contact_phone'];
        if (!empty($s['contact_email'])) $org['email'] = $s['contact_email'];
        $address = trim((string)($s['company_address'] ?? '')) ?: trim((string)($s['contact_address'] ?? ''));
        if ($address !== '') {
            $org['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => preg_replace('/\s*\R\s*/', ', ', $address),
                'addressLocality' => 'Dhaka', 'addressCountry' => 'BD',
            ];
        }
        $social = array_values(array_filter(array_map(
            fn($k) => preg_match('#^https?://#i', (string)($s[$k] ?? '')) ? $s[$k] : null,
            ['social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin']
        )));
        if ($social) $org['sameAs'] = $social;
        return $org;
    }

    private static function website(string $siteName): array
    {
        return [
            '@type' => 'WebSite', '@id' => absolute_base() . '/#website', 'url' => absolute_base() . '/',
            'name' => $siteName, 'publisher' => ['@id' => absolute_base() . '/#organization'],
        ];
    }

    private static function breadcrumbs(array $trail): array
    {
        return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
            fn($i, $c) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]],
            array_keys($trail), $trail
        )];
    }

    /** Structured data for one project. */
    public static function projectSchema(array $p): array
    {
        $type = $p['category'] === 'residential' ? 'ApartmentComplex' : 'Place';
        $schema = [
            '@type' => $type, '@id' => self::projectUrl($p['slug']) . '#project',
            'name' => 'Suvastu ' . $p['name'], 'url' => self::projectUrl($p['slug']),
            'description' => ($p['description'] ?? '') ?: $p['short_description'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $p['location_name'], 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD'],
        ];
        if (!empty($p['cover_image'])) $schema['image'] = self::absoluteImage($p['cover_image']);
        return $schema;
    }

    /** Structured data for one blog article. */
    public static function blogSchema(array $p): array
    {
        $schema = [
            '@type' => 'Article', '@id' => self::blogUrl($p['slug']) . '#article',
            'headline' => $p['title'], 'url' => self::blogUrl($p['slug']),
            'description' => $p['excerpt'] ?? '',
            'datePublished' => !empty($p['published_at']) ? date('c', strtotime($p['published_at'])) : null,
            'dateModified' => !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : null,
            'author' => ['@type' => 'Person', 'name' => $p['author'] ?? 'Suvastu Real Estate'],
            'publisher' => ['@id' => absolute_base() . '/#organization'],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => self::blogUrl($p['slug'])],
        ];
        $images = [];
        if (!empty($p['image_path'])) $images[] = self::absoluteImage($p['image_path']);
        foreach ((array)($p['gallery'] ?? []) as $g) {
            if (!empty($g['path'])) $images[] = self::absoluteImage($g['path']);
        }
        if ($images) $schema['image'] = count($images) === 1 ? $images[0] : $images;
        return array_filter($schema, fn($v) => $v !== null);
    }

    public static function absoluteImage(string $path): string
    {
        // ImageService URLs already include the base path, so prefix the origin only
        return preg_replace('#^(https?://[^/]+).*$#', '$1', absolute_base()) . ImageService::url($path, 1200);
    }
}
