<?php
require_once __DIR__ . '/../config.php';

$nama = trim($_GET['q'] ?? '');
$bin = trim($_GET['bin'] ?? '');

if (mb_strlen($nama) < 3) {
    json_response(false, 'Ketik minimal 3 huruf nama WBP.');
}

$pola_nama = '%' . addcslashes($nama, '%_\\') . '%';
$pola_bin = '%' . addcslashes($bin, '%_\\') . '%';

$stmt = $conn->prepare('SELECT id, nama_wbp, bin_binti, kategori, blok, status, alasan_status FROM wbp
    WHERE nama_wbp LIKE ? AND bin_binti LIKE ? ORDER BY nama_wbp, bin_binti LIMIT 8');
$stmt->bind_param('ss', $pola_nama, $pola_bin);
$stmt->execute();

$data = [];
foreach ($stmt->get_result() as $row) {
    $row['id'] = (int)$row['id'];
    $data[] = $row;
}

json_response(true, $data ? 'WBP ditemukan' : 'WBP tidak ditemukan. Pastikan nama lengkap dan bin/binti sudah benar.', $data);
