<?php
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
error_reporting(E_ALL);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

require_once __DIR__ . '/functions.php';

if (!is_file(__DIR__ . '/config.db.php')) {
    http_response_code(503);
    exit('Konfigurasi database belum dibuat. Salin config.db.example.php menjadi config.db.php.');
}
require_once __DIR__ . '/config.db.php';

define('UPLOAD_DIR', __DIR__ . '/uploads/');
// Ganti logo: timpa assets/img/logo.png. ?v= memaksa browser memuat versi terbaru.
$logo_lokal = __DIR__ . '/assets/img/logo.png';
define('LOGO_URL', is_file($logo_lokal) ? '/assets/img/logo.png?v=' . filemtime($logo_lokal) : 'https://lh3.googleusercontent.com/aida-public/AB6AXuBcv_FHk5cDZxPmdFtujuZp8wt8PaWyxtY5BPTeSD9bP9j3INEO5_63y9QqYHv_9XEtyG79Uss5SPpO4eAV7Br__4DwF9_O7zsfB6cCkc_l5c5YytMAMozGMLuf_A1lgwXG6qf1nS0_tcyOS10UDztMKvEJuWjGmGgx1YakMYDM8X-1f9qShwfhWa8yaN_jphlXJicK1nq-3lUbpOrHeGAhqFvpMvLBTAQKqRGDERM');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    log_error('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(503);
    exit('Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.');
}
