# Changes, December 2026

Stack, structure, database, content and page addresses are unchanged. No database update is needed.

## Bugs found and fixed

Each was reproduced on the original code before it was fixed.

**Admin**

- Leads CRM always showed "No leads found". Opening a lead or adding a note gave error 500. "+ New Lead" was lost without a message. Follow-ups had no server code. The "Assigned to me" filter did nothing.
- "Change Password" always failed. After a password change, other sessions stayed logged in.
- Forgot password: the code was always "expired" when MySQL runs in UTC, as on many hosts.
- Project form: the Status list went blank after each save.
- Landowner Queries: next/previous gave an error. The map link was broken for "lat,lng" entries.
- An uploaded logo, the footer note and the social links were saved but never shown on the website.
- Saving empty Super Admin settings removed the About text.
- Homepage title and tagline were ignored in image mode.
- Address, hours, WhatsApp, map, statistics, Managing Director text, LinkedIn and tracking IDs had no form. They do now.
- Files over the upload limit gave a misleading message.
- An invalid email for an admin gave error 500.

**Website**

- `/sitemap.xml` and the favicon gave 404. Unknown projects returned "200 OK".
- "All projects" on the homepage stopped at 12.
- Videos could not be sought, and iPhones may refuse to play them that way.
- Studio images were squashed, the Landmark title was invisible, the white logo disappeared on light backgrounds, and labels overlapped on the Land Owner form.
- Comments at the end of a line in `.env` became part of the value, so `production` mode was never active.

## Design

- One design system for all public pages (`site.css`), using Suvastu blue from the logo, with brass as accent. Fonts are stored in the project.
- Project cards: every card has the same square image area and the whole building is always visible. Nothing is stretched.
- Images rise into view, cards follow each other, pages fade in. "Reduce motion" is respected.
- The round cursor and its VIEW state are kept and smoother. It never blocks a click and is off on touch screens.
- Full-screen gallery with swipe and arrow keys, sticky filters, redesigned mobile menu and forms.
- Admin and Super Admin: new layout with side menu, clear tables, messages, empty and loading states, and a phone version. New: publish or unpublish several projects at once.

## Speed

| Page | Images before | Images after |
|---|---|---|
| Projects | 11.2 MB | 0.13 MB |
| Home (phone, without video) | 22.2 MB | 0.39 MB |
| Mir House | 61.5 MB | 0.63 MB |

Originals are kept. Smaller WebP copies are created automatically.

## SEO

- Titles, descriptions, canonical links, social previews, Schema.org and page content are in the HTML that Google receives.
- Automatic sitemap and robots.txt, real 404 page, 301 redirects for all old WordPress pages that have an equivalent.
- New page: Super Admin → SEO & Analytics.
- `.php` versions of the pages redirect to their `.html` versions, as `about.php` already did.
- The only text changed: the browser title of the About page said "Studio" and now says "About".

## Not tested

- Your cPanel hosting, LiteSpeed, real MySQL 5.7/8 (tested with MariaDB 10.11), PHP versions other than 8.3
- Real email delivery, live Google Analytics, Tag Manager and Search Console, Google Maps display
- Safari, iPhone and Firefox (tested in Chromium at 320, 390, 820 and 1440 px)
- Your own database (it was not in the ZIP; the structure and sample projects from the project were used)

## Left as it was

- Tables for units, news, events, blog, services, reviews, careers and media exist, but the project never had pages for them.
- Unused old files stay in place: `public/includes/site-header.php`, `site-footer.php`, `public/assets/js/{main,projects,project,building}.js`, the Three.js and GSAP files, and the `tools/inline-*` and `tools/reinline-*` scripts. **Do not run those tools:** they would paste the old design back into the pages.

## Files created

