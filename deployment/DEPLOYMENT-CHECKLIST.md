# Deployment checklist

## A. Hosting

- [ ] PHP 8.0 or newer is available, with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` and `gd`
- [ ] MySQL 5.7+ or MariaDB 10.3+
- [ ] About 1 GB of free disk space
- [ ] I know whether DNS is at Cloudflare

## B. Staging

- [ ] Subdomain created, document root ends in `suvastu-app/public`
- [ ] DNS record added at Cloudflare (if used)
- [ ] PHP version set for the subdomain
- [ ] SSL padlock is green
- [ ] ZIP made without `.git` and `.env`, uploaded, extracted, ZIP deleted
- [ ] `suvastu-app/public/index.html` is in the right place
- [ ] Local admin passwords changed, then database exported from my computer
- [ ] Database and user created, ALL PRIVILEGES given
- [ ] Data imported, 22 tables present
- [ ] `.env` created: `APP_ENV=production`, `APP_DEBUG=false`, `SEO_NOINDEX=true`
- [ ] New `JWT_SECRET` with 64 characters
- [ ] `.env` permission is `600`
- [ ] System Health shows no red warnings
- [ ] `setup-once.php` deleted (if it was used)

## C. Testing

- [ ] All public pages, on computer and phone
- [ ] VIEW cursor on project cards
- [ ] Contact and Land Owner forms: saved, and email received
- [ ] Projects: create, edit, images, brochure, publish, unpublish, delete
- [ ] Leads: status, assign, note, follow-up, CSV
- [ ] Landowner Queries, Hero Media, Settings
- [ ] Change password and Forgot password
- [ ] Normal admin cannot open Super Admin
- [ ] `.env`, `app/` and `database/` cannot be opened in the browser
- [ ] Large photo upload works

## D. SEO before going live

- [ ] WordPress titles and descriptions copied to SEO & Analytics and to the projects
- [ ] Current WordPress sitemap compared with the redirect table in guide 07
- [ ] Velora Vista: project added, or decision made
- [ ] Privacy policy and data deletion pages: decided and ready
- [ ] Address, phone, WhatsApp and social links filled in under Site Settings

## E. WordPress backup

- [ ] Full account backup downloaded
- [ ] `wordpress-files.zip` downloaded and opened
- [ ] WordPress database exported
- [ ] Sitemaps, titles, redirects and Search Console export saved
- [ ] PHP version of the WordPress site written down

## F. Go live

- [ ] Live database created and filled
- [ ] Live `.env`: real domain, live database, `SEO_NOINDEX=false`
- [ ] Folders of other domains inside `public_html` identified
- [ ] WordPress moved to `wordpress_backup`
- [ ] `suvastu-app` moved into `public_html`
- [ ] `public_html/.htaccess` created (or document root changed by the host)
- [ ] PHP version set for the main domain
- [ ] SSL padlock is green, caches purged
- [ ] All checks from guide 08, part 4 passed

## G. Afterwards

- [ ] Sitemap submitted in Search Console
- [ ] Analytics shows visits in Realtime
- [ ] Weekly database and uploads backup planned
- [ ] Reminder set: check Search Console 404s weekly for four weeks
- [ ] Reminder set: decide about `wordpress_backup` after three months
