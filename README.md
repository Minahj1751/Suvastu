# Suvastu Real Estate

Full-stack real estate website + admin system: public website, versioned PHP
REST API, Normal Admin panel, and developer-only Super Admin panel — one
integrated monolith deployable on ordinary PHP/MySQL shared hosting (cPanel).

## 1. Features

- Public site: Home (video or slideshow hero), Projects (category + status
  filters, **location-only search**, Previous/Next pager), project pages with
  gallery and brochure, Studio, Landmark, About, Contact and Land Owner forms.
- SEO: server-rendered titles, descriptions, canonical links, Open Graph and
  Schema.org data, automatic sitemap and robots.txt, 301 redirects including a
  map of the old WordPress addresses.
- REST API (`/api/v1/`) with JSON responses, pagination, server-side validation.
- Landowner enquiries: stored in MySQL, email notification via SMTP (PHPMailer),
  honeypot + rate-limit + optional reCAPTCHA spam protection.
- Admin panel (`/admin/`): project CRUD with image, brochure and SEO fields,
  Leads CRM with notes, follow-ups and CSV export, query management, homepage
  hero, contact settings, own-password change, OTP + JWT password reset.
- Super Admin panel (`/super-admin/`): admin account management, branding/logo,
  global settings, SEO & analytics, audit logs, system health.
- Security: PDO prepared statements, bcrypt password hashing, secure sessions
  (HttpOnly/Secure/SameSite, regeneration, idle+absolute timeouts), CSRF tokens,
  RBAC enforced server-side, rate limiting, audit logging, secure upload handling,
  security headers, secrets outside web root.

## 2. Tech stack & requirements

- PHP **≥ 8.0** (8.1/8.2 recommended), MySQL 5.7+/MariaDB 10.3+, PDO_MYSQL
- Extensions: `pdo_mysql`, `openssl`, `fileinfo`, `mbstring`
- Recommended: `gd` with WebP (small copies of large photos), `exif`
- PHPMailer 6 (Composer)
- Frontend: semantic HTML5, CSS3, Vanilla JS — no framework, no Node.js runtime

## 3. Architecture & folder structure

```
suvastu-real-estate/
├── public/                  # WEB ROOT: only this folder is publicly reachable
│   ├── index.html projects.html project.html studio.html landmark.html
│   │   about.html contact.html land-owner.html 404.html   # page content
│   ├── page.php             # serves those pages with SEO tags and live data
│   ├── sitemap.php robots.php   # answer /sitemap.xml and /robots.txt
│   ├── .htaccess            # clean addresses, redirects, caching, headers
│   ├── .user.ini            # upload limits
│   ├── admin/  super-admin/ # the two admin panels
│   ├── api/v1/              # REST endpoints (see §14)
│   ├── includes/            # admin header/footer, project card
│   └── assets/
│       ├── css/site.css     # public design system
│       ├── css/style.css    # admin design
│       ├── js/              # site-static.js (shared), static/*.js (per page),
│       │                    #   cursor.js, admin.js
│       └── fonts/ images/ img/ vendor/
├── app/                     # PRIVATE: never web-accessible
│   ├── bootstrap.php        # config, autoload, session, headers, exceptions
│   ├── config/              # Config.php (.env loader), redirects.php
│   ├── core/                # Auth (RBAC), Csrf, Jwt, RateLimiter
│   ├── database/  repositories/  validators/  helpers/
│   ├── services/            # PageRenderer, SeoService, RedirectService,
│   │                        #   ImageService, UploadService, Mailer, AuditService
│   └── storage/             # uploads/, cache/, logs/, ratelimit/
├── database/                # suvastu_db.sql (full empty schema),
│                            #   migrations/ (upgrade history), backups/ (local exports)
├── deployment/              # cPanel guide: start with README.md
├── docs/  tools/  vendor/
└── .env.example  .env (git-ignored)  composer.json  .htaccess
```

`app/` sits outside `public/`. On hosts that cannot place files outside the
docroot, the project root `.htaccess` denies all web access and
`app/storage/**/.htaccess` adds a second layer. See `deployment/`.

## 4–6. Local setup (XAMPP)

