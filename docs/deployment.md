# Deployment Guide — Suvastu Real Estate on cPanel Shared Hosting

Target: shared hosting (cPanel) running alongside an existing WordPress site.
**Never modify WordPress files** (`index.php`, `wp-admin`, `wp-includes`, `wp-content`, root `.htaccess`) without a backup and explicit reason.

---

## Pre-flight checks on the host

Confirm with your host (cPanel → Select PHP Version / MultiPHP INI):

- PHP **8.0+** (8.1/8.2 recommended)
- Extensions: `pdo_mysql`, `openssl`, `fileinfo`, `mbstring`, `curl` (optional)
- `mod_rewrite` enabled (`.htaccess` honored)
- Outbound SMTP allowed on port 587/465 (ask host if unsure)
- `upload_max_filesize` / `post_max_size` ≥ 8 MB for image uploads
- MySQL 5.7+ / MariaDB 10.3+

---

## Option A — Subdirectory (e.g. `example.com/real-estate/`)

Use this when the WordPress site stays at the domain root.

1. **Back up WordPress first** (files + database export via phpMyAdmin/cPanel Backup).
2. Upload the project **outside** `public_html` if possible, e.g.
   `home/user/suvastu-app/`. If you must keep everything under `public_html`,
   upload to `public_html/real-estate-app/` (private parts are still protected
   by the root `.htaccess` deny rule + `app/storage/.htaccess` files).
3. The **web-accessible folder is `public/`**. Two layouts work:

   **A1 — `public/` as docroot via `.htaccess` (recommended):**
   - Put app at `public_html/real-estate/` with this structure:
     ```
     public_html/real-estate/
       app/  database/  docs/  tools/  vendor/  .env
       public/           ← contains index.php, .htaccess, assets/
     ```
   - In cPanel → **Domains** (or Aliases), you cannot easily change docroot for
     a subdirectory on most shared hosts. Instead, deploy so that
     `public_html/real-estate/` itself serves the site:
     - Move the *contents* of `public/` up into `real-estate/`, OR
     - Add a small `public_html/real-estate/index.php` shim:
       ```php
       <?php
       // Shim: real-estate/ -> real-estate-app/public/
       require __DIR__ . '/real-estate-app/public/index.php';
       ```
       and copy `real-estate-app/public/.htaccess` to `real-estate/.htaccess`
       (rewrite rules still apply because the shim sits in the docroot).
   - **Simpler and safest:** deploy the *entire* project to
     `public_html/real-estate/` and point the folder's docroot content at
     `public/` by making `real-estate/index.php` the shim above and copying
     `public/.htaccess` → `real-estate/.htaccess`. All asset URLs are generated
     with `APP_BASE_PATH=/real-estate` so they resolve correctly.

   **A2 — Keep `public/` as a real subfolder:**
   Site lives at `example.com/real-estate/public/` — works but ugly URLs.
   Not recommended.

4. Set in `.env` (placed **outside** `public_html` where possible, else inside
   the app folder which is denied by `.htaccess`):
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://example.com/real-estate
   APP_BASE_PATH=/real-estate
   DB_* = your cPanel MySQL credentials
   JWT_SECRET=<openssl rand -hex 32>
   SMTP_* = your mailbox credentials
   ```
5. Create the MySQL database + user in cPanel → MySQL Databases, then import
   `database/schema.sql` via phpMyAdmin.
6. Upload `vendor/` — **with SSH/Composer:** run `composer install --no-dev`
   locally and upload `vendor/`, or run `composer install` on the server.
   **Without SSH:** run `composer install` locally and FTP-upload the whole
   `vendor/` directory (it is self-contained; PHPMailer has no extensions).
7. Create the first Super Admin via CLI. **No SSH?** Upload a one-time PHP
   runner (see below), run it once in the browser, then delete it.

### No-SSH one-time setup runner

Create `public/setup-once.php` **temporarily** (delete immediately after):

```php
<?php
// TEMPORARY — delete after use!
if (PHP_SAPI !== 'cli' && ($_GET['key'] ?? '') !== 'PASTE-A-RANDOM-KEY-HERE') { http_response_code(403); exit; }
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI === 'cli' || true) {
    $name = $_POST['name'] ?? 'Admin';
    $email = $_POST['email'] ?? '';
    $pass = $_POST['password'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $email && strlen($pass) >= 10) {
        $id = AdminRepository::create($name, $email, $pass, 'super_admin');
        echo "Created super admin id=$id. DELETE THIS FILE NOW.";
    } else {
        echo '<form method="post"><input name="name" placeholder="Name"><input name="email" placeholder="Email"><input name="password" type="password" placeholder="Password (min 10)"><button>Create</button></form>';
    }
}
```

Visit `https://example.com/real-estate/setup-once.php?key=...`, submit the form,
then **delete the file**. Prefer CLI when SSH is available.

---

## Option B — Subdomain (e.g. `projects.example.com`)

1. cPanel → **Domains** → create subdomain `projects.example.com`.
2. Set its **document root** to the app's `public/` folder, e.g.
   `home/user/suvastu-app/public` (upload the whole project to
   `home/user/suvastu-app/` first).
3. Leave `APP_BASE_PATH` empty; `APP_URL=https://projects.example.com`.
4. Same DB/env/vendor/super-admin steps as Option A.
5. WordPress is untouched — different docroot entirely.

---

## WordPress coexistence rules

- Option A: never edit the **root** `.htaccess` unless required. The app's
  rewrite rules live in `real-estate/.htaccess` (or `public/.htaccess`) and are
  scoped to that folder only.
- Option B: no interaction at all.
- Both apps can share the same MySQL server but should use **separate databases
  and users**.

---

## Post-deploy checklist

- [ ] `https://.../` loads; HTTP redirects to HTTPS (force in cPanel → SSL/TLS or .htaccess)
- [ ] `/.env`, `/app/`, `/database/`, `/app/storage/` return 403/404
- [ ] `/api/v1/projects` returns JSON
- [ ] Admin login works; super-admin login rejects normal admins
- [ ] Landowner form submits; email arrives (run `tools/send-test-mail.php` or the setup runner equivalent via a temp script)
- [ ] Image upload works (check `upload_max_filesize`)
- [ ] Delete any temporary setup files

## Backups

- DB: phpMyAdmin export or cPanel backup, schedule weekly.
- Files: cPanel backup or FTP the project folder **excluding** `app/storage/uploads`
  is NOT recommended — include uploads; they are user content.
- Restore: re-import SQL, re-upload files, verify `.env` secrets unchanged.
