# 05 — Configure the application

All settings are in one file named `.env` in the `suvastu-app` folder.

## 1. Create the `.env` file

1. In **File Manager**, open `/home/CPANELUSER/suvastu-app`.
2. Click **+ File**, name it `.env` (with the dot) and create it. If you cannot see it afterwards, turn on **Settings → Show Hidden Files**.
3. Right-click `.env` → **Edit**.
4. Paste the block below. The same text is in `deployment/examples/env.staging.txt`.

<!-- include:examples/env.staging.txt -->

5. Change the lines described in the next table and click **Save Changes**.

## 2. What to change

| Setting | What to enter |
|---|---|
| `APP_URL` | `https://staging.example.com`, without a slash at the end. Used in the sitemap, canonical links and social previews. |
| `DB_NAME`, `DB_USER`, `DB_PASS` | The values from guide 04, including the `CPANELUSER_` part |
| `JWT_SECRET` | 64 random characters. At least 32 are required, or password reset stops working. |
| `SMTP_…` | Your mailbox (step 6) |
| `MAIL_RECIPIENT` | The address that receives new enquiries |
| `SEO_NOINDEX` | `true` on staging. This keeps Google away from the test copy and switches analytics off. |

To get random characters for `JWT_SECRET`: use cPanel's **Password Generator** (Manage My Databases → Add New User), set the length to 64 and untick symbols. Copy the result and do not create the user.

**Rules for the file**

- Keep passwords inside double quotes. If the password itself contains a double quote, use single quotes around it.
- Leave `APP_ENV=production` and `APP_DEBUG=false`. Debug mode shows internal details to visitors.
- Do not add `APP_BASE_PATH`. It is only for sites inside a subfolder.
- If a file `/home/CPANELUSER/.env` exists (one level above `suvastu-app`), the application reads that one **instead**. Normally there is none.

## 3. File permissions

Right-click → **Change Permissions**:

| What | Permission |
|---|---|
| All folders | `755` |
| All files | `644` |
| `.env` | `600` |
| `app/storage` and the folders inside it | `755` (use `775` only if System Health says "not writable") |

Extracting a ZIP usually sets the first two correctly. Never use `777`.

These folders must be writable by the website:

| Folder | Contents |
|---|---|
| `app/storage/uploads/` | Everything uploaded in the admin panel: `projects/`, `brochures/`, `hero/`, `branding/` |
| `app/storage/cache/` | Small WebP copies of large photos. Safe to delete: they are created again. |
| `app/storage/logs/` | Error log, one file per day |
| `app/storage/ratelimit/` | Protection against repeated logins and form spam |

## 4. Upload limits

Your project photos are up to 18 MB each, but many hosts allow only 2 MB by default. The file `public/.user.ini` already asks for higher limits:

```ini
upload_max_filesize = 32M
post_max_size = 128M
max_file_uploads = 20
memory_limit = 256M
max_execution_time = 120
```

It can take five minutes to work. **Check:** Super Admin → **System Health** → "Largest file upload". If it still shows a small number, set the same values in cPanel under **MultiPHP INI Editor** for `staging.example.com`, or ask your host.

## 5. The `.htaccess` files

You do not need to edit anything. Two files come with the project:

- `suvastu-app/.htaccess` blocks access to the private folders.
- `suvastu-app/public/.htaccess` handles page addresses, redirects, caching and security headers. cPanel may add a few lines for the PHP version. Leave them in place.

## 6. Email

1. In cPanel, open **Email Accounts → Create** and create `website@example.com`.
2. Next to it, click **Connect Devices**. The page shows the outgoing server and port.
3. Enter them in `.env`:

```ini
SMTP_HOST=mail.example.com
SMTP_PORT=465
SMTP_ENCRYPTION=ssl
SMTP_USERNAME=website@example.com
SMTP_PASSWORD="the mailbox password"
```

For port 587, use `SMTP_ENCRYPTION=tls`.

Without email the site still works and enquiries are saved in the admin panel, but nobody is notified and "Forgot password" cannot send codes. If messages arrive in spam, open cPanel → **Email Deliverability** and repair SPF and DKIM. If DNS is at Cloudflare, add the records there. See also `docs/email.md`.

## 7. Log in

If you imported your local database, use the same email and password as on your computer:

- Super Admin: `https://staging.example.com/super-admin/login.php`
- Admin: `https://staging.example.com/admin/login.php`

**Only for an empty database** you need to create the first Super Admin:

- With **Terminal** in cPanel: run `cd ~/suvastu-app && php tools/create-super-admin.php` and answer the questions.
- Without Terminal:
  1. Open `deployment/examples/setup-once.php.txt` and replace `CHANGE-THIS-KEY` with a long random word.
  2. Upload it as `suvastu-app/public/setup-once.php`.
  3. Open `https://staging.example.com/setup-once.php?key=YOUR-KEY` and fill in the form.
  4. **Delete `setup-once.php`.** It refuses to run a second time, but it does not belong on the server.

## 8. First check

1. Open `https://staging.example.com`. The homepage appears with your projects.
2. Open Super Admin → **System Health**. "Database" says `ok`, the storage lines say `yes`, and there are no red warnings.
3. Open `https://staging.example.com/.env`. You must get **403 Forbidden** or "Page not found", never the contents of the file.

## If something does not work

| You see | Usual cause | What to do |
|---|---|---|
| "Something went wrong" | Wrong database settings | Open the newest file in `app/storage/logs/`. It names the problem. |
| Pages show, but there are no projects | Database not connected, or the wrong one imported | Check `DB_NAME`, `DB_USER` and `DB_PASS`. Check the log. |
| Error 500 on every page | PHP older than 8.0, or `.htaccess` not supported | MultiPHP Manager. Also cPanel → **Errors**. |
| "Too many redirects" | Cloudflare SSL mode is "Flexible" | Cloudflare → SSL/TLS → set **Full (strict)** |
| Homepage works, `/project/…` gives 404 | `public/.htaccess` is missing | Upload it again. It is a hidden file. |
| Uploads fail on large photos | Upload limit | Step 4 |

Next: [06-STAGING-TESTING.md](06-STAGING-TESTING.md)