1. Install XAMPP; start **Apache** and **MySQL** from the control panel.
2. Copy `suvastu-real-estate/` to `C:\xampp\htdocs\suvastu-real-estate\`
   (or any htdocs subfolder).
3. Create database `suvastu_real_estate` in phpMyAdmin
   (http://localhost/phpmyadmin → New → name it → utf8mb4_unicode_ci → Create).
4. Select the DB → **Import** → choose `database/suvastu_db.sql` → Go.
5. Copy `.env.example` → `.env` and set values (defaults already work for
   XAMPP: `DB_USER=root`, `DB_PASS=` empty, `APP_ENV=development`).
6. Run `composer install` in the project folder (installs PHPMailer).
   Without Composer, manually upload `vendor/phpmailer/phpmailer/` — see §8.

Browse to `http://localhost/suvastu-real-estate/public/` — the app lives under
`public/` because that is the web root.

## 7. Configuration & secrets

All configuration is in `.env` (see `.env.example` for every key). `.env` is
git-ignored. On shared hosting place it **outside** `public_html` when possible;
the loader also checks `../.env` relative to the project root before falling
back to the in-project file. OTP requests and verification have separate IP
limits; legacy `RATE_LIMIT_OTP_MAX` values remain supported as a fallback.

Generate secrets:
- `JWT_SECRET`: `php -r "echo bin2hex(random_bytes(32));"`
- DB password: create a dedicated MySQL user (least privilege — no root in prod).

## 8. Dependencies

```
composer install --no-dev
```

Only runtime dep is `phpmailer/phpmailer`. Three.js/GSAP are already vendored
in `public/assets/vendor/` — no Node/npm needed.

**No-SSH deployment:** run `composer install` on your dev machine and upload
the entire `vendor/` directory via FTP/cPanel File Manager.

## 9–10. SMTP & deliverability

See **docs/email.md** — full SMTP config, SPF/DKIM/DMARC guidance, test
procedure (`php tools/send-test-mail.php you@example.com`), and a
troubleshooting table. Inbox placement is never guaranteed; SMTP acceptance
only means the server accepted the message.

## 11. Create the first Super Admin (secure, one-time)

```
php tools/create-super-admin.php
```

Prompts for name/email/password (hidden input). Re-running with the same email
updates the password. **No default credentials exist anywhere in the code.**
No SSH? Use the temporary `setup-once.php` runner described in
`deployment/05-APPLICATION-CONFIGURATION.md`, then delete it.

## 12. Normal Admin accounts

Super Admin → **Manage Admins** → create accounts (normal `admin` role only).
Admins log in at `/admin/login.php`. Password reset for any admin:
`/admin/forgot-password.php` (email → 6-digit OTP → new password).

## 13. Role / permission matrix

| Capability | `admin` | `super_admin` |
|---|---|---|
| Login to `/admin/` | ✅ | ✅ (redirects appropriately) |
| Login to `/super-admin/` | ❌ (denied) | ✅ |
| Create/edit/delete/publish projects | ✅ | ✅ |
| View/update landowner queries | ✅ | ✅ |
| Edit contact settings | ✅ | ✅ |
| Change own password | ✅ | ✅ |
| Manage admin accounts | ❌ | ✅ (normal admins only) |
| Suspend/activate admins | ❌ | ✅ |
| Homepage hero | ✅ | ✅ |
| Site branding, logo, social, SEO & analytics | ❌ | ✅ |
| Audit logs, system health | ❌ | ✅ |

Enforcement is server-side in `Auth::requireRole()` on every protected page and
API endpoint — hiding UI elements is cosmetic only.

## 14. API reference — `/api/v1/`

All responses: `{ "success": bool, "message": string, "data"?: ..., "errors"?: {...} }`.
Errors use proper HTTP codes (400/401/403/404/405/419/422/429/500).

Session-authenticated endpoints also require the `X-CSRF-Token` header
(value returned as `csrf_token` at login, or `Csrf::token()` in pages).

### Public

