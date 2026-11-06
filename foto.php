<?php
require_once __DIR__ . '/config.php';

$kode = strtoupper(trim($_GET['kode'] ?? ''));
if ($kode === '' || !boleh_lihat_bukti_checkin($kode)) {
    http_response_code(403);
    exit;
}

$stmt = $conn->prepare('SELECT dokumen_file FROM pendaftaran WHERE kode_booking = ?');
$stmt->bind_param('s', $kode);
$stmt->execute();
$nama = $stmt->get_result()->fetch_row()[0] ?? '';
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $nama, $m) || !is_file(UPLOAD_DIR . $nama)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . ($m[1] === 'png' ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize(UPLOAD_DIR . $nama));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile(UPLOAD_DIR . $nama);
