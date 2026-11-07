<?php
// Pemeriksaan dini di formulir: apakah nomor identitas yang diketik sedang diblokir.
// Pemeriksaan yang menentukan tetap dilakukan api/submit.php saat formulir dikirim.
require_once __DIR__ . '/../config.php';
pastikan_tabel_blokir($conn);

$nomor = normalisasi_nomor_identitas($_GET['nomor'] ?? '');
if (strlen($nomor) < 4 || strlen($nomor) > 30 || !preg_match('/^[A-Z0-9\-]+$/', $nomor)) {
    json_response(true, 'OK', ['blokir' => false]);
}
if (lookup_blokir_dibatasi($conn)) {
    json_response(false, 'Terlalu banyak pemeriksaan. Coba lagi beberapa menit lagi.');
}
catat_lookup_blokir($conn);

$ada = blokir_pengunjung($conn, [$nomor], date('Y-m-d'), '9999-12-31');
if (!$ada) {
    json_response(true, 'OK', ['blokir' => false]);
}
json_response(true, 'OK', ['blokir' => true, 'pesan' => pesan_blokir($ada[0]), 'saran' => saran_blokir($ada[0])]);
