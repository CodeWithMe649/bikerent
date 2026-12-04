<?php
// ---- Edit for your host (or set these as environment variables) ----
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'bikerent');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('BASE', rtrim(getenv('APP_BASE') ?: '', '/'));      // '' at domain root, '/bikerent' in a subfolder
define('SETUP_KEY', getenv('SETUP_KEY') ?: 'bikerent2026');  // protects setup.php
define('LATE_FEE_RATE', 0.5);   // late fee = 50% of the hourly rate for every started hour late
define('DEBUG', false);         // true only on your own computer
date_default_timezone_set('Asia/Manila');
define('ID_TYPES', ['PhilSys National ID', 'Driver\'s License', 'School ID', 'Passport', 'UMID', 'Other government ID']);
