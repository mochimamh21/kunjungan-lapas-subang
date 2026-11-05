<?php
// config.php
// LAPAS Subang Registration System Configuration

session_start();

// Database credentials (Hostinger)
define('DB_HOST', 'localhost');
define('DB_USER', 'user_kunjp');
define('DB_PASS', ''); // TODO: Enter password from Hostinger
define('DB_NAME', 'kunji_lpsubang');

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('❌ Koneksi database gagal: ' . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset('utf8mb4');

// Define constants
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'application/pdf']);

// Environment
define('SITE_NAME', 'LAPAS Kelas IIA Subang - Sistem Pendaftaran Kunjungan');

// Success message
// echo "✅ Koneksi database berhasil!";
?>
