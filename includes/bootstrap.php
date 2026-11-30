<?php
require_once __DIR__ . '/../config.php';
ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/service.php';
require_once __DIR__ . '/ui.php';
