<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();

$nama = $_GET['f'] ?? '';
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $nama, $m) || !is_file(UPLOAD_DIR . $nama)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$tipe = array_search($m[1], TIPE_FILE_DIIZINKAN, true);
header('Content-Type: ' . $tipe);
header('Content-Length: ' . filesize(UPLOAD_DIR . $nama));
header('Content-Disposition: inline; filename="identitas-' . $nama . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile(UPLOAD_DIR . $nama);
