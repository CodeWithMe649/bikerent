# BikeRent – Bicycle Rental Management System (PHP + MySQL)

PHP 7.4+/8.x · MySQL/MariaDB (InnoDB) · HTML/CSS/JavaScript · no framework, no Composer.

## Run locally (XAMPP / Laragon / `php -S`)
1. Create an empty MySQL database named `bikerent`.
2. Edit `config.php` (DB user/password, and a private `SETUP_KEY`).
3. Put the folder in `htdocs` (or run `php -S localhost:8000` inside it).
4. Open `/setup.php`, enter your key, tick the box, click **Install database**. Then **delete `setup.php`**.
5. Sign in:
   - Admin: `christian@example.com` / `Admin@2026`
   - Rider: `kay@example.com` / `Rider@2026` (all seeded riders use `Rider@2026`)

## Bike pictures
All 105 bikes come with their own picture (`assets/img/bikes/bike_001.svg … bike_105.svg`), shown in the rider catalog,
admin dashboard, Bicycles page (picture grid) and ride pages. To use real photos: **Admin → Bicycles → Edit → upload a JPG/PNG/WebP (max 2 MB)**.
Make sure `uploads/bikes/` is writable by PHP (chmod 755/775). Regenerate the illustrations with `python3 tools/make_bikes.py`.

## Upgrading from the first version
The database structure changed (ERD: names split, bike brand/color/late fee, payment type/reference, issue type/severity…).
Open `/setup.php` again to rebuild and reseed everything (**this erases the old data**), then delete `setup.php`.

## Deploy (HTTPS required by the course)
**Hostinger / Bluehost / InfinityFree (PHP + MySQL hosting):**
1. In the hosting panel create a MySQL database + user. Note host, name, user, password.
2. Upload the project files to `public_html` (File Manager, FTP, or Git deploy from your GitHub repo).
3. Put the DB details and a private `SETUP_KEY` in `config.php`, open `https://yourdomain/setup.php`, install, delete `setup.php`.
4. Enable the free SSL certificate in the panel. `.htaccess` redirects all HTTP to HTTPS.

**Render (Docker):** the included `Dockerfile` runs the app on Apache. Use an external MySQL (e.g. Aiven, Railway) and set
`DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, SETUP_KEY` as environment variables. Render provides HTTPS automatically.

## GitHub
```bash
git init && git add . && git commit -m "BikeRent: PHP + MySQL"
git branch -M main && git remote add origin https://github.com/<you>/bikerent.git && git push -u origin main
```
Commit often with clear messages so every member shows up in the history. Don't commit real passwords:
keep production DB values in environment variables or a server-only `config.php`.

## Folder map
| Path | Purpose |
|---|---|
| `config.php` | DB + app settings |
| `includes/` | `db.php` (PDO), `helpers.php` (CSRF, IDs, transactions), `auth.php` (sessions, RBAC), `service.php` (rent/settle with locks), `ui.php` (layout) |
| `database/schema.sql` | 5 tables, keys, foreign keys · `database/bike_catalog.php` = the 105 seeded bikes |
| `login.php` `register.php` `logout.php` `receipt.php` | shared pages |
| `rider/` | catalog, active ride, ride log, rent, report issue |
| `admin/` | dashboard, settle, dispatch, bicycles (CRUD), users (CRUD), transactions (JOINs), issues |
| `setup.php` | one-time installer + seeder (delete afterwards) |
| `assets/img/bikes/` | the 105 bike pictures (+ 3 category placeholders) |
| `uploads/bikes/` | photos uploaded by admins |
| `tools/` | `make_bikes.py` (pictures + catalog), `make_erd.py` (ERD) |
| `docs/` | `PROJECT_DOCUMENTATION.md`, `ERD.png`, `ERD.svg`, `bike_pictures_all_105.jpg` |
