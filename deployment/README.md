# Deployment guide — start here

This folder explains how to put the Suvastu website on your cPanel hosting: first on a testing subdomain, then on the main domain in place of WordPress. You do every step yourself. Nothing here runs on its own.

**Prefer a visual version?** Open `deployment-guide.html` in your browser. It has the same steps with diagrams, copy buttons and a checklist that remembers your progress. It works offline.

## The four stages

| Stage | What happens | Guides |
|---|---|---|
| A. Staging | The new site runs on `staging.example.com`. WordPress is not touched. | 01 → 05 |
| B. Testing | You check every page, form and admin screen. | 06, 07 |
| C. Backup | You download a full copy of WordPress. | 08, part 1 |
| D. Go live | WordPress moves to a backup folder and the new site takes the main domain. | 08, part 2 |
| If something goes wrong | WordPress comes back in about five minutes. | 09 |

## The files

| File | Purpose |
|---|---|
| [01-CPANEL-OVERVIEW.md](01-CPANEL-OVERVIEW.md) | The cPanel tools you need, and checking that your hosting is compatible |
| [02-SUBDOMAIN-CREATION.md](02-SUBDOMAIN-CREATION.md) | Creating the testing subdomain and its SSL certificate |
| [03-PROJECT-UPLOAD.md](03-PROJECT-UPLOAD.md) | Making the ZIP, uploading and extracting it |
| [04-MYSQL-DATABASE-SETUP.md](04-MYSQL-DATABASE-SETUP.md) | Creating the database and importing your data |
| [05-APPLICATION-CONFIGURATION.md](05-APPLICATION-CONFIGURATION.md) | The `.env` file, permissions, upload limits, email |
| [06-STAGING-TESTING.md](06-STAGING-TESTING.md) | What to test before going live |
| [07-SEO-CONFIGURATION.md](07-SEO-CONFIGURATION.md) | Titles, sitemap, redirects, Search Console, Analytics |
| [08-MAIN-DOMAIN-MIGRATION.md](08-MAIN-DOMAIN-MIGRATION.md) | Backing up WordPress and switching the main domain |
| [09-ROLLBACK-GUIDE.md](09-ROLLBACK-GUIDE.md) | Bringing WordPress back |
| [DEPLOYMENT-CHECKLIST.md](DEPLOYMENT-CHECKLIST.md) | Everything on one page, to tick off |
| `examples/` | Ready-made files to copy: `.env` for staging and live, the main-domain `.htaccess`, the first-admin helper |

## Names used in this guide

Replace these everywhere with your own values.

| Placeholder | Means | Example |
|---|---|---|
| `example.com` | Your main domain | `suvasturealestate.com.bd` |
| `staging.example.com` | Your testing subdomain | `staging.suvasturealestate.com.bd` |
| `CPANELUSER` | Your cPanel username, shown on the right side of the cPanel home page | `suvastur` |

## What was tested, and what you must check

The steps were rehearsed on a test server with Apache 2.4, PHP 8.3 and MariaDB 10.11: the subdomain layout, the main-domain layout, the WordPress swap and the rollback. They were **not** run on your hosting account. Anything that depends on your host is marked **Check in cPanel**.

cPanel screens differ slightly between hosts and versions, so a button may have a slightly different name.
