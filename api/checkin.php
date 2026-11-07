<?php
require_once __DIR__ . '/../config.php';
pastikan_kolom_pendaftaran($conn);

function data_checkin(array $d) {
    return [
        'status' => $d['status_checkin'],
        'kode' => $d['kode_booking'],
        'nomor' => (int)$d['nomor_antrian'],
        'nama' => samarkan_nama($d['nama_ketua']),
        'sesi' => 'Sesi ' . (int)$d['sesi'] . ' (' . SESI_KUNJUNGAN[(int)$d['sesi']]['label'] . ' WIB)',
        'alasan' => $d['alasan_tolak'],
        'cetak' => 'print.php?kode=' . urlencode($d['kode_booking']) . '&antrian=1&cetak=1',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $kode = strtoupper(trim($_GET['kode'] ?? ''));
    if ($kode === '' || ($_SESSION['checkin_kode'] ?? '') !== $kode) {
        json_response(false, 'Sesi check-in tidak ditemukan.');
    }
    $stmt = $conn->prepare('SELECT * FROM pendaftaran WHERE kode_booking = ?');
    $stmt->bind_param('s', $kode);
    $stmt->execute();
    $d = $stmt->get_result()->fetch_assoc();
    if (!$d || !$d['status_checkin']) {
        json_response(false, 'Check-in tidak ditemukan.');
    }
    json_response(true, 'OK', data_checkin($d));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? null)) {
    json_response(false, 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.');
}

if (($_POST['aksi'] ?? '') === 'reset') {
    unset($_SESSION['checkin_kode']);
    json_response(true, 'OK');
}

if (checkin_terblokir($conn)) {
    json_response(false, 'Terlalu banyak kode yang salah. Mohon tunggu beberapa menit atau hubungi petugas loket.');
}

// Cukup 5 angka terakhir: tanggal dilengkapi otomatis karena check-in hanya berlaku untuk kunjungan hari ini.
$kode = strtoupper(preg_replace('/\s+/', '', (string)($_POST['kode'] ?? '')));
if (preg_match('/^\d{1,5}$/', $kode)) {
    $kode = 'LAP-' . date('Ymd') . '-' . str_pad($kode, 5, '0', STR_PAD_LEFT);
}
if (!preg_match('/^LAP-\d{8}-\d{5}$/', $kode)) {
    catat_checkin_gagal($conn);
    json_response(false, 'Format kode tidak sesuai. Ketik kode pada bukti pendaftaran, contoh: LAP-' . date('Ymd') . '-00001.');
}

$stmt = $conn->prepare('SELECT * FROM pendaftaran WHERE kode_booking = ?');
$stmt->bind_param('s', $kode);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$d) {
    catat_checkin_gagal($conn);
    json_response(false, 'Kode booking tidak ditemukan. Periksa kembali kode pada bukti pendaftaran Anda.');
}
if ($d['tanggal_kunjungan'] !== date('Y-m-d')) {
    json_response(false, 'Kode ini untuk kunjungan tanggal ' . tanggal_indo($d['tanggal_kunjungan']) . ', bukan hari ini.');
}

if (!$d['status_checkin']) {
    $batas = batas_checkin($d['tanggal_kunjungan'], (int)$d['sesi']);
    if (time() > $batas) {
        json_response(false, 'Waktu check-in Sesi ' . (int)$d['sesi'] . ' sudah ditutup (batas pukul ' . date('H.i', $batas) . ' WIB). Silakan mendaftar manual kepada petugas loket.');
    }
    $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Menunggu', waktu_checkin = NOW() WHERE id = ? AND status_checkin IS NULL");
    $stmt->bind_param('i', $d['id']);
    $stmt->execute();
    $stmt = $conn->prepare('SELECT * FROM pendaftaran WHERE id = ?');
    $stmt->bind_param('i', $d['id']);
    $stmt->execute();
    $d = $stmt->get_result()->fetch_assoc();
}

$_SESSION['checkin_kode'] = $d['kode_booking'];
json_response(true, 'OK', data_checkin($d));
