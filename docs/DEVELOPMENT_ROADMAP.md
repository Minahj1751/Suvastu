# DEVELOPMENT ROADMAP — Suvastu Real Estate

Date: 2026-12-20 · Status tracker — update as phases complete.

## Phase status

| # | Phase | Status |
|---|---|---|
| 1 | Audit (this doc set) | ✅ Done |
| 2 | Frontend migration (Next.js design → PHP) | ✅ Core pages migrated (home, studio, projects, detail, landmark, contact, land-owner) |
| 3 | Public website completion | 🔄 Core done; services/reviews/news/blog/careers pages pending |
| 4 | Admin panel completion | 🔄 Leads CRM added; media library + content modules pending |
| 5 | Project & unit CMS | 🔄 Projects done + new fields; units table + admin UI pending |
| 6 | Lead CRM | 🔄 Leads pipeline, notes, follow-ups, CSV export, enquiry API done |
| 7 | Three.js / GSAP animations | ✅ Building animation exists; hero/scrubber port pending |
| 8 | Database architecture | 🔄 Upgrade script pending |
| 9 | SEO | ⬜ Pending |
| 10 | Analytics & marketing | ⬜ Pending |
| 11 | Security hardening | ✅ Mostly done; CSP update for Maps/video pending |
| 12 | Performance | ⬜ Pending |
| 13 | cPanel deployment | ⬜ Pending (docs exist; verify after changes) |
| 14 | Testing / QA | ⬜ Pending |
| 15 | Documentation & handover | 🔄 Audit docs done; rest pending |

## Execution order (this engagement)

1. **Assets**: copy Next.js images/videos → `public/assets/img|video`; seed DB projects from `lib/projects.ts` data.
2. **Design system**: new `assets/css/suvastu.css` implementing the Next.js visual language (Geist/Instrument Serif, oklch→sRGB palette, light/dark, eyebrow, serif display type, cards, header/footer, forms). Keep `style.css` for admin.
3. **Layout**: rewrite `site-header.php` / `site-footer.php` to the approved design; add `theme.js`, `motion.js` (reveal/counter/parallax/clock), `site.js` (header hide, mobile menu).
4. **Pages**: `index.php` (video hero, stats, featured, marquee, index list), `studio.php` (≈About), `projects.php` (editorial grid + filters), `project.php` (SEO slug route, detail layout), `landmark.php` (video hero + floor scrubber), `contact.php` (floating-label form → leads API + map embed). `about.php` → 301 to `studio.php`.
5. **DB upgrade**: versioned SQL files in `database/migrations/` + `tools/migrate.php` — new `projects` columns, `leads`, `lead_notes`, `units`, `services`, `landmarks`, `reviews`, `news`, `events`, `blog_posts`, `careers`, `job_applications`, `contact_submissions`, `media`.
6. **APIs**: `api/v1/enquiries.php` (contact + project inquiry → leads, UTM capture, honeypot, rate limit, email notify); public endpoints for services/reviews/news/blog/careers/landmark; `sitemap.php`/`robots.txt`.
7. **Admin**: leads CRM (pipeline statuses, notes, follow-ups, assignment, CSV export), contact inquiries, units per project, services/reviews/news/events/blog/careers CRUD — reusing existing admin UI conventions (`Admin.api`, cards, tables).
8. **SEO/perf**: meta/OG per page, canonical, sitemap.xml, robots.txt, JSON-LD (Organization/RealEstateAgent/Article), lazy loading, responsive images.
9. **QA + docs**: viewport checks, form flows, security pass, deployment guide update, handover docs.

## Decisions
- Keep existing admin/super-admin architecture and API style; extend, don't replace.
- `land-owner.php` stays (its own workflow) AND feeds `leads` with source=`landowner`.
- Dark mode: CSS-variable driven `.dark` class, toggle in header (matches Next.js).
- Three.js building animation: keep on homepage below hero (already works); evaluate placement vs. Next.js design which has no 3D — keep as an approved extra section between hero and stats, or move to landmark page. **Decision: keep, it was previously approved and adds value.**
