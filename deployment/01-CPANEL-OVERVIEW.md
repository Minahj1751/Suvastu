# 01 — cPanel overview and hosting check

cPanel is the control panel of your hosting account. This guide uses six of its tools.

<!-- diagram:tools -->

## 1. Log in to cPanel

1. Open the cPanel address your hosting company sent you. It is usually `https://example.com/cpanel` or `https://example.com:2083`.
2. Enter your cPanel username and password. These are not your WordPress login.
3. Find your username on the right side of the home page, under **General Information**. Write it down: this guide calls it `CPANELUSER`.

## 2. The tools you will use

| Tool | Section in cPanel | Used for |
|---|---|---|
| Domains | Domains | Creating the testing subdomain |
| SSL/TLS Status | Security | HTTPS certificates |
| File Manager | Files | Uploading, extracting and editing files |
| Manage My Databases (older versions: MySQL Databases) | Databases | Creating the database and its user |
| phpMyAdmin | Databases | Importing and exporting data |
| MultiPHP Manager / Select PHP Version | Software | Choosing the PHP version |

Tip: the search box at the top of cPanel finds any tool by name.

## 3. What this project needs

It is a plain PHP application with a MySQL database. There is **no build step**, and it does not need Node.js, npm, a VPS or SSH. Composer is not needed on the server either, because the only library it uses (PHPMailer) is already in the `vendor/` folder.

| Requirement | Needed | Why |
|---|---|---|
| PHP | **8.0 or newer** (8.2 or 8.3 recommended) | Set in `composer.json`; older versions stop with an error |
| Database | MySQL 5.7+ or MariaDB 10.3+ | The tables use the JSON column type |
| PHP extensions | `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` | Database, Bangla text, upload checks, email encryption |
| Recommended extensions | `gd` with WebP, `exif` | Creating small versions of large photos |
| Web server | Apache or LiteSpeed with `.htaccess` and `mod_rewrite` | Page addresses and security rules |
| Disk space | About 1 GB free | The project is about 260 MB, plus room for the ZIP and backups |
| Outgoing SMTP | Port 465 or 587 | Enquiry emails and password-reset codes |

Shared cPanel hosting normally meets all of this. Confirm it before you upload anything.

## 4. Check your hosting

**Check in cPanel:**

1. Open **MultiPHP Manager** (or **Select PHP Version**). PHP 8.0 or newer must be in the list. If it is not, ask your host to enable it.
2. Open **Select PHP Version → Extensions** if your host offers it. Tick `pdo_mysql`, `mbstring`, `fileinfo`, `gd` and `exif`. If two of them conflict (`pdo_mysql` and `nd_pdo_mysql`, for example), keep the one already ticked: either works.
3. Open **phpMyAdmin**. The server version is on the right side of the first page.
4. Look at **Disk Usage** in the right-hand column. You need about 1 GB free.
5. Send your host this message if anything is unclear:

```text
Hello, I will host a PHP 8.2 application with a MySQL database on my account.
Please confirm:
1. PHP 8.2 with pdo_mysql, mbstring, fileinfo and gd is available.
2. mod_rewrite and .htaccess files are enabled.
3. A subdomain can use a document root outside public_html, for example /home/CPANELUSER/suvastu-app/public.
4. Outgoing SMTP on port 465 or 587 is open.
5. What are the maximum values for upload_max_filesize, post_max_size and memory_limit?
```

## 5. Is Cloudflare in front of the domain?

The live website showed signs of running through **Cloudflare** when this guide was written (December 2026). If it does, DNS records are managed at Cloudflare and not in cPanel. That affects the subdomain (guide 02) and the final switch (guide 08).

**Check:** ask whoever manages the domain, or look up the domain's nameservers. Names ending in `ns.cloudflare.com` mean Cloudflare.

Next: [02-SUBDOMAIN-CREATION.md](02-SUBDOMAIN-CREATION.md)
