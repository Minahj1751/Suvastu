# 07 — SEO without WordPress

In WordPress a plugin handled titles, sitemap and redirects. Here the application does it. cPanel only looks after HTTPS and the domain.

## 1. Who manages what

| SEO setting | Where |
|---|---|
| Page titles and descriptions | Super Admin → **SEO & Analytics** |
| Project titles and descriptions | Admin → **Projects** → Edit → "Search engines" |
| Google Analytics, Tag Manager, Meta Pixel, Search Console code | Super Admin → **SEO & Analytics** |
| Extra 301 redirects | Super Admin → **SEO & Analytics** → Redirects |
| Redirects from the old WordPress addresses | Built in: `app/config/redirects.php` |
| Canonical links, sitemap, robots.txt, social previews, Schema.org | Automatic |
| Hiding a test copy from Google | `SEO_NOINDEX` in `.env` |
| HTTPS certificate | cPanel → **SSL/TLS Status** |
| `www` or no `www` | cPanel → **Redirects**, or Cloudflare |

## 2. Titles and descriptions

Each page has a built-in title. To change it, open Super Admin → **SEO & Analytics**, type a new one and save. An empty field keeps the built-in text, shown in grey.

**Before you go live, copy your current WordPress titles and descriptions into these fields.** Google already knows them, and keeping them protects your ranking. When this guide was written, the WordPress homepage title was:

```text
Suvastu Real Estate Ltd | Top Real Estate Developer In Dhaka
```

The new homepage title is only "Suvastu Real Estate". It was left as it is because changing titles is your decision.

Aim for up to 60 characters in a title and up to 160 in a description. The counters turn amber above that.

## 3. Canonical links

A canonical link tells Google which address is the main one. The application creates it from `APP_URL` in `.env`, so `APP_URL` must be exactly right: `https`, with or without `www` as you prefer, and no slash at the end.

| Page | Canonical address |
|---|---|
| Home | `https://example.com/` |
| Pages | `https://example.com/about.html` and so on |
| Projects | `https://example.com/project/mir-house` |
| Category lists | `https://example.com/projects.html?category=residential` |

Older addresses of the same page (`/about.php`, `/project.html?slug=…`) redirect to these.

## 4. Sitemap and robots.txt

Both are created automatically and update as soon as you publish a project:

- `https://example.com/sitemap.xml`
- `https://example.com/robots.txt`

Do not upload your own files with these names.

## 5. Schema.org

Added automatically: Organization / RealEstateAgent (with your phone, address and social links from Site Settings), WebSite, breadcrumbs, a project list, and one entry for each project. Fill in the address, phone and social links under **Site Settings** so that Google gets complete data.

Test a page at `https://validator.schema.org`.

## 6. Old WordPress addresses

These come from the public sitemaps of the WordPress site, read on 23 December 2026. Every address in the first two tables redirects with a permanent 301 as soon as the new site is on the main domain.

### Pages and projects

| Old address | New address |
|---|---|
| `/about-us/` | `/about.html` |
| `/contact-us/` | `/contact.html` |
| `/landowners/` | `/land-owner.html` |
| `/home-2/` | `/` |
| `/apartments-flats-commercial-space-for-sale-in-dhaka/` | `/projects.html` |
| `/flats-in-bashundhara-apartments-for-sale/` | `/projects.html?location=Bashundhara` |
| `/suvastu-akber-center-dhanmondi/` | the Akber Center project |
| `/suvastu-aminul-palace-jolshiri-abashan/` | the Aminul Palace project |
| `/suvastu-bashanto-bilash-new-eskaton/` | the Bashanto Bilash project |
| `/suvastu-khadiza-vila-mohakhali-dohs/` | the Khadiza Villa project |
| `/suvastu-mir-house-bashundhara/` | the Mir House project |
| `/suvastu-mona-panoroma-bashundhara/` | the Mona Panorama project |
| `/suvastu-skyline-avenue-gulshan/` | the Skyline Avenue project |
| `/suvastu-tripty-nirh-lalmatia/` | the Tripty Nir project |
| `/suvastu-velora-vista-jolshiri-abashan/` | the Velora Vista project, **once you add it** |
| `/suvastu-zafor-garden-bashundhara/` | the Zafar Garden project |

A project redirect finds the published project whose address starts with the same words, for example `mir-house` or `mir-house-bashundhara`. If the project is missing or still a draft, visitors go to the projects page with a temporary redirect.

### Categories

| Old address | New address |
|---|---|
| `/residential-project/` | `/projects.html?category=residential` |
| `/commercial-project/` | `/projects.html?category=commercial` |
| `/residential-cum-commercial-project/` | `/projects.html?category=residential_commercial` |
| their `ongoing-…`, `upcoming-…` and `completed-…` subpages (9) | the same list, filtered by status |

### Pages with no replacement yet — your decision

| Old address | Why it matters |
|---|---|
| `/privacy-policy/` | The new site has no privacy page. Google Ads and Meta expect one. |
| `/data-deletion/` | Meta requires this address for apps and login tools connected to Facebook. |
| `/draft-page/`, `/404-not-found/` | WordPress leftovers. They can disappear. |

The first two give "Page not found" on the new site. Have the text approved and the pages added **before** you go live. The "Flats in Bashundhara" landing page also had its own text about the area, which the new site does not have: it redirects to the Bashundhara project list.

### Before migrating, check for new addresses

Open `https://example.com/sitemap_index.xml` on the WordPress site and compare it with the tables. Add anything new under Super Admin → **SEO & Analytics** → Redirects, one per line:

```text
/old-address => /projects.html
```

## 7. Google Search Console

1. Open `https://search.google.com/search-console`.
2. If the domain is already there as a **Domain property**, you do not need to do anything. It keeps working after the change.
3. If it was verified by an HTML tag from WordPress, verification is lost when WordPress goes. Choose **Settings → Ownership verification → HTML tag**, copy only the text inside `content="…"`, and paste it in Super Admin → SEO & Analytics → "Search Console verification code".
4. After going live: **Sitemaps** → enter `sitemap.xml` → Submit.
5. Use **URL inspection → Request indexing** for the homepage and your most important projects.
6. Watch **Pages** for four weeks and add a redirect for every 404 that appears.

Do **not** use the "Change of address" tool. Your domain stays the same.

## 8. Google Analytics and Tag Manager

1. Find the measurement ID (`G-…`) in Google Analytics → **Admin → Data streams**. Use the same property as WordPress, so that your history continues.
2. Paste it in Super Admin → SEO & Analytics, and save.
3. If you use Tag Manager and load Analytics inside it, enter only the container ID (`GTM-…`). With both filled in, every visit counts twice.
4. Test with Google Analytics → **Realtime**.

Analytics are off while `SEO_NOINDEX=true`, so test visits on staging are not counted.

The application only allows scripts from Google Analytics, Tag Manager and Meta. If you add another service through Tag Manager and it is blocked, a developer must add its address to the Content-Security-Policy in `app/bootstrap.php`.

Next: [08-MAIN-DOMAIN-MIGRATION.md](08-MAIN-DOMAIN-MIGRATION.md)