| Method & path | Body / params | Notes |
|---|---|---|
| `POST auth/login.php` | `{email, password}` | Returns admin + `csrf_token`. Rate-limited. |
| `POST auth/logout.php` | — | Destroys session. |
| `POST auth/forgot-password.php` | `{email}` | Always generic response; emails OTP if account exists. |
| `POST auth/verify-otp.php` | `{email, otp}` | OTP expires in 3 min; returns `{reset_token, expires_in}` (JWT, 5 min, single-use). |
| `POST auth/reset-password.php` | `{reset_token, password, password_confirm}` | Consumes token, bumps session version (logs out everywhere), emails notice. |
| `GET projects/index.php` or `GET projects/` | `?category=&status=&location=&page=&per_page=` | Published only. `location` is the ONLY search field. Max 50/page. |
| `GET projects/show.php?id=` or `?slug=` | — | Single published project + gallery. |
| `POST landowner-queries.php` | JSON: name, phone, email, location_name, land_size, land_unit(katha/bigha/square_feet), map_location(url or "lat,lng"), ownership_type(owner/on_behalf), message, website(honeypot) | 201 on success. Rate-limited per IP; optional reCAPTCHA if configured. |
| `GET file.php?path=...` | — | Streams private uploaded images (path-traversal safe). |

### Admin (role: admin or super_admin, session + CSRF)

| Method & path | Notes |
|---|---|
| `GET admin/stats` | Dashboard counts. |
| `GET admin/projects?category=&status=&published=` | All projects incl. drafts. |
| `POST admin/projects` | Create. Multipart `cover_image` file or `cover_image_path`. |
| `GET admin/projects/item.php?id=` | Full project + gallery images. |
| `PATCH admin/projects/item.php?id=` | Update (same fields as create; slug immutable). |
| `DELETE admin/projects/item.php?id=` | Deletes project, gallery rows, files. |
| `POST admin/projects/images.php?project_id=` | Multipart `image`, optional `alt_text`, `sort_order`. |
| `DELETE admin/projects/image-delete.php?id=&project_id=` | Remove gallery image. |
| `GET admin/queries?status=&q=&page=&per_page=` | Searchable/filterable list. |
| `GET admin/queries/item.php?id=` | Full enquiry detail. |
| `PATCH admin/queries/item.php?id=` | `{query_status: new/contacted/in_progress/closed}`. |
| `GET admin/settings` / `PATCH admin/settings` | Contact settings only (allowlisted keys). |
| `POST admin/account` | `{current_password, new_password, new_password_confirm}` — invalidates all sessions. |

| `GET/POST admin/leads/`, `admin/leads/item.php`, `note.php`, `followup.php`, `followup-done.php` | Leads CRM: list, create, update, notes, follow-ups. |
| `GET/POST/PATCH/DELETE admin/hero` | Homepage hero mode, texts and media. |

### Super Admin only (role: super_admin)

| Method & path | Notes |
|---|---|
| `GET super-admin/system` | Health info — no secrets. |
| `GET super-admin/admins` | List admin accounts. |
| `POST super-admin/admins` | Create **normal admin only** — `super_admin` cannot be created via API. |
| `PATCH super-admin/admin-item.php?id=` | Update name/email/status of normal admins. Super-admin accounts and self-modification are refused. |
| `GET/PATCH super-admin/settings` | Branding keys (site_name, tagline, hero, socials). |
| `POST super-admin/settings` | Multipart `logo` upload. |
| `GET super-admin/audit-logs?action=&page=` | Audit trail with actor join. |

## 15. How the pages are put together

- The text of each public page is in its `.html` file. `public/page.php` serves
  it, fills in contact details, projects and SEO tags, and passes the data to
  the scripts so the first view needs no extra request.
- `assets/js/static/{home,projects,project,studio,landmark,contact,landowner}.js`
  handle the behaviour of one page each. `site-static.js` is shared (menu, theme,
  reveal animation, image sizes).
- `cursor.js` draws the round cursor and its VIEW state. It only starts on
  devices with a mouse and never receives clicks itself.
- `admin.js`: `Admin.api(path, opts)` wrapper with `X-CSRF-Token` header,
  401 → login redirect.
- Large uploads are served through `api/v1/file.php?path=…&w=…`, which creates
  a smaller WebP copy once and keeps it in `app/storage/cache/`.

## 16. Managing projects (admin UI)

`/admin/projects.php`: the top form creates/edits (Edit button prefills via
`?edit=ID`), the table lists all projects with draft/published state, filters,
delete (confirm), and a per-project **Images** gallery manager. Cover image is
optional; gallery images are separate uploads.

