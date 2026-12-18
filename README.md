# BikeRent – Bicycle Rental Management System (PHP + MySQL)

A full-stack bicycle rental and reservation management system built with **PHP 8.2 (Apache)**, **MySQL 8.0 (InnoDB)**, **HTML**, **CSS**, and **JavaScript** — no framework, no Composer.

- **Live Website:** https://bikerent-4tyt.onrender.com/login.php

## Project Structure

- `backend/` — Server-side PHP configuration and core logic
  - `includes/` — `.htaccess`, `auth.php`, `bootstrap.php`, `db.php`, `helpers.php`, `service.php`, `ui.php`
  - `tools/` — Utility scripts
  - `config.example.php` — Environment-based configuration template
  - `config.php` — Database & app configuration (excluded from Git)
  - `setup.php` — One-time database installer and seeder
- `database/` — `.htaccess`, `schema.sql`, `bike_catalog.php` (105 seeded bikes)
- `frontend/` — Public web root (`/var/www/frontend` in Docker)
  - `admin/` — `index.php`, `bicycles.php`, `dispatch.php`, `issues.php`, `settle.php`, `transactions.php`, `users.php`
  - `rider/` — `index.php`, `log.php`, `rent.php`, `report.php`, `ride.php`
  - `assets/` — Static CSS, JavaScript, and bike images
  - `uploads/` — `bikes/` and `.htaccess` (plus `ids/` created in Docker)
  - Shared pages — `index.php`, `login.php`, `logout.php`, `receipt.php`, `register.php`
- `Dockerfile` — Builds `php:8.2-apache`, installs `pdo`, `pdo_mysql`, and `gd` (JPEG/WebP/PNG), enables `rewrite` and `headers`, copies `docker-php.ini`, sets document root to `/var/www/frontend`, and sets permissions on `uploads/bikes` and `uploads/ids`
- `docker-php.ini` — Custom PHP configuration copied to `/usr/local/etc/php/conf.d/bikerent.ini`
- `.htaccess` — Apache routing and HTTPS redirect rules
- `.gitignore` — Excludes sensitive/local files from version control

## Database Overview (MySQL 8.0)

Hosted on **Filess.io** (`MySQL 8.0.46-37`, database: `bikerent_personalus`, port `61032`) with **5 tables**:

- `bicycles` (105 rows)
- `issue_reports` (112 rows)
- `payments` (226 rows)
- `rentals` (239 rows)
- `users` (104 rows)

## Key Features

- **Rider Portal:** Sign in or register, browse 105+ ready bikes, rent bicycles online, track live ride timers, view ride logs and receipts, and report issues.
- **Admin Portal:** Manage the dashboard, dispatch and settle rentals, perform CRUD on bicycles and users, review transactions, and handle issue reports.
- **Permanent Photo Storage:** Uploaded bike photos are stored in MySQL using `MEDIUMTEXT` so they persist across deployments.
- **Security & Reliability:** PDO prepared statements, CSRF protection, session-based RBAC, and transactional locks for rent/settle operations.

## Deployment (Render + Docker)

1. Connect this GitHub repository to **Render** using the included `Dockerfile`.
2. Apache serves the app directly from `/var/www/frontend` with `docker-php.ini` loaded into PHP.
3. Configure your external **MySQL** (Filess.io) connection environment variables in Render (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SETUP_KEY`).
4. Render provides HTTPS automatically.

## Run Locally (XAMPP / Laragon / php -S)

1. Create an empty MySQL database named `bikerent`.
2. Copy `backend/config.example.php` to `backend/config.php` and set your local DB credentials and `SETUP_KEY`.
3. Point your web server document root to `frontend/` (or run `php -S localhost:8000 -t frontend`).
4. Open `setup.php` to install and seed the database, then remove or restrict `setup.php`.
3. Copy `backend/config.example.php` to `backend/config.php` and set your local DB credentials and `SETUP_KEY`.
4. Point your web server document root to `frontend/` (or run `php -S localhost:8000 -t frontend`).
5. Open `setup.php` to install and seed the database, then remove or restrict `setup.php`.
