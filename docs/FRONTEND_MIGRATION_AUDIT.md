# FRONTEND MIGRATION AUDIT — Next.js → PHP

Date: 2026-12-20

## Conversion strategy
React/Next.js cannot run on the cPanel target. Every component is recreated as
server-rendered PHP templates + vanilla JS. Visual parity is the goal; motion
is reimplemented with IntersectionObserver, CSS transitions and the already
vendored GSAP/ScrollTrigger + Three.js where they add real value.

## Component mapping

| Next.js | PHP equivalent | Notes |
|---|---|---|
| `app/layout.tsx` (fonts, ThemeProvider) | `includes/site-header.php` `<head>` + `assets/js/theme.js` | Geist + Instrument Serif via Google Fonts; dark mode = `.dark` on `<html>`, persisted in localStorage |
| `components/site-header.tsx` | `site-header.php` + `assets/js/site.js` | Fixed header, hide-on-scroll-down, mobile full-screen menu (clip-path), Dhaka clock, theme toggle |
| `components/site-footer.tsx` | `site-footer.php` | Ink footer, giant wordmark, contact CTA, Dhaka clock |
| `home/hero.tsx` | `index.php` + `assets/js/hero.js` | `<video>` hero (desktop/mobile sources), scroll parallax via rAF/GSAP ScrollTrigger, SplitText → CSS/JS word reveal |
| `home/stats.tsx` | `index.php` + counter JS | IntersectionObserver counters |
| `home/featured.tsx` | `index.php` | Server-rendered from `ProjectRepository` (is_featured or latest published) |
| `marquee.tsx` | shared include/CSS | Pure CSS `translateX` marquee |
| `home/index-list.tsx` | `index.php` + `index-list.js` | Hover/focus preview image swap |
| `project-card.tsx` | shared `includes/project-card.php` partial | Cursor-follow "View" badge via JS |
| `projects/page.tsx` + `project-grid.tsx` | `projects.php` | Server-side render + progressive enhancement; category filter + status + location search, pagination |
| `projects/[slug]/page.tsx` | `project.php?slug=` → SEO route `/project/{slug}` via .htaccess | Server-rendered detail: parallax hero image, facts table, gallery, units, enquiry CTA, related projects |
| `studio/page.tsx` | `studio.php` | Principles, process, landowner CTA; replaces/augments `about.php` |
| `landmark/page.tsx` + `landmark-hero` + `floor-scrubber` | `landmark.php` + `landmark.js` | Video hero, stats counters, scroll floor scrubber (GSAP ScrollTrigger), CTA |
| `contact/page.tsx` + `contact-form.tsx` | `contact.php` + `contact.js` | Floating-label form → POST `/api/v1/enquiries.php` → `leads` table; Maps embed |
| `page-intro.tsx` | shared markup pattern | `( NN ) — Eyebrow` + serif title |
| `motion/reveal.tsx`, `counter.tsx`, `parallax-image.tsx`, `dhaka-clock.tsx`, `theme-toggle.tsx`, `logo.tsx` | vanilla JS equivalents in `assets/js/motion.js`, `clock.js` | IntersectionObserver reveals, counters, parallax |

## Data source changes
- Next.js `lib/projects.ts` static array → **MySQL `projects` table** (already exists). Fields needed beyond current schema: `tagline`, `unit_sizes`, `storeys`, `is_featured`, SEO fields (`meta_title`, `meta_description`), `map_embed`, `brochure_path`. Added via versioned SQL files in `database/migrations/`.
- Company info (`company` const) → `site_settings` keys (`company_address_*`, `contact_phone`, `contact_email`, `office_hours`, `founded_year`).
- New content modules (services, reviews, news, events, blog, careers, landmark) get their own tables + admin CRUD.

## Asset migration
Copy from `Next.js Project/public/` → `suvastu-real-estate/public/assets/`:
- `images/*.webp|png` → `assets/img/` (9 project renders + logo.webp)
- `video/*.mp4` → `assets/video/` (hero cinematic desktop/mobile, landmark videos)
Seed the DB with the 9 projects using these images so the migrated design shows real content (admin can edit afterwards).

## Missing sections to complete (consistent with approved design)
- Services section/page, Reviews/testimonials, News/Events/Blog, Careers, contact form backend, WhatsApp CTA — designed in the same editorial style.
- Landmark module generalised: Next.js hardcodes "Skyline Avenue"; PHP version reads a `landmarks` record (default seeded to Skyline Avenue data) so admins can change it.

## Visual QA checklist (per prompt §4)
Viewports 1440 / 1366 / 768 / 390: header behaviour, hero video+parallax, section rhythm, card hover, index list preview, filter bar, project detail, landmark scrubber, contact form, footer, dark mode toggle, mobile menu.
