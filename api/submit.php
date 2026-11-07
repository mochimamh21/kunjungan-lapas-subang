<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Metode tidak diizinkan.');
}
if (!csrf_valid($_POST['csrf'] ?? null)) {
    json_response(false, 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
}

$f = fn($kunci) => trim((string)($_POST[$kunci] ?? ''));
$kesalahan = [];

$jenis_layanan = $f('jenis_layanan');
$nama = $f('nama_ketua');
$jenis_identitas = $f('jenis_identitas');
$nomor_identitas = strtoupper(preg_replace('/\s+/', '', $f('nomor_identitas')));
$hubungan = $f('hubungan');
$whatsapp = normalisasi_whatsapp($f('whatsapp'));
$alamat = $f('alamat');
$wbp_id = (int)$f('wbp_id');
$tanggal = $f('tanggal_kunjungan');
$sesi = (int)$f('sesi');

if (!in_array($jenis_layanan, JENIS_LAYANAN, true)) $kesalahan[] = 'Pilih jenis layanan.';
if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $kesalahan[] = 'Nama lengkap pengunjung utama wajib diisi (3-100 huruf).';
if (!in_array($jenis_identitas, JENIS_IDENTITAS, true)) $kesalahan[] = 'Pilih jenis identitas pengunjung utama.';
elseif (!nomor_identitas_valid($jenis_identitas, $nomor_identitas)) $kesalahan[] = $jenis_identitas === 'KTP' ? 'NIK pengunjung utama harus 16 digit angka.' : 'Nomor identitas pengunjung utama tidak valid.';
if (!in_array($hubungan, HUBUNGAN, true)) $kesalahan[] = 'Pilih hubungan dengan WBP.';
if ($whatsapp === null) $kesalahan[] = 'Nomor WhatsApp tidak valid (contoh: 081234567890).';
if (mb_strlen($alamat) < 10 || mb_strlen($alamat) > 255) $kesalahan[] = 'Alamat lengkap wajib diisi.';
if (!isset(SESI_KUNJUNGAN[$sesi]) || !DateTime::createFromFormat('Y-m-d', $tanggal)) $kesalahan[] = 'Pilih tanggal dan sesi kunjungan.';
if (empty($_POST['pernyataan'])) $kesalahan[] = 'Centang pernyataan kebenaran data.';
if (empty($_POST['dokumen_asli'])) $kesalahan[] = 'Centang pernyataan bahwa dokumen identitas pengunjung utama adalah dokumen asli, bukan fotokopi.';

$pengikut = [];
$daftar_nama = $_POST['pengikut_nama'] ?? [];
if (!is_array($daftar_nama)) $daftar_nama = [];
if (count($daftar_nama) > MAKS_ROMBONGAN - 1) {
    $kesalahan[] = 'Maksimal ' . MAKS_ROMBONGAN . ' orang per rombongan. Rombongan lebih besar harus mendaftar dua kali.';
} else {
    foreach (array_values($daftar_nama) as $i => $nama_pengikut) {
        $nama_pengikut = trim((string)$nama_pengikut);
        $jenis_p = trim((string)($_POST['pengikut_jenis_identitas'][$i] ?? ''));
        $nomor_p = strtoupper(preg_replace('/\s+/', '', (string)($_POST['pengikut_nomor_identitas'][$i] ?? '')));
        $no = $i + 2;
        if (mb_strlen($nama_pengikut) < 3) $kesalahan[] = "Nama pengunjung ke-$no wajib diisi.";
        if (($_POST['pengikut_asli'][$i] ?? '0') !== '1') $kesalahan[] = "Centang pernyataan dokumen asli (bukan fotokopi) untuk pengunjung ke-$no.";
        if (!in_array($jenis_p, JENIS_IDENTITAS, true)) $kesalahan[] = "Pilih jenis identitas pengunjung ke-$no.";
        elseif (!nomor_identitas_valid($jenis_p, $nomor_p)) $kesalahan[] = "Nomor identitas pengunjung ke-$no tidak valid.";
        $pengikut[] = ['nama' => $nama_pengikut, 'jenis' => $jenis_p, 'nomor' => $nomor_p, 'index' => $i];
    }
}

$wbp = null;
if ($wbp_id) {
    $stmt = $conn->prepare('SELECT id, nama_wbp, kategori, status, alasan_status FROM wbp WHERE id = ?');
    $stmt->bind_param('i', $wbp_id);
    $stmt->execute();
    $wbp = $stmt->get_result()->fetch_assoc();
}
if (!$wbp) {
    $kesalahan[] = 'Pilih WBP yang akan dikunjungi dari hasil pencarian.';
} elseif ($wbp['status'] !== 'Tersedia') {
    $kesalahan[] = 'A.n ' . $wbp['nama_wbp'] . ' sedang ' . strtolower($wbp['status']) . ($wbp['alasan_status'] ? ' dikarenakan ' . $wbp['alasan_status'] : '') . '. Pendaftaran belum dapat dilakukan.';
}

if (!$kesalahan && ($sanksi = sanksi_pada(sanksi_wbp($conn, $wbp_id, $tanggal, $tanggal), $tanggal))) {
    $kesalahan[] = pesan_sanksi($wbp['nama_wbp'], $sanksi) . ' Silakan pilih tanggal setelah masa sanksi berakhir.';
}

if (DateTime::createFromFormat('Y-m-d', $tanggal)) {
    foreach (blokir_pengunjung($conn, array_merge([$nomor_identitas], array_column($pengikut, 'nomor')), $tanggal, $tanggal) as $b) {
        if ($b['nomor_identitas'] === normalisasi_nomor_identitas($nomor_identitas)) {
            $kesalahan[] = 'Pengunjung utama tidak dapat mendaftar. ' . pesan_blokir($b) . ' ' . saran_blokir($b);
        }
        foreach ($pengikut as $i => $p) {
            if ($b['nomor_identitas'] === normalisasi_nomor_identitas($p['nomor'])) {
                $kesalahan[] = 'Pengunjung ke-' . ($i + 2) . ' tidak dapat ikut rombongan. ' . pesan_blokir($b) . ' Hapus pengunjung tersebut dari daftar rombongan.';
            }
        }
    }
}

if ($kesalahan) {
    json_response(false, 'Periksa kembali isian formulir.', ['kesalahan' => $kesalahan]);
}

$jumlah = 1 + count($pengikut);
$file_tersimpan = [];
$lock = false;
pastikan_kolom_pendaftaran($conn);

try {
    $dokumen_ketua = simpan_dokumen($_FILES['dokumen_ketua'] ?? []);
    $file_tersimpan[] = $dokumen_ketua;
    $foto_ketua = simpan_dokumen($_FILES['foto_ketua'] ?? [], true);
    $file_tersimpan[] = $foto_ketua;
    foreach ($pengikut as $k => $p) {
        $file = [];
        foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $atribut) {
            $file[$atribut] = $_FILES['pengikut_dokumen'][$atribut][$p['index']] ?? null;
        }
        try {
            $pengikut[$k]['dokumen'] = simpan_dokumen($file);
        } catch (RuntimeException $e) {
            throw new RuntimeException('Pengunjung ke-' . ($k + 2) . ': ' . $e->getMessage());
        }
        $file_tersimpan[] = $pengikut[$k]['dokumen'];
    }

    $lock = (int)$conn->query("SELECT GET_LOCK('lapas_pendaftaran', 10)")->fetch_row()[0] === 1;
    if (!$lock) {
        throw new RuntimeException('Server sedang sibuk. Silakan kirim ulang beberapa detik lagi.');
    }

    $masalah_jadwal = cek_jadwal($conn, $tanggal, $sesi, $jenis_layanan, $wbp['kategori'], $jumlah);
    if ($masalah_jadwal) {
        throw new RuntimeException($masalah_jadwal);
    }

    $kode = generate_kode_booking($conn);
    $conn->begin_transaction();
    $stmt = $conn->prepare('INSERT INTO pendaftaran (kode_booking, jenis_layanan, wbp_id, nama_ketua, jenis_identitas, nomor_identitas,
        dokumen_file, foto_file, alamat, whatsapp, hubungan, jumlah_pengunjung, tanggal_kunjungan, sesi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssissssssssisi', $kode, $jenis_layanan, $wbp_id, $nama, $jenis_identitas, $nomor_identitas,
        $dokumen_ketua, $foto_ketua, $alamat, $whatsapp, $hubungan, $jumlah, $tanggal, $sesi);
    $stmt->execute();
    $pendaftaran_id = $conn->insert_id;

    $stmt = $conn->prepare('INSERT INTO pengikut (pendaftaran_id, nama, jenis_identitas, nomor_identitas, dokumen_file) VALUES (?, ?, ?, ?, ?)');
    foreach ($pengikut as $p) {
        $stmt->bind_param('issss', $pendaftaran_id, $p['nama'], $p['jenis'], $p['nomor'], $p['dokumen']);
        $stmt->execute();
    }
    $conn->commit();

    $kode_berhasil = $kode;
} catch (RuntimeException $e) {
    $pesan = $e->getMessage();
} catch (Throwable $e) {
    log_error('Submit pendaftaran gagal: ' . $e->getMessage());
    $pesan = 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi petugas.';
} finally {
    if ($lock) {
        $conn->query("SELECT RELEASE_LOCK('lapas_pendaftaran')");
    }
}

if (isset($kode_berhasil)) {
    $_SESSION['bukti_diizinkan'][] = $kode_berhasil;
    json_response(true, 'Pendaftaran berhasil.', ['kode_booking' => $kode_berhasil, 'redirect' => 'print.php?kode=' . urlencode($kode_berhasil)]);
}

try {
    $conn->rollback();
} catch (Throwable $ignored) {
}
foreach ($file_tersimpan as $nama_file) {
    @unlink(UPLOAD_DIR . $nama_file);
}
json_response(false, $pesan, ['kesalahan' => [$pesan]]);
