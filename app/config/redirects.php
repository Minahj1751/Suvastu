<?php
/**
 * Old WordPress address => new address, applied as 301 redirects by
 * public/router.php once this project runs on the main domain.
 *
 * Built from the live WordPress sitemaps (page, product and product_cat) of
 * suvasturealestate.com.bd as published on 23 December 2026. Compare it with a fresh copy
 * of those sitemaps before migrating. More rules can be added without editing
 * this file in Super Admin → SEO & Analytics.
 *
 * "project:akber-center" finds the published project whose slug is, or starts
 * with, akber-center. If there is none, visitors go to the projects page with
 * a temporary (302) redirect, so nothing wrong gets remembered.
 */
return [
    // Pages
    '/home-2'                => '/',
    '/about-us'              => '/about.html',
    '/contact-us'            => '/contact.html',
    '/landowners'            => '/land-owner.html',
    '/apartments-flats-commercial-space-for-sale-in-dhaka' => '/projects.html',
    '/flats-in-bashundhara-apartments-for-sale'            => '/projects.html?location=Bashundhara',

    // Projects
    '/suvastu-akber-center-dhanmondi'          => 'project:akber-center',
    '/suvastu-aminul-palace-jolshiri-abashan'  => 'project:aminul-palace',
    '/suvastu-bashanto-bilash-new-eskaton'     => 'project:bashanto-bilash',
    '/suvastu-khadiza-vila-mohakhali-dohs'     => 'project:khadiza-vil',
    '/suvastu-mir-house-bashundhara'           => 'project:mir-house',
    '/suvastu-mona-panoroma-bashundhara'       => 'project:mona-pano',
    '/suvastu-skyline-avenue-gulshan'          => 'project:skyline-avenue',
    '/suvastu-tripty-nirh-lalmatia'            => 'project:tripty-nir',
    '/suvastu-velora-vista-jolshiri-abashan'   => 'project:velora-vista',
    '/suvastu-zafor-garden-bashundhara'        => 'project:zaf',

    // Project categories
    '/residential-project'                                  => '/projects.html?category=residential',
    '/residential-project/ongoing-residential-project'      => '/projects.html?category=residential&status=ongoing',
    '/residential-project/upcoming-residential-project'     => '/projects.html?category=residential&status=upcoming',
    '/residential-project/completed-residential-project'    => '/projects.html?category=residential&status=completed',
    '/commercial-project'                                   => '/projects.html?category=commercial',
    '/commercial-project/ongoing-commercial-project'        => '/projects.html?category=commercial&status=ongoing',
    '/commercial-project/upcoming-commercial-project'       => '/projects.html?category=commercial&status=upcoming',
    '/commercial-project/completed-commercial-project'      => '/projects.html?category=commercial&status=completed',
    '/residential-cum-commercial-project'                   => '/projects.html?category=residential_commercial',
    '/residential-cum-commercial-project/ongoing-residential-cum-commercial-project'   => '/projects.html?category=residential_commercial&status=ongoing',
    '/residential-cum-commercial-project/upcoming-residential-cum-commercial-project'  => '/projects.html?category=residential_commercial&status=upcoming',
    '/residential-cum-commercial-project/completed-residential-cum-commercial-project' => '/projects.html?category=residential_commercial&status=completed',

    // Old sitemap addresses already known to Google
    '/sitemap_index.xml'         => '/sitemap.xml',
    '/sitemaps.xml'              => '/sitemap.xml',
    '/page-sitemap1.xml'         => '/sitemap.xml',
    '/product-sitemap1.xml'      => '/sitemap.xml',
    '/product_cat-sitemap1.xml'  => '/sitemap.xml',
];
