# 08 — Move to the main domain

> **Stop.** Continue only when guide 06 is signed off. WordPress is not deleted at any point: it moves to a backup folder, and guide 09 brings it back in about five minutes.

<!-- diagram:migration -->

Choose a quiet time, such as early morning. The switch itself takes about 15 minutes. Tell your team not to edit WordPress from now on.

# Part 1 — Back up WordPress

## 1. Full account backup

1. In cPanel, open **Backup**.
2. Under **Download a Full Account Backup**, click the button, choose **Home Directory** and generate it.
3. When the email arrives, download the file from File Manager to your computer.

If your host uses JetBackup or similar, use **Download** there. **Check in cPanel** which one you have.

## 2. WordPress files

1. In **File Manager**, turn on **Settings → Show Hidden Files**.
2. Open `public_html`, click **Select All**, then **Compress → Zip Archive**.
3. Name it `/wordpress-files.zip`, so it is saved in your home folder and not inside `public_html`.
4. Download it to your computer.

This includes `.htaccess`, all images (`wp-content/uploads`) and the SEO plugin files.

## 3. WordPress database

1. Open `public_html/wp-config.php` with **View** and find `DB_NAME`.
2. In **phpMyAdmin**, click that database.
3. **Export → Quick → SQL → Export**. Keep the file with the backup.

Titles, descriptions and SEO plugin settings are stored in this database.

## 4. SEO information

Save these in one folder on your computer:

| What | How |
|---|---|
| All addresses | Open `/sitemap_index.xml` and every sitemap inside it. Save each page. |
| Titles and descriptions | In WordPress, use the export function of your SEO plugin, or copy them by hand for the main pages and every project |
| Redirects | If an SEO or redirect plugin has a list, export it |
| `.htaccess` | Already in the ZIP. Keep a separate copy as well. |
| Search Console | **Performance → Pages → Export**. This shows which addresses bring visitors. |
| Analytics and Pixel IDs | Write down `G-…`, `GTM-…` and the Pixel ID |

## 5. Check the backup

Open the ZIP on your computer. You must see `wp-content`, `wp-config.php` and `.htaccess`. The SQL file must be larger than a few kilobytes. **Do not continue without this.**

# Part 2 — Prepare the live copy

Staging stays as it is, so you can still test there later. The live site gets its own copy and its own database.

## 6. Live database

1. **Manage My Databases:** create `suvlive` (full name `CPANELUSER_suvlive`).
2. **Add User To Database:** `CPANELUSER_suvapp` + `CPANELUSER_suvlive`, ALL PRIVILEGES.
3. In **phpMyAdmin**, click `CPANELUSER_suvstage` → **Export** → SQL.
4. Click `CPANELUSER_suvlive` → **Import** → choose that file.
5. In the live copy, delete the test leads and queries you made during testing. (You can also do this in phpMyAdmin → `leads` and `landowner_queries` → tick → Delete.)

## 7. Live files

1. In **File Manager**, go to `/home/CPANELUSER`.
2. Click **+ Folder** and create `suvastu-live`.
3. Select your staging folder `suvastu-app` → **Copy** → `/suvastu-live/suvastu-app`. (If staging is in `public_html/suvastu-staging`, copy that folder to the same place.)
4. Open `/suvastu-live/suvastu-app/.env` and change these lines. The full text is in `deployment/examples/env.live.txt`.

```ini
APP_URL=https://example.com
DB_NAME=CPANELUSER_suvlive
SEO_NOINDEX=false
```

If you changed anything on staging after making this copy, copy it again before the switch.

# Part 3 — Switch the main domain

## 8. Look for folders that must stay

Open **Domains** in cPanel and look at the **Document Root** column. If another domain or subdomain uses a folder **inside** `public_html` (for example `public_html/blog`, or `public_html/suvastu-staging`), that folder must stay where it is. Write the names down. `cgi-bin` and `.well-known` stay too.