## 17. Managing landowner queries

`/admin/queries.php`: search box (name/phone/email/location), status filter,
view detail (safe `tel:`/`mailto:` links, map link), update status
New → Contacted → In Progress → Closed.

## 18. Changing the logo

`/super-admin/settings.php` → upload logo (Super Admin only). Served privately
via `file.php`; replaces the previous file.

## 19. Animation

Images rise into view once as they enter the screen, project cards follow each
other with a short delay, and pages fade in. All of it is in `site.css` and
`site-static.js`. With "reduce motion" turned on in the operating system,
everything appears immediately. Without JavaScript nothing stays hidden.

## 20. Tests & security checks

```
php tools/selftest.php        # JWT, validators, rate limiter (no DB needed)
php tools/migrate.php         # apply schema (CLI)
php tools/send-test-mail.php  # SMTP check
```

Manual security checks performed during development: SQL injection (all queries
parameterized), XSS (all output escaped via `e()`/`Admin.esc`), IDOR (object
lookups scoped), privilege escalation (role allowlists, no role field accepted
from input), CSRF (tokens on all state-changing requests), upload abuse
(MIME+finfo+getimagesize+random names+private storage).

## 21–23. cPanel deployment and WordPress migration

See **[deployment/](deployment/README.md)**. Open
`deployment/deployment-guide.html` for the visual version. It covers the testing
subdomain, database, configuration, SEO, moving the main domain and rolling back.

## 24. Production configuration

- `APP_ENV=production`, `APP_DEBUG=false`
- `SEO_NOINDEX=true` on test copies, `false` on the live domain
- HTTPS enforced (bootstrap redirects when not HTTPS; also enable host SSL)
- `.env` outside web root; least-privilege DB user
- `php_flag engine off` + `Require all denied` inside `app/storage/uploads/`
- Directory listing disabled (`Options -Indexes`)
- CSP/security headers set in `bootstrap.php` and `.htaccess`

## 25. Backup / restore / rollback

- DB: phpMyAdmin export (weekly). Files: cPanel backup or FTP archive.
- Rollback: keep the previous release folder; swap docroot/symlink or restore
  files + DB dump. Test restores quarterly.

## 26. Troubleshooting

| Problem | Check |
|---|---|
| White screen / 500 | `APP_DEBUG=true` temporarily; check `app/storage/logs/app-*.log` |
| DB connection error | `.env` DB_* values; MySQL user privileges; host/port |
| API returns 401 | Session expired → log in again; check cookie flags vs HTTPS |
| CSRF 419 | Token stale after login — reload page; ensure cookies enabled |
| Uploads fail | `upload_max_filesize`/`post_max_size`; `app/storage/uploads/` writable |
| Images 404 | `file.php?path=` param; file exists under `app/storage/uploads/` |
| Emails not arriving | docs/email.md — SMTP creds, SPF/DKIM/DMARC, logs |
| Images heavy or slow | `gd` with WebP active? See System Health. `php tools/build-image-cache.php` prepares all copies. |
| Subdirectory assets 404 | Set `APP_BASE_PATH=/real-estate` in `.env` |

## 27. Go-live checklist & known limitations

- [ ] `.env` production values set; `APP_DEBUG=false`
- [ ] HTTPS live; HTTP→HTTPS redirect verified
- [ ] First super admin created via CLI/setup-runner; temp files deleted
- [ ] Normal admin account created for staff
- [ ] SMTP test email received; SPF/DKIM/DMARC published
- [ ] Sample project + landowner test submission verified end-to-end
- [ ] WordPress site verified unaffected
- [ ] Backups scheduled

**Known limitations:**
- reCAPTCHA is optional and unconfigured by default (honeypot + rate limit active).
- No 2FA yet — strong passwords + IP allowlisting at the web-server level are
  the recommended compensating controls for `/super-admin/`.
- Email template is basic HTML; SPF/DKIM/DMARC are DNS-side responsibilities.
- Rate limiter is file-based (per-server); behind multiple nodes use a shared store.
- No claim of "unhackable" — shared hosting imposes residual risks documented
  in docs; keep PHP/core deps updated.
