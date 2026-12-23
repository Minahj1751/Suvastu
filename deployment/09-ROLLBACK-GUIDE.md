# 09 — Bring WordPress back

Use this if the new site has a serious problem on the main domain. It takes about five minutes. Nothing is deleted, so you can switch again later.

## Quick rollback

Works as long as `wordpress_backup` exists.

1. Open **File Manager** and go to `/home/CPANELUSER`. Turn on **Show Hidden Files**.
2. Create a folder `suvastu_offline`.
3. Open `public_html`. Select `suvastu-app` **and** `.htaccess`. Click **Move** and enter `/suvastu_offline`.
4. Open `/wordpress_backup`. **Select All** → **Move** → `/public_html`.
5. Check that `public_html/wp-config.php` and `public_html/.htaccess` are back.
6. Open **MultiPHP Manager** and set `example.com` to the PHP version WordPress used before.
7. If your host changed the document root for you (method B), ask them to set it back to `public_html`.
8. Clear the cache: Cloudflare → **Purge Everything**.
9. Open `https://example.com` in a private window, then log in at `/wp-admin/`.

The WordPress database was never changed, so there is nothing to restore there.

## If a visitor still sees the new site

Browsers remember permanent (301) redirects. For example, `/about-us/` may still jump to `/about.html` for people who visited while the new site was live. It clears by itself or with a private window.

If you expect to stay on WordPress for longer, add this at the very top of `public_html/.htaccess`. Without it, those visitors get a 404.

```apache
RewriteEngine On
RewriteRule ^about\.html$ /about-us/ [R=302,L]
RewriteRule ^contact\.html$ /contact-us/ [R=302,L]
RewriteRule ^land-owner\.html$ /landowners/ [R=302,L]
RewriteRule ^projects\.html$ /apartments-flats-commercial-space-for-sale-in-dhaka/ [R=302,L]
RewriteRule ^project/ /apartments-flats-commercial-space-for-sale-in-dhaka/ [R=302,L]
```

## If `wordpress_backup` is missing

1. **Files:** in File Manager, upload `wordpress-files.zip` to `/home/CPANELUSER` and extract it. Check that `wp-config.php` ends up in `public_html`.
2. **Database:** only if it was changed or deleted. In phpMyAdmin, open the WordPress database and import the `.sql` file from part 1 of guide 08.
3. **Everything:** cPanel cannot restore a full account backup by itself. Send the file to your host and ask them to restore it.

## Leads received while the new site was live

They stay in the database `CPANELUSER_suvlive`. In phpMyAdmin open `leads` and `landowner_queries` → **Export → CSV** and pass them to your sales team.

## Before you try again

1. Find the cause. Look at the newest file in `suvastu_offline/suvastu-app/app/storage/logs/` and at cPanel → **Errors**.
2. Fix it on staging and test it there.
3. Repeat guide 08 from step 8. For step 10, move `suvastu-app` and `.htaccess` back from `/suvastu_offline`.
