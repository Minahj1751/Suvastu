# 02 — Create the testing subdomain

The new website first runs on `staging.example.com`. The main domain keeps showing WordPress the whole time.

<!-- diagram:subdomain -->

## 1. Create the subdomain

1. In cPanel, open **Domains**.
2. Click **Create A New Domain**.
3. In **Domain**, type `staging.example.com`.
4. **Untick** "Share document root (…/public_html) with example.com". This matters: if it stays ticked, the subdomain shows WordPress.
5. In **Document Root**, delete the suggestion and type:

```text
suvastu-app/public
```

6. Click **Submit**.

> **Why `/public`?** Only the `public` folder of this project may be visible on the internet. The application code, the passwords file (`.env`) and uploaded originals sit one level above it, out of reach.

### If cPanel refuses that folder

Some hosts only allow document roots inside `public_html`. In that case type this instead:

```text
public_html/suvastu-staging/public
```

It works the same, and WordPress is not affected: the project's own `.htaccess` blocks everything except the `public` folder. In guides 03 to 06, read `/home/CPANELUSER/public_html/suvastu-staging/` wherever you see `/home/CPANELUSER/suvastu-app/`, and name the folder in your ZIP `suvastu-staging`. The different name matters: guide 08 later uses `public_html/suvastu-app` for the live site.

## 2. If your DNS is at Cloudflare

Skip this part if your domain does not use Cloudflare.

1. Log in to Cloudflare and choose your domain.
2. Open **DNS → Records → Add record**.
3. Type: **A**. Name: `staging`. IPv4 address: the same address as your main domain (shown in cPanel as **Shared IP Address**).
4. Set the proxy to **DNS only** (grey cloud) for now, so cPanel can issue the certificate.
5. Save.

## 3. Choose the PHP version

1. Open **MultiPHP Manager**.
2. Tick `staging.example.com`.
3. Choose **PHP 8.2** or **8.3** and click **Apply**.

Changing the version for the subdomain does not change it for WordPress. With CloudLinux "Select PHP Version" the setting may cover the whole account. If so, ask your host before changing it.

## 4. Turn on SSL (HTTPS)

Do this before you open the site. In production mode the application sends every visitor to HTTPS, so without a certificate the browser shows a warning.

1. Open **SSL/TLS Status**.
2. Tick `staging.example.com` and click **Run AutoSSL**.
3. Wait a few minutes and refresh. A green padlock means it is ready.

If it fails, DNS has usually not spread yet. Wait an hour and run it again.

## 5. Check

Open `https://staging.example.com`. An error page or an empty folder listing is correct at this point, because there are no files yet. If you see **WordPress**, the document root is wrong: open **Domains → Manage** next to the subdomain and correct it.

Next: [03-PROJECT-UPLOAD.md](03-PROJECT-UPLOAD.md)
