/* Static public site bootstrap.
   - Computes the public base path from this script's URL so pages work in
     domain-root and subdirectory deployments.
   - Injects the shared header/footer (PHP includes are not available in .html).
   - Applies public settings from window.SUVASTU_BOOT when the server printed
     them, otherwise fetches /api/v1/site-settings.php.
   - Exposes helpers used by the per-page static scripts. */
(function () {
    'use strict';

    var script = document.currentScript;
    var origin = location.origin;
    var basePath = '/';

    if (script && script.src) {
        try {
            var u = new URL(script.src, location.href);
            origin = u.origin;
            var p = u.pathname.replace(/\/assets\/js\/site-static\.js.*$/, '/');
            if (p && p.charAt(p.length - 1) !== '/') p += '/';
            basePath = p || '/';
        } catch (e) { /* fall through to pathname fallback */ }
    }
    var BOOT = window.SUVASTU_BOOT || null; // printed into the page by app/services/PageRenderer.php
    if (BOOT && typeof BOOT.base === 'string') {
        basePath = BOOT.base;
    } else if (basePath === '/' && !(script && script.src)) {
        var loc = location.pathname;
        var idx = loc.lastIndexOf('/');
        basePath = idx >= 0 ? loc.substring(0, idx + 1) : '/';
        if (basePath.indexOf('/assets/') !== -1) basePath = '/';
    }

    var SITE = {
        origin: origin,
        path: basePath,
        page: function (name) { return origin + basePath + name; },
        asset: function (p) { return origin + basePath + 'assets/' + String(p).replace(/^\/+/, ''); },
        api: function (p) { return (origin + basePath + 'api/v1/' + String(p).replace(/^\/+/, '')).replace(/\/$/, ''); },
        settings: {},
        boot: BOOT || {}
    };
    window.SUVASTU = SITE;
    window.SUVASTU_PUBLIC_API = SITE.api('');

    var DEFAULTS = {
        site_name: 'Suvastu Real Estate',
        tagline: '',
        hero_subtitle: 'Creating spaces that become part of the city — guided by location, considered design and three decades of trust.',
        about_intro: 'Since 1994, Suvastu Real Estate has shaped modern, functional and valuable addresses across Dhaka — guided by location, considered design and three decades of trust.',
        about_what_we_do: 'From land assembly and feasibility to architecture, approvals and construction, we handle every stage in-house — delivering residential towers, commercial plazas and landmark addresses across the city.',
        about_approach: 'We begin with the ground and end with a handshake. Transparent joint-venture agreements for landowners, honest timelines for buyers, and quality-controlled construction on every site.',
        about_md_name: 'Managing Director',
        about_md_designation: 'Suvastu Real Estate Ltd.',
        about_md_message: 'We do not just build buildings — we build addresses that become part of people\'s lives. Every project carries the same promise we made in 1994: honesty in materials, clarity in agreements, and pride in handover.',
        landowner_intro: 'Partner with Suvastu to develop your land into a landmark property.',
        contact_phone: '',
        contact_email: 'response@suvasturealestate.com.bd',
        contact_address: '',
        company_address: '',
        office_hours: 'Saturday – Thursday, 9:00 – 18:00',
        whatsapp_number: '',
        map_embed_url: '',
        founded_year: '1994',
        stat_years: '30',
        stat_projects: '300',
        stat_residents: '10',
        meta_description_home: 'Suvastu Real Estate Ltd. has shaped modern, functional and valuable addresses across Dhaka since 1994.'
    };
    SITE.settings = DEFAULTS;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function safeUrl(u) {
        u = String(u || '').trim();
        return /^(https?:|mailto:|tel:|#)/i.test(u) ? u : '';
    }
    function digits(u) { return String(u || '').replace(/[^0-9+]/g, ''); }
    function waDigits(u) { return String(u || '').replace(/[^0-9]/g, ''); }
    function pageName() {
        return (document.body && document.body.getAttribute('data-page')) || '';
    }

    /* ---------- Header / footer templates ---------- */
    var NAV = [
        ['studio.html', 'Studio', '01', 'studio'],
        ['projects.html', 'Projects', '02', 'projects'],
        ['landmark.html', 'Landmark', '03', 'landmark'],
        ['contact.html', 'Contact', '04', 'contact'],
        ['about.html', 'About', '05', 'about'],
        ['blogs', 'Blogs', '06', 'blogs'],
        ['career', 'Career', '07', 'career']
    ];

    function navLinks(compact) {
        var page = pageName();
        var html = '';
        NAV.forEach(function (item, n) {
            var href = SITE.page(item[0]);
            var active = (page === item[3]) || (item[3] === 'projects' && page === 'project') || (item[3] === 'blogs' && page === 'blog');
            // Career link is hidden when the admin has disabled the page
            var careerAttr = '';
            if (item[3] === 'career') {
                var off = SITE.settings.career_enabled === false || SITE.settings.career_enabled === 0 || SITE.settings.career_enabled === '0';
                careerAttr = ' data-career-nav' + (off ? ' hidden' : '');
            }
            if (compact) {
                html += '<a href="' + esc(href) + '" class="' + (active ? 'active' : '') + '"' + (active ? ' aria-current="page"' : '') + careerAttr + ' style="--i:' + n + '">' + esc(item[1]) + '<span class="idx">' + item[2] + '</span></a>';
            } else {
                html += '<a href="' + esc(href) + '" class="' + (active ? 'active' : '') + '"' + (active ? ' aria-current="page"' : '') + careerAttr + '><span class="idx">' + item[2] + '</span>' + esc(item[1]) + '</a>';
            }
        });
        return html;
    }

    /** Logo uploaded in Super Admin → Site Settings, else the bundled one. */
    function logoUrl(s) {
        return s.logo_path ? SITE.api('file.php?path=' + encodeURIComponent(s.logo_path)) : SITE.asset('img/suvastu_logo.webp');
    }

    function headerHtml(s) {
        var name = s.site_name || DEFAULTS.site_name;
        // Article pages have a light background (no dark hero), so the header
        // starts in its solid state instead of floating transparent.
        var solid = document.body && document.body.dataset.page === 'blog' ? ' data-start-solid' : '';
        return '' +
        '<header class="site-header" id="siteHeader"' + solid + '>' +
            '<div class="header-inner">' +
                '<a class="brand" href="' + esc(SITE.page('')) + '" aria-label="' + esc(name) + ' home">' +
                    '<img src="' + esc(logoUrl(s)) + '" alt="' + esc(name) + '" height="34">' +
                '</a>' +
                '<nav class="site-nav" aria-label="Primary">' + navLinks(false) + '</nav>' +
                '<div class="header-tools">' +
                    '<p class="dhaka-clock"><span class="dot" aria-hidden="true"></span>Dhaka <time>--:--:--</time> GMT+6</p>' +
                    '<button type="button" class="theme-toggle" aria-label="Toggle dark mode"><span class="knob"></span></button>' +
                    '<button type="button" class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><span></span><span></span></button>' +
                '</div>' +
            '</div>' +
        '</header>' +
        '<div class="mobile-menu" id="mobileMenu"><nav aria-label="Mobile">' + navLinks(true) + '</nav>' +
            '<p class="clock"><span class="dot" aria-hidden="true"></span>Dhaka <time>--:--:--</time> GMT+6</p></div>';
    }

    /* ---------- Footer FAQ (static content, no admin management) ---------- */
    var FAQS = [
        ['What makes Suvastu different from other real estate developers?',
         'Suvastu focuses on thoughtful architecture, quality construction, functional living spaces, and a commitment to creating properties that offer lasting value and comfort.'],
        ['How can I explore Suvastu\'s ongoing and upcoming projects?',
         'You can explore all our ongoing, upcoming, and completed projects through the Projects section of our website. Each project includes relevant details, images, and available information.'],
        ['How can I inquire about an apartment or commercial space?',
         'You can submit an inquiry through our website\'s contact form or use the Call and WhatsApp options to connect directly with our team.'],
        ['Can I schedule a visit to a Suvastu project?',
         'Yes. You can contact our team through the website to discuss your preferred project and arrange a suitable visit.'],
        ['Where can I find information about apartment sizes and floor plans?',
         'Visit the individual project details page to explore available apartment sizes, floor plans, project highlights, and other relevant information.'],
        ['How can I contact Suvastu for further assistance?',
         'You can reach us through our Contact page, inquiry form, phone, or WhatsApp. Our team will be happy to assist you.']
    ];

    function faqHtml() {
        var entries = '';
        FAQS.forEach(function (f, i) {
            var num = ('0' + (i + 1)).slice(-2);
            entries += '<div class="faq-entry reveal' + (i === 0 ? ' is-active is-open' : '') + '" data-faq="' + i + '" style="--d:' + (i * 0.06).toFixed(2) + 's">' +
                '<button type="button" class="faq-q" aria-expanded="' + (i === 0 ? 'true' : 'false') + '">' +
                    '<span class="faq-num" aria-hidden="true">' + num + '</span>' +
                    '<span class="faq-text">' + esc(f[0]) + '</span>' +
                    '<span class="faq-ic" aria-hidden="true"></span>' +
                '</button>' +
                '<div class="faq-a"><div class="faq-a-pad"><p>' + esc(f[1]) + '</p></div></div>' +
            '</div>';
        });
        return '<div class="wrap footer-faq">' +
            '<p class="eyebrow reveal">Frequently asked</p>' +
            '<div class="faq-body">' +
                '<div class="faq-questions" role="tablist" aria-label="Frequently asked questions">' + entries + '</div>' +
                '<div class="faq-answer reveal" aria-live="polite"><div class="faq-a-inner"></div></div>' +
            '</div>' +
        '</div>';
    }

    function footerHtml(s) {
        var name = s.site_name || DEFAULTS.site_name;
        var links = [
            ['about.html', 'About Us'], ['studio.html', 'Studio'], ['projects.html', 'Projects'],
            ['landmark.html', 'Landmark'], ['contact.html', 'Contact'], ['land-owner.html', 'Land Owner'], ['blogs', 'Blogs'], ['career', 'Careers']
        ];
        var lis = '';
        var careerOff = SITE.settings.career_enabled === false || SITE.settings.career_enabled === 0 || SITE.settings.career_enabled === '0';
        links.forEach(function (l) {
            lis += '<li><a href="' + esc(SITE.page(l[0])) + '"' + (l[0] === 'career' ? ' data-career-nav' + (careerOff ? ' hidden' : '') : '') + '>' + esc(l[1]) + '</a></li>';
        });
        return '' +
        '<footer class="site-footer">' +
            '<div class="wrap footer-cta">' +
                '<p class="eyebrow reveal">Start a conversation</p>' +
                '<a class="big-cta reveal" href="' + esc(SITE.page('contact.html')) + '">' +
                    '<span>Let\'s build the next</span><em>landmark.</em>' +
                    '<span class="circle" aria-hidden="true">&#8599;</span>' +
                '</a>' +
            '</div>' +
            faqHtml() +
            '<div class="wrap">' +
                '<div class="footer-grid">' +
                    '<div class="footer-col footer-brand">' +
                        '<a class="footer-logo" href="' + esc(SITE.page('')) + '" aria-label="' + esc(name) + ' home">' +
                            '<img src="' + esc(logoUrl(s)) + '" alt="' + esc(name) + '" height="34">' +
                        '</a>' +
                        '<p class="eyebrow">Index</p><ul>' + lis + '</ul>' +
                    '</div>' +
                    '<div class="footer-col"><p class="eyebrow">Head office</p><address id="ftAddress"></address></div>' +
                    '<div class="footer-col"><p class="eyebrow">Direct</p><div id="ftDirect"></div></div>' +
                '</div>' +
                '<p class="footer-note" id="ftNote"></p>' +
                '<div class="footer-bottom"><p id="ftCopy"></p><p class="socials" id="ftSocials"></p><p class="ft-credit">Developed by <strong>Opencomm Studio</strong></p></div>' +
            '</div>' +
        '</footer>';
    }

    function fillFooter(s) {
        var addr = document.getElementById('ftAddress');
        if (addr) {
            var lines = String(s.company_address || s.contact_address || '').split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
            addr.innerHTML = lines.length
                ? lines.map(function (l) { return '<span class="line">' + esc(l) + '</span>'; }).join('')
                : '<span class="line muted">Address available on request</span>';
        }
        var direct = document.getElementById('ftDirect');
        if (direct) {
            var IC = {
                tel: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
                mail: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
                wa: '<svg class="ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>'
            };
            var html = '';
            if (s.contact_phone) html += '<a href="tel:' + esc(digits(s.contact_phone)) + '">' + IC.tel + esc(s.contact_phone) + '</a>';
            if (s.contact_email) html += '<a href="mailto:' + esc(s.contact_email) + '">' + IC.mail + esc(s.contact_email) + '</a>';
            if (s.whatsapp_number) html += '<a href="https://wa.me/' + esc(waDigits(s.whatsapp_number)) + '" target="_blank" rel="noopener noreferrer">' + IC.wa + 'WhatsApp</a>';
            if (s.office_hours) html += '<span class="line">' + esc(s.office_hours) + '</span>';
            direct.innerHTML = html || '<span class="line muted">Contact details coming soon</span>';
        }
        var copy = document.getElementById('ftCopy');
        if (copy) copy.textContent = '© ' + new Date().getFullYear() + ' ' + (s.site_name || DEFAULTS.site_name) + '. Building legacy since ' + (s.founded_year || DEFAULTS.founded_year) + '.';
        var note = document.getElementById('ftNote');
        if (note) note.textContent = s.footer_note || '';
        var soc = document.getElementById('ftSocials');
        if (soc) {
            soc.innerHTML = '';
            var SOCIAL_ICONS = {
                social_facebook: ['Facebook', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>'],
                social_instagram: ['Instagram', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.74 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.74 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.26 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06l.045.03zm0 3.678c-3.405 0-6.162 2.76-6.162 6.162 0 3.405 2.76 6.162 6.162 6.162 3.405 0 6.162-2.76 6.162-6.162 0-3.405-2.76-6.162-6.162-6.162zM12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4zm7.846-10.405c0 .795-.646 1.44-1.44 1.44-.795 0-1.44-.646-1.44-1.44 0-.794.646-1.439 1.44-1.439.793-.001 1.44.645 1.44 1.439z"/></svg>'],
                social_youtube: ['YouTube', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>'],
                social_linkedin: ['LinkedIn', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>']
            };
            Object.keys(SOCIAL_ICONS).forEach(function (key) {
                var url = safeUrl(s[key]);
                if (!url) return;
                var ic = SOCIAL_ICONS[key];
                soc.innerHTML += '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer" aria-label="' + esc(ic[0]) + '">' + ic[1] + '</a>';
            });
        }
    }

    /* ---------- Footer FAQ interaction ---------- */
    function initFaq() {
        var body = document.querySelector('.footer-faq .faq-body');
        if (!body || body.dataset.ready) return;
        body.dataset.ready = '1';
        var entries = Array.prototype.slice.call(body.querySelectorAll('.faq-entry'));
        var panel = body.querySelector('.faq-a-inner');
        var mq = window.matchMedia('(max-width: 899px)');
        var fineHover = window.matchMedia('(hover: hover) and (pointer: fine)');

        function setPanel(i, animate) {
            if (!panel || !FAQS[i]) return;
            panel.classList.remove('swap');
            panel.innerHTML = '<p>' + esc(FAQS[i][1]) + '</p>';
            if (animate) { void panel.offsetWidth; panel.classList.add('swap'); }
        }

        function activate(i) {
            entries.forEach(function (el, idx) {
                var on = idx === i;
                el.classList.toggle('is-active', on);
                var btn = el.querySelector('.faq-q');
                if (btn) btn.setAttribute('aria-expanded', on ? 'true' : 'false');
            });
            setPanel(i, true);
        }

        entries.forEach(function (el, i) {
            var btn = el.querySelector('.faq-q');
            if (!btn) return;
            btn.addEventListener('click', function () {
                if (mq.matches) {
                    // Mobile: accordion toggle
                    var open = el.classList.toggle('is-open');
                    el.classList.toggle('is-active', open);
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                } else {
                    activate(i);
                }
            });
            btn.addEventListener('mouseenter', function () {
                if (!mq.matches && fineHover.matches) activate(i);
            });
        });

        // Desktop panel starts on the first answer; mobile keeps the first item open.
        activate(0);
        entries.forEach(function (el, idx) { el.classList.toggle('is-open', idx === 0); });
    }

    function injectChrome() {
        var headerMount = document.getElementById('siteHeaderMount');
        if (headerMount) headerMount.innerHTML = headerHtml(SITE.settings);
        var footerMount = document.getElementById('siteFooterMount');
        if (footerMount) {
            footerMount.innerHTML = footerHtml(SITE.settings);
            fillFooter(SITE.settings);
        }
        initFaq();
    }

    /* ---------- Settings fetch ---------- */
    function applySettings(s) {
        if (!s || typeof s !== 'object') s = {};
        var merged = {};
        Object.keys(DEFAULTS).forEach(function (k) { merged[k] = DEFAULTS[k]; });
        // A blank value means "not filled in yet", so the built-in copy stays
        Object.keys(s).forEach(function (k) { if (s[k] != null && (s[k] !== '' || !DEFAULTS[k])) merged[k] = s[k]; });
        SITE.settings = merged;

        document.querySelectorAll('[data-setting]').forEach(function (el) {
            var key = el.getAttribute('data-setting');
            var val = merged[key];
            var attr = el.getAttribute('data-setting-attr');
            if (attr) {
                if (val != null && val !== '') el.setAttribute(attr, val);
            } else if (val != null) {
                el.textContent = val;
            }
            if (el.hasAttribute('data-setting-hide-empty') && (val == null || val === '')) {
                el.hidden = true;
            }
        });
        document.querySelectorAll('[data-setting-html]').forEach(function (el) {
            var key = el.getAttribute('data-setting-html');
            var val = merged[key];
            if (val != null) el.innerHTML = esc(val).replace(/\n/g, '<br>');
        });
        document.querySelectorAll('[data-setting-lines]').forEach(function (el) {
            var key = el.getAttribute('data-setting-lines');
            var val = merged[key] || '';
            var lines = String(val).split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
            el.innerHTML = lines.length
                ? lines.map(function (l) { return '<span class="line">' + esc(l) + '</span>'; }).join('')
                : '<span class="line muted">Address available on request</span>';
        });
        document.querySelectorAll('[data-setting-src]').forEach(function (el) {
            var key = el.getAttribute('data-setting-src');
            var val = safeUrl(merged[key]);
            if (val) el.setAttribute('src', val);
        });
        document.querySelectorAll('[data-setting-href]').forEach(function (el) {
            var key = el.getAttribute('data-setting-href');
            var val = safeUrl(merged[key]);
            if (val) el.setAttribute('href', val);
            if (el.hasAttribute('data-setting-hide-empty') && !val) el.hidden = true;
        });
        // Career nav/footer links follow the admin on/off switch
        var careerOn = !(s.career_enabled === false || s.career_enabled === 0 || s.career_enabled === '0');
        document.querySelectorAll('[data-career-nav]').forEach(function (el) { el.hidden = !careerOn; });
        fillFooter(merged);
    }

    var ready;
    if (BOOT && BOOT.settings) {
        // Settings are already in the page: apply them before anything is painted
        SITE.settings = Object.assign({}, DEFAULTS);
        applySettings(BOOT.settings);
        injectChrome();
        ready = Promise.resolve(SITE.settings);
    } else {
        injectChrome();
        ready = fetch(SITE.api('site-settings.php'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) { return (res && res.success && res.data && res.data.settings) ? res.data.settings : {}; })
            .catch(function () { return {}; })
            .then(function (s) { applySettings(s); return SITE.settings; });
    }
    SITE.ready = ready;

    /* ---------- Shared render helpers ---------- */
    var CATEGORY_LABELS = { residential: 'Residential', commercial: 'Commercial', residential_commercial: 'Residential cum Commercial' };
    var STATUS_LABELS = { ongoing: 'Ongoing', upcoming: 'Upcoming', completed: 'Completed' };

    SITE.categoryLabel = function (c) { return CATEGORY_LABELS[c] || c || ''; };
    SITE.statusLabel = function (s) { return STATUS_LABELS[s] || s || ''; };

    var ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

    SITE.projectUrl = function (p) {
        return p.slug ? SITE.page('project/' + encodeURIComponent(p.slug)) : SITE.page('project.html?id=' + encodeURIComponent(p.id));
    };
    SITE.blogUrl = function (b) {
        return SITE.page('blogs/' + encodeURIComponent(b.slug));
    };
    /** src + srcset attributes: resized WebP when the API offers it, else the original. */
    SITE.imgAttrs = function (url, large, srcset, sizes) {
        return 'src="' + esc(large || url) + '"' + (srcset ? ' srcset="' + esc(srcset) + '" sizes="' + esc(sizes) + '"' : '');
    };

    /* Keep in step with public/includes/project-card.php (the server-rendered twin). */
    SITE.projectCard = function (p, index) {
        index = index || 0;
        var img = p.cover_image_url
            ? '<img ' + SITE.imgAttrs(p.cover_image_url, p.cover_image_large, p.cover_image_srcset, '(min-width: 1200px) 420px, (min-width: 640px) 46vw, 92vw') +
                ' alt="' + esc((p.name || '') + ', ' + (p.location_name || '')) + ' — architectural rendering" width="800" height="800" loading="' + (index < 3 ? 'eager' : 'lazy') + '" decoding="async">'
            : '<div class="no-image">No image</div>';
        var status = SITE.statusLabel(p.status);
        var description = String(p.description_excerpt || '').trim();
        var projectInfo = [
            ['Land Size', p.land_size],
            ['Apartment Size', p.apartment_size],
            ['Bed', p.bedrooms],
            ['Bath', p.bathrooms],
            ['Balconies', p.balconies]
        ].filter(function (item) { return item[1] != null && String(item[1]).trim() !== ''; })
            .map(function (item) {
                var compact = item[0] === 'Bed' || item[0] === 'Bath';
                return '<div class="project-card-info-item' + (compact ? ' project-card-info-item-compact' : '') + '"><span class="info-label">' + esc(item[0]) + '</span><span class="info-value">' + esc(item[1]) + '</span></div>';
            }).join('');
        return '' +
            '<article class="project-card-wrap reveal rise" style="--d:' + (index % 3 * 0.1) + 's">' +
                '<a class="project-card" href="' + esc(SITE.projectUrl(p)) + '">' +
                    '<div class="media">' + img +
                        '<span class="status status-' + esc(p.status || 'none') + '">' + esc(status) + '</span>' +
                        (projectInfo ? '<div class="project-card-info" aria-label="Project information">' + projectInfo + '</div>' : '') +
                    '</div>' +
                    '<div class="body">' +
                        '<div class="project-card-heading"><h3>Suvastu <em>' + esc(p.name || '') + '</em></h3><span class="project-card-category">' + esc(SITE.categoryLabel(p.category)) + '</span></div>' +
                        '<p class="loc">' + esc(p.location_name || '') + '</p>' +
                        (description ? '<p class="desc">' + esc(description) + '</p><span class="read-more">Read more</span>' : '') +
                        '<div class="foot"><span class="go">' + ARROW + '</span></div>' +
                    '</div>' +
                '</a>' +
            '</article>';
    };

    /* Keep in step with PageRenderer::blogCard (the server-rendered twin). */
    SITE.blogCard = function (b, index) {
        index = index || 0;
        var img = b.image_url
            ? '<img src="' + esc(b.image_large || b.image_url) + '"' +
                (b.image_srcset ? ' srcset="' + esc(b.image_srcset) + '" sizes="(min-width: 1200px) 380px, (min-width: 640px) 44vw, 90vw"' : '') +
                ' alt="' + esc((b.title || '') + (b.category_name ? ', ' + b.category_name : '')) + '"' +
                ' width="800" height="533" loading="lazy" decoding="async">'
            : '<div class="no-image">No image</div>';
        var cat = b.category_name ? '<span class="blog-cat-tag">' + esc(b.category_name) + '</span>' : '';
        var excerpt = String(b.excerpt || '').trim();
        return '' +
            '<article class="blog-card-wrap reveal rise" style="--d:' + (index % 3 * 0.1) + 's">' +
                '<a class="post-card blog-card" href="' + esc(SITE.blogUrl(b)) + '">' +
                    '<div class="media">' + img + cat + '</div>' +
                    '<div class="body">' +
                        '<h3>' + esc(b.title || '') + '</h3>' +
                        (excerpt ? '<p class="desc">' + esc(excerpt.length > 160 ? excerpt.slice(0, 157).trimEnd() + '…' : excerpt) + '</p>' : '') +
                        '<p class="blog-meta">' + (b.date ? '<time>' + esc(b.date) + '</time>' : '') + '</p>' +
                        '<span class="read-more">Read article</span>' +
                    '</div>' +
                '</a>' +
            '</article>';
    };

    /* Keep in step with PageRenderer::featuredCard. */
    SITE.blogFeatured = function (b) {
        var img = b.image_url
            ? '<img src="' + esc(b.image_large || b.image_url) + '"' +
                (b.image_srcset ? ' srcset="' + esc(b.image_srcset) + '" sizes="(min-width: 1200px) 640px, 100vw"' : '') +
                ' alt="' + esc((b.title || '') + (b.category_name ? ', ' + b.category_name : '')) + '"' +
                ' width="1200" height="800" fetchpriority="high" decoding="async">'
            : '<div class="no-image">No image</div>';
        // The whole card is one <a>, so the category is a span — nested links are invalid HTML.
        var cat = b.category_name
            ? '<span class="blog-cat">' + esc(b.category_name) + '</span>'
            : '';
        var excerpt = String(b.excerpt || '').trim();
        return '<a class="featured-blog reveal in" href="' + esc(SITE.blogUrl(b)) + '">' +
            '<div class="media">' + img + '</div>' +
            '<div class="body">' +
                '<p class="eyebrow"><span>( Featured )</span><span class="rule" aria-hidden="true"></span>Latest story</p>' +
                cat +
                '<h2>' + esc(b.title || '') + '</h2>' +
                (excerpt ? '<p class="desc">' + esc(excerpt.length > 240 ? excerpt.slice(0, 237).trimEnd() + '…' : excerpt) + '</p>' : '') +
                '<p class="blog-meta">' +
                    (b.date ? '<time>' + esc(b.date) + '</time>' : '') +
                    (b.author ? '<span class="sep" aria-hidden="true">·</span><span>' + esc(b.author) + '</span>' : '') +
                '</p>' +
                '<span class="read-more">Read article</span>' +
            '</div></a>';
    };

    SITE.skeletons = function (n) { return new Array(n + 1).join('<div class="card-skeleton" aria-hidden="true"></div>'); };

    SITE.esc = esc;
    SITE.safeUrl = safeUrl;
})();
