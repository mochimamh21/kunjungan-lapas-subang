<?php
require_once __DIR__ . '/config.php';
pastikan_kolom_pendaftaran($conn);

// Tanpa parameter berkas: pas foto untuk bukti. berkas=ktp / pengikut: dokumen identitas, khusus mode petugas.
$kode = strtoupper(trim($_GET['kode'] ?? ''));
$berkas = $_GET['berkas'] ?? '';
if ($kode === '' || !boleh_lihat_bukti_checkin($kode) || ($berkas !== '' && !loket_aktif(false))) {
    http_response_code(403);
    exit;
}

$izin_pdf = $berkas !== '';
if ($berkas === 'ktp') {
    $stmt = $conn->prepare('SELECT dokumen_file FROM pendaftaran WHERE kode_booking = ?');
    $stmt->bind_param('s', $kode);
} elseif ($berkas === 'pengikut') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare('SELECT k.dokumen_file FROM pengikut k JOIN pendaftaran p ON p.id = k.pendaftaran_id WHERE p.kode_booking = ? AND k.id = ?');
    $stmt->bind_param('si', $kode, $id);
} else {
    $stmt = $conn->prepare("SELECT IF(foto_file <> '', foto_file, dokumen_file) FROM pendaftaran WHERE kode_booking = ?"); // pendaftaran lama belum punya pas foto
    $stmt->bind_param('s', $kode);
}
$stmt->execute();
$nama = $stmt->get_result()->fetch_row()[0] ?? '';

if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $nama, $m) || ($m[1] === 'pdf' && !$izin_pdf) || !is_file(UPLOAD_DIR . $nama)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . ['png' => 'image/png', 'jpg' => 'image/jpeg', 'pdf' => 'application/pdf'][$m[1]]);
header('Content-Length: ' . filesize(UPLOAD_DIR . $nama));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile(UPLOAD_DIR . $nama);
