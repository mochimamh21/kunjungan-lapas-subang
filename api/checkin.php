<?php
require_once __DIR__ . '/../config.php';
pastikan_kolom_pendaftaran($conn);

function cari_pendaftaran($conn, $kode) {
    $stmt = $conn->prepare('SELECT * FROM pendaftaran WHERE kode_booking = ?');
    $stmt->bind_param('s', $kode);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function sisa_loket() {
    return petugas_login() ? null : max(0, (int)($_SESSION['loket_sampai'] ?? 0) - time());
}

// Nama disamarkan untuk pengunjung; petugas (mode petugas) melihat nama lengkap.
function data_checkin(array $d, $loket = false) {
    return [
        'status' => $d['status_checkin'],
        'kode' => $d['kode_booking'],
        'nomor' => (int)$d['nomor_antrian'],
        'nama' => $loket ? $d['nama_ketua'] : samarkan_nama($d['nama_ketua']),
        'sesi' => 'Sesi ' . (int)$d['sesi'] . ' (' . SESI_KUNJUNGAN[(int)$d['sesi']]['label'] . ' WIB)',
        'alasan' => $d['alasan_tolak'],
        'cetak' => 'print.php?kode=' . urlencode($d['kode_booking']) . '&antrian=1&cetak=1',
        'loket' => $loket,
    ];
}

function berkas_ada($nama) {
    return preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', (string)$nama) && is_file(UPLOAD_DIR . $nama);
}

// Semua yang perlu diperiksa petugas: data, foto, KTP, pengikut, dan peringatan WBP/sanksi.
function detail_checkin($conn, array $d) {
    $k = urlencode($d['kode_booking']);
    $stmt = $conn->prepare('SELECT id, nama, jenis_identitas, nomor_identitas, dokumen_file FROM pengikut WHERE pendaftaran_id = ? ORDER BY id');
    $stmt->bind_param('i', $d['id']);
    $stmt->execute();
    $pengikut = [];
    foreach ($stmt->get_result() as $p) {
        $pengikut[] = [
            'nama' => $p['nama'], 'jenis' => $p['jenis_identitas'], 'nomor' => $p['nomor_identitas'],
            'url' => berkas_ada($p['dokumen_file']) ? "foto.php?kode=$k&berkas=pengikut&id=" . (int)$p['id'] : null,
            'pdf' => substr($p['dokumen_file'], -4) === '.pdf',
        ];
    }
    $stmt = $conn->prepare('SELECT nama_wbp, bin_binti, blok, status, alasan_status FROM wbp WHERE id = ?');
    $stmt->bind_param('i', $d['wbp_id']);
    $stmt->execute();
    $w = $stmt->get_result()->fetch_assoc();
    $nama_wbp = trim($w['nama_wbp'] . ' ' . $w['bin_binti']);
    $berkas_foto = $d['foto_file'] !== '' ? $d['foto_file'] : $d['dokumen_file'];

    return data_checkin($d, true) + [
        'jenis_identitas' => $d['jenis_identitas'],
        'nomor_identitas' => $d['nomor_identitas'],
        'alamat' => $d['alamat'],
        'whatsapp' => $d['whatsapp'],
        'hubungan' => $d['hubungan'],
        'jumlah' => (int)$d['jumlah_pengunjung'],
        'layanan' => $d['jenis_layanan'],
        'wbp' => $nama_wbp,
        'blok' => $w['blok'] ?: '-',
        'jam' => $d['waktu_checkin'] ? date('H.i', strtotime($d['waktu_checkin'])) : '',
        'foto_url' => preg_match('/\.(jpg|png)$/', $berkas_foto) && berkas_ada($berkas_foto) ? "foto.php?kode=$k" : null,
        'ktp_url' => berkas_ada($d['dokumen_file']) ? "foto.php?kode=$k&berkas=ktp" : null,
        'ktp_pdf' => substr($d['dokumen_file'], -4) === '.pdf',
        'pengikut' => $pengikut,
        'peringatan' => array_merge(
            peringatan_kunjungan($conn, $d['wbp_id'], $nama_wbp, $w['status'], $w['alasan_status'], $d['tanggal_kunjungan']),
            peringatan_blokir($conn, array_column(array_map(fn($p) => [$p['nomor'], 'Pengunjung ' . $p['nama']], $pengikut), 1, 0) + [$d['nomor_identitas'] => 'Pengunjung utama ' . $d['nama_ketua']], $d['tanggal_kunjungan'])
        ),
    ];
}

function wajib_loket() {
    if (!loket_aktif()) {
        json_response(false, 'Mode petugas tidak aktif atau sudah berakhir. Masukkan PIN loket lagi.', ['loket' => false]);
    }
}

function petugas_checkin() {
    return $_SESSION['petugas_nama'] ?? 'Petugas Loket';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $aksi = $_GET['aksi'] ?? '';

    if ($aksi === 'status_loket') {
        json_response(true, 'OK', ['aktif' => loket_aktif(false), 'sisa' => sisa_loket(), 'pin_diatur' => pin_loket_diatur($conn)]);
    }
    if ($aksi === 'menunggu') {
        wajib_loket();
        $hasil = [];
        $stmt = $conn->prepare("SELECT kode_booking, nama_ketua, sesi, jumlah_pengunjung, waktu_checkin FROM pendaftaran
            WHERE tanggal_kunjungan = CURDATE() AND status_checkin = 'Menunggu' ORDER BY waktu_checkin");
        $stmt->execute();
        foreach ($stmt->get_result() as $r) {
            $hasil[] = ['kode' => $r['kode_booking'], 'nama' => $r['nama_ketua'], 'sesi' => (int)$r['sesi'],
                'jumlah' => (int)$r['jumlah_pengunjung'], 'jam' => date('H.i', strtotime($r['waktu_checkin']))];
        }
        json_response(true, 'OK', $hasil);
    }
    if ($aksi === 'detail') {
        wajib_loket();
        $d = cari_pendaftaran($conn, strtoupper(trim($_GET['kode'] ?? '')));
        if (!$d || !$d['status_checkin']) {
            json_response(false, 'Check-in tidak ditemukan.');
        }
        json_response(true, 'OK', detail_checkin($conn, $d));
    }

    // Status check-in milik sesi kiosk ini (dipantau pengunjung sambil menunggu).
    $kode = strtoupper(trim($_GET['kode'] ?? ''));
    if ($kode === '' || ($_SESSION['checkin_kode'] ?? '') !== $kode) {
        json_response(false, 'Sesi check-in tidak ditemukan.');
    }
    $d = cari_pendaftaran($conn, $kode);
    if (!$d || !$d['status_checkin']) {
        json_response(false, 'Check-in tidak ditemukan.');
    }
    json_response(true, 'OK', data_checkin($d, loket_aktif(false)));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? null)) {
    json_response(false, 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.');
}
$aksi = $_POST['aksi'] ?? 'ajukan';

if ($aksi === 'reset') {
    unset($_SESSION['checkin_kode']);
    json_response(true, 'OK');
}

if ($aksi === 'pin') {
    if (petugas_login()) json_response(true, 'OK', ['aktif' => true, 'sisa' => null]);
    if (!pin_loket_diatur($conn)) {
        json_response(false, 'PIN loket belum diatur. Super Admin mengaturnya di Pengaturan Situs.');
    }
    if (pin_terblokir($conn)) {
        json_response(false, 'Terlalu banyak PIN salah. Coba lagi dalam beberapa menit.');
    }
    if (!pin_loket_benar($conn, (string)($_POST['pin'] ?? ''))) {
        catat_pin_gagal($conn);
        json_response(false, 'PIN salah.');
    }
    $_SESSION['loket_sampai'] = time() + LOKET_IDLE_DETIK;
    json_response(true, 'OK', ['aktif' => true, 'sisa' => sisa_loket()]);
}

if ($aksi === 'keluar_loket') {
    unset($_SESSION['loket_sampai'], $_SESSION['checkin_kode']);
    json_response(true, 'OK');
}

if (in_array($aksi, ['setujui', 'tolak', 'buka_kembali'], true)) {
    wajib_loket();
    $d = cari_pendaftaran($conn, strtoupper(trim($_POST['kode'] ?? '')));
    if (!$d || !$d['status_checkin']) {
        json_response(false, 'Check-in tidak ditemukan.');
    }
    if ($aksi === 'setujui') {
        $nomor = setujui_checkin($conn, (int)$d['id'], petugas_checkin());
        if (!$nomor) {
            json_response(false, 'Check-in ini sudah diputuskan sebelumnya.', data_checkin(cari_pendaftaran($conn, $d['kode_booking']), true));
        }
    } elseif ($aksi === 'tolak') {
        $alasan = mb_substr(trim(trim($_POST['alasan_baku'] ?? '') . ' ' . trim($_POST['alasan_teks'] ?? '')), 0, 255);
        if (mb_strlen($alasan) < 3) {
            json_response(false, 'Pilih atau tulis alasan penolakan.');
        }
        if (!tolak_checkin($conn, (int)$d['id'], $alasan, petugas_checkin())) {
            json_response(false, 'Check-in ini sudah diputuskan sebelumnya.', data_checkin(cari_pendaftaran($conn, $d['kode_booking']), true));
        }
    } else {
        $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Menunggu', alasan_tolak = '', waktu_putusan = NULL, petugas_checkin = '' WHERE id = ? AND status_checkin = 'Ditolak'");
        $stmt->bind_param('i', $d['id']);
        $stmt->execute();
    }
    json_response(true, 'OK', data_checkin(cari_pendaftaran($conn, $d['kode_booking']), true));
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

$d = cari_pendaftaran($conn, $kode);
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
    $d = cari_pendaftaran($conn, $kode);
}

$_SESSION['checkin_kode'] = $d['kode_booking'];
json_response(true, 'OK', data_checkin($d, loket_aktif(false)));