```text
app/config/redirects.php
app/services/ImageService.php
app/services/PageRenderer.php
app/services/RedirectService.php
app/services/SeoService.php
app/storage/cache/.gitkeep
database/install-fresh.sql
deployment/01-CPANEL-OVERVIEW.md
deployment/02-SUBDOMAIN-CREATION.md
deployment/03-PROJECT-UPLOAD.md
deployment/04-MYSQL-DATABASE-SETUP.md
deployment/05-APPLICATION-CONFIGURATION.md
deployment/06-STAGING-TESTING.md
deployment/07-SEO-CONFIGURATION.md
deployment/08-MAIN-DOMAIN-MIGRATION.md
deployment/09-ROLLBACK-GUIDE.md
deployment/DEPLOYMENT-CHECKLIST.md
deployment/README.md
deployment/deployment-guide.html
deployment/examples/env.live.txt
deployment/examples/env.staging.txt
deployment/examples/main-domain.htaccess.txt
deployment/examples/setup-once.php.txt
docs/CHANGES-2026-12.md
public/.user.ini
public/404.html
public/api/v1/admin/leads/followup-done.php
public/api/v1/admin/leads/followup.php
public/assets/fonts/LICENSE.txt
public/assets/fonts/geist.woff2
public/assets/fonts/marcellus.woff2
public/assets/img/favicon-48.png
public/assets/img/icon-180.png
public/assets/img/icon-512.png
public/assets/js/cursor.js
public/assets/js/lightbox.js
public/page.php
public/robots.php
public/super-admin/seo.php
tools/build-image-cache.php
app/storage/cache/img/ (100 prepared images)
```

## Files changed

```text
.env.example
.gitignore
README.md
app/bootstrap.php
app/config/Config.php
app/core/Auth.php
app/core/Csrf.php
app/database/Database.php
app/helpers/functions.php
app/repositories/AdminRepository.php
app/repositories/LeadRepository.php
app/repositories/ProjectRepository.php
app/repositories/SettingsRepository.php
app/services/UploadService.php
app/validators/ProjectInput.php
docs/deployment.md
public/.htaccess
public/about.html
public/about.php
public/admin/account.php
public/admin/dashboard.php
public/admin/forgot-password.php
public/admin/hero.php
public/admin/leads.php
public/admin/login.php
public/admin/projects.php
public/admin/queries.php
public/admin/settings.php
public/api/v1/admin/account.php
public/api/v1/admin/hero.php
public/api/v1/admin/leads/export.php
public/api/v1/admin/leads/index.php
public/api/v1/admin/leads/item.php
public/api/v1/admin/leads/note.php
public/api/v1/admin/projects/images.php
public/api/v1/admin/projects/index.php
public/api/v1/admin/projects/item.php
public/api/v1/file.php
public/api/v1/landmark.php
public/api/v1/projects/index.php
public/api/v1/projects/show.php
public/api/v1/site-settings.php
public/api/v1/super-admin/admin-item.php
public/api/v1/super-admin/settings.php
public/api/v1/super-admin/system.php
public/assets/css/site.css
public/assets/css/style.css
public/assets/js/admin.js
public/assets/js/contact.js
public/assets/js/landowner.js
public/assets/js/site-static.js
public/assets/js/site.js
public/assets/js/static/contact.js
public/assets/js/static/home.js
public/assets/js/static/landmark.js
public/assets/js/static/landowner.js
public/assets/js/static/project.js
public/assets/js/static/projects.js
public/assets/js/static/studio.js
public/contact.html
public/contact.php
public/includes/admin-footer.php
public/includes/admin-header.php
public/includes/project-card.php
public/index.html
public/index.php
public/land-owner.html
public/land-owner.php
public/landmark.html
public/landmark.php
public/project.html
public/project.php
public/projects.html
public/projects.php
public/router.php
public/sitemap.php
public/studio.html
public/studio.php
public/super-admin/admins.php
public/super-admin/audit-logs.php
public/super-admin/dashboard.php
public/super-admin/login.php
public/super-admin/settings.php
public/super-admin/system.php
```

## File removed

```text
public/robots.txt (now created automatically)
```
