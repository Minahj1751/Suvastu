# PROJECT AUDIT — Suvastu Real Estate

Date: 2026-12-20 · Auditor: Devin

## Scope
Two projects exist in `D:\New\Suvastu`:

- **Project A — `Next.js Project/`** — React/Next.js 16 frontend (design reference only).
- **Project B — `suvastu-real-estate/`** — PHP 8 monolith. **This is the production project.**

## Project B — PHP codebase

### Structure
```
suvastu-real-estate/
├── public/                  # web root
│   ├── index.php about.php contact.php projects.php project.php land-owner.php
│   ├── router.php           # front-controller fallback (API routing + 404)
│   ├── admin/               # login, dashboard, projects, queries, settings, account, forgot-password
│   ├── super-admin/         # dashboard, admins, settings, audit-logs, system, login
│   ├── api/v1/              # REST endpoints (auth, projects, landowner-queries, admin/*, super-admin/*, file.php)
│   ├── includes/            # site-header/footer, admin-header/footer
│   └── assets/              # css/style.css, js/*, vendor/{three,gsap,ScrollTrigger}
├── app/                     # private (outside web root): bootstrap, Config(.env), core (Auth/Csrf/Jwt/RateLimiter),
│                            # Database(PDO), repositories, services (Mailer/Upload/Audit), validators, storage/
├── database/schema.sql      # 8 tables
├── docs/, tools/            # deployment.md, email.md; create-super-admin, migrate, selftest, send-test-mail
└── composer.json            # phpmailer only; vendor/ already committed
```

### Stack & conventions
- PHP ≥ 8.0, PDO prepared statements, `password_hash`, sessions hardened (HttpOnly/Secure/SameSite, idle+absolute timeout), CSRF tokens, RBAC (`Auth::requireRole`), file-based rate limiting, audit logging, private upload storage served via `api/v1/file.php`.
- Frontend: semantic HTML + `style.css` (custom, not framework) + vanilla JS fetching `/api/v1/*`. Three.js r128 + GSAP + ScrollTrigger already vendored — homepage has a scroll-driven building-construction animation (`js/building.js`).
- `.env` config; `.htaccess` deny-all at root, `public/.htaccess` rewrites to `router.php`.

### What exists (working)
- Public: home (hero + 3D construction scroll + API-loaded project grid), about (placeholder-driven by settings), projects list (category/status chips + location search + pagination via API), project detail (client-side fetch), land-owner enquiry form (honeypot, rate limit, email via PHPMailer), contact (static info + map placeholder — **no form**).
- API: full REST surface documented in README §14.
- Admin: project CRUD + gallery images, landowner query management, contact settings, password/account.
- Super Admin: admin account management, branding/logo, global settings, audit logs, system health.
- DB schema: `admins`, `projects`, `project_images`, `landowner_queries`, `password_reset_otps`, `password_reset_tokens`, `session_versions`, `audit_logs`, `site_settings`.

### Gaps vs. master prompt
- **Design mismatch**: current UI (Playfair/Inter, gold/navy, card grid) does NOT match the approved Next.js design (Geist/Instrument Serif, ink/blue palette, editorial layout, video hero, dark ink footer, marquee, index list, floor scrubber).
- Missing public modules: Services, Reviews, News/Events/Blog, Careers, Landmark (exists only in Next.js), real Contact form, WhatsApp link.
- No CRM/lead pipeline (only `landowner_queries` with 4 statuses; no notes/follow-ups/assignment/UTM/export).
- No units management, floor plans, brochures, media library.
- No SEO layer (no sitemap.xml, robots.txt, OG tags, structured data, canonical).
- No analytics/marketing tags, no cookie consent.
- No dark-mode toggle on public site (Next.js has one).

## Project A — Next.js frontend (reference)

### Routes
`/` (home), `/studio`, `/projects`, `/projects/[slug]`, `/landmark`, `/contact`. Data is **hardcoded** in `lib/projects.ts` (9 projects, company info). No services/reviews/news/careers pages exist here either.

### Design system (must be preserved)
- Fonts: **Geist** (sans) + **Instrument Serif** (serif, incl. italic). Loaded via `next/font` → in PHP use Google Fonts CDN.
- Palette: light `oklch` neutrals, `--primary` ≈ oklch(0.49 0.19 262) (strong blue), ink `oklch(0.22 0.05 263)`; dark theme via `.dark` class toggle (`next-themes`, default light, `enableSystem=false`).
- Signature elements: fixed header that hides on scroll-down, hero over-video with scroll-driven clip-path/scale parallax, oversized serif headlines with word-by-word "SplitText" reveal, eyebrow labels `( 01 ) —`, counter stats, marquee of locations, hover-preview "Index" list, editorial project cards (4:5 image, status eyebrow, "Suvastu *Name*" serif title), sticky filter bar on projects page, project detail with parallax image + facts table + next-project link, landmark page with video hero + scroll floor-scrubber (32 storeys), contact page with underline-floating-label form + Google Maps embed, ink footer with giant "Suvastu" wordmark + Dhaka clock.
- Motion: `motion/react` (Framer) — in PHP reimplement with vanilla JS + IntersectionObserver + CSS transitions. GSAP/ScrollTrigger already vendored and can drive scroll effects.
- Assets: `public/images/*.webp|png` (9 project images + logo.webp), `public/video/*.mp4` (hero cinematic desktop+mobile, landmark 30468.mp4, 40673.mp4).

### Missing/incomplete in Next.js
- Contact form is fake (client-side only, no backend). Project data static. No blog/news/services/careers/reviews. Footer says "Design concept — not an official release."

## Technical risks
- CSP currently `script-src 'self' 'unsafe-inline'` — new inline `<script>` blocks and Google Fonts OK; video/img from self OK; Maps iframe needs `frame-src https://www.google.com` added to CSP.
- File-based rate limiter is per-server — acceptable for shared hosting.
- Existing DB has production data (admins, projects, queries) — **never drop tables**; use additive migrations only.
- Next.js uses Tailwind v4 + motion — none of it is reusable directly; port to hand-written CSS/JS.
- `img-src 'self' data: blob:` — Google Maps iframe OK after CSP update; fonts need `fonts.gstatic.com` (already allowed).
