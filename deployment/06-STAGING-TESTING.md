# 06 — Test the new website

Test on `staging.example.com` until every line below is right. Then go on to the main domain.

<!-- diagram:testing -->

## 1. Public website

Go through this on a computer **and** on a phone.

| Test | Expected result |
|---|---|
| Open Home, Projects, Studio, Landmark, About, Contact, Land Owner | Every page opens, with images |
| Projects: click Residential, Commercial, Upcoming, Next | The cards change and the address in the browser changes |
| Projects: search for a location | Only that location is listed |
| Move the mouse over a project card (computer) | The round cursor opens into **VIEW**, and a click opens the project |
| Open a project | Photos change by themselves, the gallery opens full screen, the brochure turns pages |
| Switch between light and dark at the top | The choice is remembered on the next page |
| Open an address that does not exist, such as `/abc` | "Page not found" page with links back |
| Phone: open the menu | Full-screen menu, no sideways scrolling |

## 2. Forms

| Test | Expected result |
|---|---|
| Contact: submit it empty | Messages next to the fields |
| Contact: submit real details from a project page ("Enquire about …") | Thank-you message. The lead is in Admin → **Leads CRM** with the project name. |
| Land Owner form | Thank-you message. The entry is in Admin → **Landowner Queries**. |
| Your inbox (`MAIL_RECIPIENT`) | One email per submission |

The forms accept five submissions per hour from one connection. After that you see "Too many submissions". That is the spam protection working. To continue testing, delete the files in `app/storage/ratelimit/`.

## 3. Admin panel

| Test | Expected result |
|---|---|
| Log in with a wrong password | Refused |
| Projects: add a test project with cover image and brochure | Saved, and visible on the website once published |
| Edit it, then save again | Changes appear on the website |
| Images: upload several photos at once, then remove one | Gallery updates |
| Tick two projects → Unpublish, then Publish | They disappear and come back |
| Delete the test project | Gone, including its files |
| Leads: change status, assign, add a note, schedule a follow-up, mark it done, export CSV | Every change is still there after a reload |
| Landowner Queries: open one, change the status | Saved |
| Hero Media: upload an image, choose slideshow, save. Then go back to video. | Homepage changes |
| Settings: change the phone number | Contact page and footer show it |
| My Account: change your password | You are logged out and can log in with the new one |
| Forgot password | The code arrives by email and works |

## 4. Roles

| Test | Expected result |
|---|---|
| Normal admin opens `/super-admin/` | Sent back to the admin area |
| Super Admin: create an admin, suspend it | The suspended account cannot log in |

## 5. SEO

| Test | Expected result |
|---|---|
| Right-click → View page source on the homepage | Contains `noindex, nofollow` (staging only) |
| `/sitemap.xml` | Lists your pages and every published project |
| `/robots.txt` | Ends with the sitemap address |
| `/about-us/` (an old WordPress address) | Jumps to the new About page |
| `/suvastu-mir-house-bashundhara/` | Jumps to the Mir House project |

Try each old address from the table in guide 07 as well.

## 6. Security

These must **never** show file contents. 403 or "Page not found" is correct:

```text
https://staging.example.com/.env
https://staging.example.com/app/bootstrap.php
https://staging.example.com/database/schema.sql
```

## 7. Sign off

Write down the date, who tested, and anything still open. Go live only when nothing important is left.

Next: [07-SEO-CONFIGURATION.md](07-SEO-CONFIGURATION.md)
