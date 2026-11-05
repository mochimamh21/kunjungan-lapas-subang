<?php
// Kalender 14 hari ke depan beserta sisa kuota tiap sesi.
require_once __DIR__ . '/../config.php';

$wbp_id = (int)($_GET['wbp_id'] ?? 0);
$jenis = $_GET['jenis'] ?? '';

if (!in_array($jenis, JENIS_LAYANAN, true)) {
    json_response(false, 'Jenis layanan tidak valid.');
}

$stmt = $conn->prepare('SELECT kategori FROM wbp WHERE id = ?');
$stmt->bind_param('i', $wbp_id);
$stmt->execute();
$wbp = $stmt->get_result()->fetch_assoc();
if (!$wbp) {
    json_response(false, 'Pilih WBP terlebih dahulu.');
}

$awal = date('Y-m-d');
$akhir = date('Y-m-d', strtotime('+' . BATAS_HARI_PENDAFTARAN . ' days'));
$terisi = kuota_terisi($conn, $awal, $akhir, $jenis);
$tutup = jadwal_ditutup($conn, $awal, $akhir, $jenis);
$hari_ok = hari_diizinkan($conn, $jenis, $wbp['kategori']);

$kalender = [];
for ($i = 0; $i <= BATAS_HARI_PENDAFTARAN; $i++) {
    $tanggal = date('Y-m-d', strtotime("+$i days"));
    $iso = (int)date('N', strtotime($tanggal));
    $diizinkan = in_array($iso, $hari_ok, true) && !isset($tutup[$tanggal][0]);
    $sesi = [];
    foreach (SESI_KUNJUNGAN as $no => $info) {
        $sisa = KUOTA_PER_SESI - ($terisi[$tanggal][$no] ?? 0);
        $keterangan = null;
        if (isset($tutup[$tanggal][$no])) {
            $keterangan = 'Ditutup: ' . $tutup[$tanggal][$no];
        } elseif (sesi_sudah_lewat($tanggal, $no)) {
            $keterangan = 'Sesi sudah lewat';
        } elseif ($sisa <= 0) {
            $keterangan = 'Kuota penuh';
        }
        $sesi[] = ['sesi' => $no, 'jam' => $info['label'], 'sisa' => max(0, $sisa), 'kapasitas' => KUOTA_PER_SESI, 'keterangan' => $keterangan];
    }
    $kalender[] = [
        'tanggal' => $tanggal,
        'label' => tanggal_indo($tanggal),
        'diizinkan' => $diizinkan,
        'keterangan_tutup' => $tutup[$tanggal][0] ?? null,
        'sesi' => $sesi,
    ];
}

json_response(true, 'OK', ['kategori' => $wbp['kategori'], 'kalender' => $kalender]);
