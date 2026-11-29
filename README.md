# Movewell website

PHP + MySQL site for Movewell with Nicole (LAMP stack). This first version has:

- **Homepage** (`index.php`) with the newsletter signup, upcoming and past workshops, and courses pulled from the database.
- **Newsletter signups** (`subscribe.php`) saved to MySQL, with duplicate handling, spam protection and rate limiting.
- **Admin area** (`/admin`): log in, browse/search subscribers, unsubscribe or delete, download a CSV, and add/edit workshops.
- **Database schema** (`sql/schema.sql`) that already includes members, courses, per-member course access and payment orders, ready for the next phase.

## Folder layout

```
index.php           homepage
subscribe.php       newsletter form handler
assets/css, js      styles and the form script
admin/              admin pages (login required)
includes/           config + shared code (blocked from the web by .htaccess)
sql/schema.sql      database tables
install/            one-off command-line scripts (blocked from the web)
```

## Setting it up on a server (or MAMP)

1. **Upload** every file to the site folder (for example `public_html/`).
2. **Create a MySQL database and user** in your hosting control panel (cPanel, Plesk, etc.) or in MAMP's phpMyAdmin.
3. **Import** `sql/schema.sql` into that database (phpMyAdmin → Import).
4. **Configure**: copy `includes/config.sample.php` to `includes/config.php` and fill in the database name, user and password. MAMP's MySQL port is usually `8889`.
5. **Create your admin login** from a terminal in the site folder:
   ```
   php install/create_admin.php you@example.com "Michael"
   ```
   On hosts that block hiding typed passwords (e.g. Hostinger), use the shell's hidden prompt instead:
   ```
   read -rs -p "New admin password: " P && echo && MOVEWELL_ADMIN_PASSWORD="$P" php install/create_admin.php you@example.com "Name"
   ```
6. Visit `/admin/login.php` and sign in.

Requires PHP 8.0+ with `pdo_mysql`, and Apache with `.htaccess` support (`AllowOverride All`).

## Still to do

- Real photos, Nicole's bio, and workshop dates (add workshops in the admin area).
- Sending the newsletter: export the CSV into an email tool, or connect one directly.
- Member accounts, course pages, and card payments (Stripe recommended) using the tables already in the schema.
