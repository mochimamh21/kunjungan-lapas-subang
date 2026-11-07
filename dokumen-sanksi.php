<?php
// Dokumen pendukung sanksi WBP (mis. SK) yang sengaja dapat dibuka pengunjung dari popup pemberitahuan.
require_once __DIR__ . '/config.php';
pastikan_tabel_sanksi($conn);

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT dokumen_file FROM sanksi_wbp WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$nama = $stmt->get_result()->fetch_row()[0] ?? '';

if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $nama, $m) || !is_file(UPLOAD_DIR . $nama)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

header('Content-Type: ' . ['png' => 'image/png', 'jpg' => 'image/jpeg', 'pdf' => 'application/pdf'][$m[1]]);
header('Content-Length: ' . filesize(UPLOAD_DIR . $nama));
header('Content-Disposition: inline; filename="dokumen-sanksi-' . $id . '.' . $m[1] . '"');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, max-age=300');
readfile(UPLOAD_DIR . $nama);
