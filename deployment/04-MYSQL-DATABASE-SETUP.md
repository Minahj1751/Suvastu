# 04 — MySQL database

<!-- diagram:dbflow -->

Your projects, leads, landowner queries, settings and admin accounts are in the database on **your own computer** (`suvastu_real_estate` in XAMPP). The project folder contains the photos but not this data. So you export it from your computer and import it on the server.

## 1. Export the database from your computer

1. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Open `http://localhost/phpmyadmin`.
3. Click `suvastu_real_estate` in the left list.
4. Click **Export**, keep **Quick** and **SQL**, and click **Export**.
5. You now have `suvastu_real_estate.sql`. It contains customer phone numbers and admin accounts, so keep it private.

> Before you export, give every admin account a strong password (**My Account → Change Password**). The same logins will work on the server.

## 2. Create the database on the server

<!-- diagram:dbcreate -->

1. In cPanel, open **Manage My Databases** (older versions: **MySQL Databases**).
2. Under **Create New Database**, type `suvstage` and click **Create Database**.
3. cPanel adds your username in front. The full name is `CPANELUSER_suvstage`. Write it down.

## 3. Create a database user

1. Scroll to **MySQL Users → Add New User**.
2. Username: `suvapp`. The full name becomes `CPANELUSER_suvapp`.
3. Click **Password Generator**, copy the password somewhere safe, and use it.
4. Click **Create User**.

## 4. Connect the user to the database

<!-- diagram:dbuser -->

1. Scroll to **Add User To Database**.
2. Choose the user `CPANELUSER_suvapp` and the database `CPANELUSER_suvstage`. Click **Add**.
3. Tick **ALL PRIVILEGES** and click **Make Changes**.

The website itself only needs SELECT, INSERT, UPDATE and DELETE. The import below also needs CREATE, ALTER, INDEX and REFERENCES, which is why ALL PRIVILEGES is the simple choice. The user can only reach this one database, not WordPress.

## 5. Import your data

<!-- diagram:phpmyadmin -->

1. In cPanel, open **phpMyAdmin**.
2. In the left list, click `CPANELUSER_suvstage`. Make sure you did **not** click the WordPress database.
3. Click **Import** at the top.
4. Click **Choose File** and select `suvastu_real_estate.sql`.
5. Leave the format on **SQL** and click **Import** at the bottom.
6. Wait for the green message.

### Starting without data instead

For an empty website, import `database/install-fresh.sql` from this project. It creates all 22 tables with nothing in them. Then create the first login as described in guide 05, step 7.

Do not import `schema.sql` on its own. It is the older half of the structure, and the project pages need the columns added by `upgrade-2026-12.sql`. `install-fresh.sql` contains both.

## 6. Check the tables

Click the database name in phpMyAdmin. You should see these 22 tables:

```text
admins                 audit_logs             blog_posts
careers                events                 job_applications
landmarks              landowner_queries      lead_followups
lead_notes             leads                  media
news                   password_reset_otps    password_reset_tokens
project_images         projects               reviews
services               session_versions       site_settings
units
```

To confirm that the columns the site needs are present, open the **SQL** tab, paste this and click **Go**:

```sql
SELECT COUNT(*) AS must_be_9
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'projects'
  AND column_name IN ('tagline','unit_sizes','storeys','is_featured','meta_title',
                      'meta_description','map_embed','brochure_path','sort_order');
```

If the answer is less than 9, your local database never received the upgrade. Import `database/upgrade-2026-12.sql` once. If phpMyAdmin stops with "Duplicate column", some columns already exist: ask a developer to run `php tools/migrate.php`, which skips what is already there.

To check the relationships between tables:

```sql
SELECT COUNT(*) AS must_be_18
FROM information_schema.key_column_usage
WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL;
```

## 7. The values you need for the next guide

| Setting | Value |
|---|---|
| `DB_HOST` | `localhost` (**Check in cPanel:** a few hosts use another name, shown at the top of phpMyAdmin) |
| `DB_PORT` | `3306` |
| `DB_NAME` | `CPANELUSER_suvstage` |
| `DB_USER` | `CPANELUSER_suvapp` |
| `DB_PASS` | the generated password |

You test the connection and the create, edit and delete operations in guides 05 and 06.

Next: [05-APPLICATION-CONFIGURATION.md](05-APPLICATION-CONFIGURATION.md)