## 9. Move WordPress out

1. In **File Manager**, go to `/home/CPANELUSER`.
2. Click **+ Folder** and create `wordpress_backup`.
3. Open `public_html`. Check that hidden files are shown.
4. **Select All**. Hold Ctrl and click to unselect `cgi-bin`, `.well-known` and the folders from step 8.
5. Click **Move**, enter `/wordpress_backup` and confirm.

The main domain now shows an error or an empty page. That is expected. Continue straight away.

## 10. Put the new site in

1. Go to `/home/CPANELUSER/suvastu-live`.
2. Select `suvastu-app` → **Move** → to `/public_html`.
3. You now have `/public_html/suvastu-app/public/index.html`.

## 11. Connect the main domain to the `public` folder

cPanel users cannot change the document root of the **main** domain. There are two ways round that. Both use the same folder, so you can start with method A and change later.

### Method A — a small `.htaccess` file (works on normal shared hosting)

1. Open `/public_html`, click **+ File** and create `.htaccess`.
2. Edit it and paste this. The same text is in `deployment/examples/main-domain.htaccess.txt`.

<!-- include:examples/main-domain.htaccess.txt -->

3. Save.

### Method B — your host changes the document root (cleaner)

Send your host this message. The folder must be inside `public_html`, which it is.

```text
Please change the document root of my main domain example.com
from public_html to public_html/suvastu-app/public
```

With method B you do not need the `.htaccess` file from method A.

## 12. PHP version

Moving WordPress also moved the `.htaccess` lines that cPanel uses for the PHP version.

1. Open **MultiPHP Manager**.
2. Tick `example.com`, choose the same version as staging (PHP 8.2 or 8.3) and click **Apply**.

cPanel adds a few lines to the `.htaccess` file. Leave them there.

## 13. SSL

1. Open **SSL/TLS Status**. `example.com` and `www.example.com` need a green padlock. If not, click **Run AutoSSL**.
2. If you use Cloudflare: SSL/TLS mode must be **Full (strict)**.

## 14. Clear the caches

1. Cloudflare → **Caching → Purge Everything**.
2. If your host has a cache tool (LiteSpeed, for example), flush it.
3. Open the site in a private browser window.

# Part 4 — Check the live site

Do these straight away, in this order:

| Test | Expected result |
|---|---|
| `https://example.com` | New homepage |
| `http://example.com` | Changes to `https` |
| `https://www.example.com` | Opens or redirects to your preferred version |
| Open a project, then an old address such as `/suvastu-mir-house-bashundhara/` | Project page / jumps to the project |
| Every address in guide 07, section 6 | Jumps to the right page |
| View source on the homepage | Does **not** contain `noindex`. The canonical link shows your real domain. |
| `/sitemap.xml` and `/robots.txt` | Show your real domain |
| Contact form and Land Owner form | Saved in the admin panel, and the email arrives |
| Admin and Super Admin login | Work |
| Upload an image in the admin panel | Works |
| Super Admin → **System Health** | No red warnings. "Search engines: allowed". |
| `https://example.com/suvastu-app/.env` | 403 or "Page not found" |

If something important fails and you cannot fix it within 15 minutes, use [09-ROLLBACK-GUIDE.md](09-ROLLBACK-GUIDE.md) and try again another day.

# Part 5 — Afterwards

1. The same day: submit `sitemap.xml` in Search Console and enter the Analytics IDs (guide 07).
2. For four weeks: look at Search Console → **Pages** once a week and add redirects for new 404s.
3. Keep `wordpress_backup` and the WordPress database for at least **three months**. They are not reachable from the internet.
4. Every week: export the live database in phpMyAdmin, and back up `public_html/suvastu-app/app/storage/uploads/`. Those two contain everything that changes.
5. Keep staging. Test every future change there first.

## Updating the live site later

Upload changed files over the old ones, but never overwrite `.env` or `app/storage/`. Keep a copy of the file you replace.
