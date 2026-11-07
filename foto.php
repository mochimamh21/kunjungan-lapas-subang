<?php
require_once __DIR__ . '/config.php';

$kode = strtoupper(trim($_GET['kode'] ?? ''));
if ($kode === '' || !boleh_lihat_bukti_checkin($kode)) {
    http_response_code(403);
    exit;
}

pastikan_kolom_pendaftaran($conn);
$stmt = $conn->prepare('SELECT foto_file, dokumen_file FROM pendaftaran WHERE kode_booking = ?');
$stmt->bind_param('s', $kode);
$stmt->execute();
$baris = $stmt->get_result()->fetch_row() ?: ['', ''];
$nama = $baris[0] !== '' ? $baris[0] : $baris[1]; // pendaftaran lama belum punya pas foto
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $nama, $m) || !is_file(UPLOAD_DIR . $nama)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . ($m[1] === 'png' ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize(UPLOAD_DIR . $nama));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile(UPLOAD_DIR . $nama);
