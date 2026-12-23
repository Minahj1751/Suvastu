# 03 — Upload the project

<!-- diagram:folders -->

## 1. What to upload

```text
suvastu-app/
├── app/              Application code. Private.
│   └── storage/      uploads/ (your photos, brochures, videos), cache/, logs/, ratelimit/
├── database/         Empty-database SQL files. Private.
├── public/           The ONLY folder visitors can reach
├── tools/            Command-line helpers. Private.
├── vendor/           PHPMailer. Required.
├── .htaccess         Blocks access to everything outside public/. Required.
└── .env.example      Template for the settings file
```

**Leave out:**

| Leave out | Why |
|---|---|
| `.git/` | Development history, about 34 MB. Never belongs on a web server. |
| `.env` | Holds the settings of your own computer. You create a new one on the server in guide 05. |
| `deployment/`, `docs/`, `README.md` | Documentation. Harmless, but not needed. |

## 2. Make the ZIP on your computer

1. Copy the project folder and name the copy `suvastu-app`.
2. In Windows Explorer, turn on **View → Show → Hidden items**, so you can see files that start with a dot.
3. In the copy, delete `.git`, `.env`, `deployment` and `docs`.
4. Check that these are still there: `app`, `database`, `public`, `tools`, `vendor`, `.htaccess`, `.env.example`.
5. Right-click the `suvastu-app` folder → **Compress to ZIP file**.

The ZIP is about 230 MB, mostly your photos, brochures and videos.

## 3. Upload it

<!-- diagram:filemanager -->

1. Open **File Manager** in cPanel.
2. Click **Settings** (top right), tick **Show Hidden Files (dotfiles)** and save.
3. In the left panel, click the top folder, `/home/CPANELUSER`. Do **not** go into `public_html`.
4. If cPanel already created an empty `suvastu-app` folder in guide 02, leave it. The extraction fills it.
5. Click **Upload** and choose the ZIP. Wait until the bar is green and says 100%.

**If the upload stops halfway:** many hosts limit the size of browser uploads. Use FTP instead. Create an account under **FTP Accounts** (set its directory to your home folder), then upload the ZIP with the free program FileZilla.

## 4. Extract it

1. Back in File Manager, click **Reload**.
2. Right-click `suvastu-app.zip` → **Extract**.
3. Extract to `/home/CPANELUSER` and confirm.
4. Open `suvastu-app`. You must see `app`, `public` and `vendor` directly inside it.
5. Delete the ZIP file.

> **Most common mistake:** ending up with `suvastu-app/suvastu-app/public`. If that happened, open the inner folder, select everything, choose **Move**, and move it to `/suvastu-app`.

## 5. Check

| Path | Must exist |
|---|---|
| `/home/CPANELUSER/suvastu-app/public/index.html` | yes |
| `/home/CPANELUSER/suvastu-app/public/.htaccess` | yes |
| `/home/CPANELUSER/suvastu-app/.htaccess` | yes |
| `/home/CPANELUSER/suvastu-app/vendor/autoload.php` | yes |
| `/home/CPANELUSER/suvastu-app/app/storage/uploads/projects/` | yes, with your photos |

Next: [04-MYSQL-DATABASE-SETUP.md](04-MYSQL-DATABASE-SETUP.md)
