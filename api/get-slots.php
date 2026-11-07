<?php
// Kalender 14 hari ke depan beserta sisa kuota tiap sesi.
require_once __DIR__ . '/../config.php';

$wbp_id = (int)($_GET['wbp_id'] ?? 0);
$jenis = $_GET['jenis'] ?? '';

if (!in_array($jenis, JENIS_LAYANAN, true)) {
    json_response(false, 'Jenis layanan tidak valid.');
}

$stmt = $conn->prepare('SELECT nama_wbp, bin_binti, kategori FROM wbp WHERE id = ?');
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
$sanksi = sanksi_wbp($conn, $wbp_id, $awal, $akhir);

$kalender = [];
for ($i = 0; $i <= BATAS_HARI_PENDAFTARAN; $i++) {
    $tanggal = date('Y-m-d', strtotime("+$i days"));
    $iso = (int)date('N', strtotime($tanggal));
    $kena_sanksi = sanksi_pada($sanksi, $tanggal);
    $diizinkan = in_array($iso, $hari_ok, true) && !isset($tutup[$tanggal][0]) && !$kena_sanksi;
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
        'keterangan_tutup' => $kena_sanksi ? 'sanksi WBP' : ($tutup[$tanggal][0] ?? null),
        'sesi' => $sesi,
    ];
}

$nama_wbp = trim($wbp['nama_wbp'] . ' ' . $wbp['bin_binti']);
json_response(true, 'OK', [
    'kategori' => $wbp['kategori'],
    'kalender' => $kalender,
    'pesan_sanksi' => array_map(fn($s) => pesan_sanksi($nama_wbp, $s), $sanksi),
    'dokumen_sanksi' => array_values(array_map(
        fn($s) => ['url' => 'dokumen-sanksi.php?id=' . (int)$s['id']],
        array_filter($sanksi, fn($s) => ($s['dokumen_file'] ?? '') !== '')
    )),
]);
