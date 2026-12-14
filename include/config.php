<?php
/**
 * Konfigurasi aplikasi dan koneksi database.
 * File config.local.php (dihasilkan oleh deploy.sh atau manual) akan dimuat otomatis jika ada.
 */

date_default_timezone_set('Asia/Jakarta');

if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'tagihan_internet');
}
