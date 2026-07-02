<?php
// =============================================
// FILE: config.php
// Konfigurasi utama website
// =============================================

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ojs_db');

// Konfigurasi Website
define('SITE_URL', 'http://localhost/OJS-PROJEK/public_html/');
define('SITE_NAME', 'Jurnal Ilmiah Indonesia');
define('ADMIN_EMAIL', 'admin@jurnal.com');
define('TIMEZONE', 'Asia/Jakarta');

// Konfigurasi Upload
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'zip']);

// Konfigurasi Session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set 1 jika pakai HTTPS

// Konfigurasi Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set Timezone
date_default_timezone_set(TIMEZONE);

// Mulai Session
session_start();

// Load Helper Functions
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
?>