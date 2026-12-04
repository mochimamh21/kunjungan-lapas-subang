<?php
const SESI_KUNJUNGAN = [
    1 => ['mulai' => '08:00', 'selesai' => '08:45', 'label' => '08.00 - 08.45'],
    2 => ['mulai' => '09:00', 'selesai' => '09:45', 'label' => '09.00 - 09.45'],
    3 => ['mulai' => '10:00', 'selesai' => '10:45', 'label' => '10.00 - 10.45'],
    4 => ['mulai' => '11:00', 'selesai' => '11:45', 'label' => '11.00 - 11.45'],
];
const CHECKIN_BATAS_MENIT = 30;
const BLOK_ADAPTASI = 'Mapenaling';
const MASA_ADAPTASI_HARI = 30;
const ALASAN_ADAPTASI = 'Masa penyesuaian WBP baru pindahan (Mapenaling)';
const DOKUMEN_RETENSI_HARI = 365;
const DOKUMEN_SISI_MAKS = 1600;
const DOKUMEN_MUTU_JPEG = 80;
const FOTO_SISI_MAKS = 800;
const KUOTA_PER_SESI = 10;
const MAKS_ROMBONGAN = 5;
const BATAS_HARI_PENDAFTARAN = 14;
const MAKS_UKURAN_FILE = 2 * 1024 * 1024;
const JENIS_LAYANAN = ['Kunjungan', 'Penitipan Barang'];
const KATEGORI_WBP = ['Narapidana', 'Tahanan'];
const STATUS_WBP = ['Tersedia', 'Isolasi', 'Tidak Tersedia'];
const JENIS_IDENTITAS = ['KTP', 'Kartu Pelajar', 'SIM', 'Paspor'];
const HUBUNGAN = ['Istri', 'Suami', 'Orang Tua', 'Anak', 'Saudara', 'Keluarga Lainnya', 'Kuasa Hukum', 'Teman'];
const TIPE_FILE_DIIZINKAN = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function log_error($message) {
    $dir = __DIR__ . '/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . "] $message\n", FILE_APPEND);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function json_response($success, $message, $data = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => (bool)$success, 'message' => $message, 'data' => $data]);
    exit;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid($token) {
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function tanggal_indo($ymd) {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($ymd);
    return $hari[(int)date('w', $t)] . ', ' . (int)date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// ISO weekday: 1 = Senin ... 7 = Minggu
const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
const HARI_LAYANAN_BAWAAN = [
    'Narapidana' => [2, 4, 6],
    'Tahanan' => [1, 3],
    'Penitipan Barang' => [1, 2, 3, 4, 5, 6, 7],
];

function pengaturan_hari($conn) {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = HARI_LAYANAN_BAWAAN;
    try {
        foreach ($conn->query("SELECT kunci, nilai FROM pengaturan WHERE kunci LIKE 'hari:%'") as $row) {
            $grup = substr($row['kunci'], 5);
            if (isset($cache[$grup])) {
                $hari = array_map('intval', array_filter(explode(',', $row['nilai']), 'strlen'));
                $cache[$grup] = array_values(array_intersect($hari, array_keys(NAMA_HARI)));
            }
        }
    } catch (mysqli_sql_exception $e) {
        // Tabel pengaturan belum dibuat: jadwal bawaan tetap berlaku.
    }
    return $cache;
}

// Struktur database dicek/diperbarui SEKALI per versi ini (penanda di sesi dan di tabel pengaturan), bukan di setiap
// permintaan. NAIKKAN nilainya setiap menambah tabel/kolom baru agar migrasi dijalankan ulang satu kali.
const SKEMA_VERSI = '2.8';

function skema_terbaru($conn, $setel = null) {
    static $ok = null;
    if ($setel !== null) return $ok = $setel;
    if ($ok !== null) return $ok;
    if (($_SESSION['skema_versi'] ?? '') === SKEMA_VERSI) return $ok = true;
    $ok = false;
    try {
        if (($conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'skema_versi'")->fetch_row()[0] ?? '') === SKEMA_VERSI) {
            $_SESSION['skema_versi'] = SKEMA_VERSI;
            $ok = true;
        }
    } catch (mysqli_sql_exception $e) {
        // Tabel pengaturan belum ada: migrasi perlu dijalankan.
    }
    return $ok;
}

// Dipanggil dari config.php hanya bila penanda versi belum cocok. Tidak boleh dipanggil di dalam transaksi.
function migrasi_skema($conn) {
    $kunci = (int)$conn->query("SELECT GET_LOCK('lapas_migrasi', 5)")->fetch_row()[0] === 1;
    try {
        $tersimpan = '';
        try {
            $tersimpan = $conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'skema_versi'")->fetch_row()[0] ?? '';
        } catch (mysqli_sql_exception $e) {
            // Tabel pengaturan belum ada.
        }
        if ($tersimpan !== SKEMA_VERSI) {
            pastikan_tabel_pengaturan($conn);
            pastikan_kolom_petugas($conn);
            pastikan_kolom_pendaftaran($conn);
            pastikan_tabel_sanksi($conn);
            pastikan_tabel_blokir($conn);
            pastikan_tabel_riwayat_blok($conn);
            pastikan_tabel_wa_kuota_log($conn);
            pastikan_tabel_admin_logs($conn);
            $versi = SKEMA_VERSI;
            $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('skema_versi', ?)");
            $stmt->bind_param('s', $versi);
            $stmt->execute();
        }
        $_SESSION['skema_versi'] = SKEMA_VERSI;
        skema_terbaru($conn, true);
    } catch (Throwable $e) {
        log_error('Migrasi skema gagal: ' . $e->getMessage());
    } finally {
        if ($kunci) $conn->query("SELECT RELEASE_LOCK('lapas_migrasi')");
    }
}

// Jangan dipanggil di dalam transaksi (CREATE/ALTER TABLE memicu commit).
function pastikan_tabel_pengaturan($conn) {
    if (skema_terbaru($conn)) return;
    static $sudah = false;
    if ($sudah) return;
    $conn->query("CREATE TABLE IF NOT EXISTS pengaturan (
        kunci VARCHAR(50) PRIMARY KEY,
        nilai TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Database lama memakai VARCHAR(255): terlalu pendek untuk isi pesan WhatsApp.
    $tipe = $conn->query("SHOW COLUMNS FROM pengaturan LIKE 'nilai'")->fetch_assoc()['Type'] ?? '';
    if (stripos($tipe, 'varchar') === 0) {
        $conn->query('ALTER TABLE pengaturan MODIFY nilai TEXT NOT NULL');
    }
    $sudah = true;
}

// Teks situs yang bisa diubah Super Admin di menu Pengaturan Situs. Nilai di sini dipakai sampai diubah.
const PENGATURAN_SITUS = [
    'telepon' => ['Nomor telepon (bar atas, footer, lokasi)', '(0260) 411033'],
    'email' => ['Email', 'lapassubang@kemenimipas.go.id'],
    'jam_layanan' => ['Jam layanan', '08.00 - 12.00 WIB'],
    'alamat' => ['Alamat lengkap', 'Jl. Veteran No. 1, Pasirkareumbi, Kec. Subang, Kabupaten Subang, Jawa Barat 41211'],
    'deskripsi_footer' => ['Deskripsi singkat di footer', 'Unit Pelaksana Teknis Pemasyarakatan di bawah naungan Kantor Wilayah Kementerian Imigrasi dan Pemasyarakatan Republik Indonesia.'],
    'lokasi_judul' => ['Judul lokasi', 'Lapas Kelas IIA Subang (Kantor Wilayah Jawa Barat)'],
    'lokasi_keterangan' => ['Keterangan lokasi (setelah alamat)', 'Aksesibilitas mudah dijangkau kendaraan umum dan pribadi dengan area parkir terpisah yang luas dan diawasi kamera CCTV 24 jam.'],
    'maps_url' => ['Link Google Maps', 'https://maps.google.com/?q=Lapas+Kelas+IIA+Subang'],
    'foto_label' => ['Label kecil di foto', 'Fasilitas Publik'],
    'foto_judul' => ['Judul di foto', 'Ruang Tunggu Terpadu & Kiosk Antrean Kunjungan'],
    'fasilitas1_judul' => ['Fasilitas 1 - judul', 'Ruang Laktasi & Bermain'],
    'fasilitas1_ket' => ['Fasilitas 1 - keterangan', 'Tersedia untuk ibu & anak'],
    'fasilitas2_judul' => ['Fasilitas 2 - judul', 'Jalur Khusus Disabilitas'],
    'fasilitas2_ket' => ['Fasilitas 2 - keterangan', 'Ramah lansia & kursi roda'],
];

function situs($kunci) {
    global $conn;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach ($conn->query("SELECT kunci, nilai FROM pengaturan WHERE kunci LIKE 'situs:%'") as $row) {
                $cache[substr($row['kunci'], 6)] = $row['nilai'];
            }
        } catch (mysqli_sql_exception $e) {
            // Tabel pengaturan belum dibuat: pakai nilai bawaan.
        }
    }
    return ($cache[$kunci] ?? '') !== '' ? $cache[$kunci] : PENGATURAN_SITUS[$kunci][1];
}

function simpan_pengaturan_situs($conn, array $nilai) {
    pastikan_tabel_pengaturan($conn);
    $stmt = $conn->prepare('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)');
    foreach ($nilai as $kunci => $isi) {
        $k = 'situs:' . $kunci;
        $stmt->bind_param('ss', $k, $isi);
        $stmt->execute();
    }
}

// Gambar unggahan di assets/img/{nama}.png|jpg|webp, dengan ?v= agar browser memuat versi terbaru.
function gambar_situs($nama) {
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $file = __DIR__ . "/assets/img/$nama.$ext";
        if (is_file($file)) {
            return "/assets/img/$nama.$ext?v=" . filemtime($file);
        }
    }
    return null;
}

function simpan_pengaturan_hari($conn, array $hari_per_grup) {
    pastikan_tabel_pengaturan($conn);
    $stmt = $conn->prepare('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)');
    foreach ($hari_per_grup as $grup => $hari) {
        $kunci = 'hari:' . $grup;
        $nilai = implode(',', $hari);
        $stmt->bind_param('ss', $kunci, $nilai);
        $stmt->execute();
    }
}

function hari_diizinkan($conn, $jenis_layanan, $kategori_wbp) {
    $pengaturan = pengaturan_hari($conn);
    return $jenis_layanan === 'Penitipan Barang' ? $pengaturan['Penitipan Barang'] : ($pengaturan[$kategori_wbp] ?? []);
}

function kategori_kunjungan_pada($conn, $iso_weekday) {
    $pengaturan = pengaturan_hari($conn);
    return array_values(array_filter(KATEGORI_WBP, fn($k) => in_array($iso_weekday, $pengaturan[$k], true)));
}

function pastikan_tabel_sanksi($conn) {
    if (skema_terbaru($conn)) return;
    $conn->query("CREATE TABLE IF NOT EXISTS sanksi_wbp (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wbp_id INT NOT NULL,
        alasan VARCHAR(255) NOT NULL,
        tanggal_mulai DATE NOT NULL,
        tanggal_selesai DATE NOT NULL,
        dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (wbp_id) REFERENCES wbp(id) ON DELETE CASCADE,
        INDEX idx_wbp_periode (wbp_id, tanggal_mulai, tanggal_selesai)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if ($conn->query("SHOW COLUMNS FROM sanksi_wbp LIKE 'dokumen_file'")->num_rows === 0) {
        $conn->query("ALTER TABLE sanksi_wbp ADD dokumen_file VARCHAR(64) NOT NULL DEFAULT '' AFTER dicatat_oleh");
    }
}

// Sanksi WBP (larangan dikunjungi) yang beririsan dengan rentang tanggal.
function sanksi_wbp($conn, $wbp_id, $tanggal_awal, $tanggal_akhir) {
    try {
        $stmt = $conn->prepare('SELECT * FROM sanksi_wbp WHERE wbp_id = ? AND tanggal_mulai <= ? AND tanggal_selesai >= ? ORDER BY tanggal_mulai');
        $stmt->bind_param('iss', $wbp_id, $tanggal_akhir, $tanggal_awal);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        return []; // Tabel belum dibuat: belum ada sanksi.
    }
}

function sanksi_pada(array $daftar_sanksi, $tanggal) {
    foreach ($daftar_sanksi as $s) {
        if ($tanggal >= $s['tanggal_mulai'] && $tanggal <= $s['tanggal_selesai']) {
            return $s;
        }
    }
    return null;
}

function pesan_sanksi($nama_wbp, array $s) {
    if ($s['alasan'] === ALASAN_ADAPTASI) {
        return 'A.n ' . $nama_wbp . ' baru pindah ke Lapas Subang dan masih dalam masa penyesuaian (' . BLOK_ADAPTASI . '), sehingga tidak dapat dikunjungi dari '
            . tanggal_indo($s['tanggal_mulai']) . ' sampai ' . tanggal_indo($s['tanggal_selesai']) . '.';
    }
    return 'A.n ' . $nama_wbp . ' sedang menjalani sanksi dan tidak dapat dikunjungi dari ' . tanggal_indo($s['tanggal_mulai'])
        . ' sampai ' . tanggal_indo($s['tanggal_selesai']) . ' dikarenakan ' . $s['alasan'] . '.';
}

function label_hari(array $hari) {
    if (!$hari) return 'Tidak ada jadwal';
    if (count($hari) === 7) return 'Setiap hari (Senin - Minggu)';
    sort($hari);
    $nama = array_map(fn($h) => NAMA_HARI[$h], $hari);
    $akhir = array_pop($nama);
    return $nama ? implode(', ', $nama) . ' & ' . $akhir : $akhir;
}

function sesi_sudah_lewat($tanggal, $sesi) {
    return strtotime($tanggal . ' ' . SESI_KUNJUNGAN[$sesi]['mulai']) <= time();
}

function kuota_terisi($conn, $tanggal_awal, $tanggal_akhir, $jenis_layanan) {
    $stmt = $conn->prepare('SELECT tanggal_kunjungan, sesi, SUM(jumlah_pengunjung) AS terisi FROM pendaftaran
        WHERE tanggal_kunjungan BETWEEN ? AND ? AND jenis_layanan = ? GROUP BY tanggal_kunjungan, sesi');
    $stmt->bind_param('sss', $tanggal_awal, $tanggal_akhir, $jenis_layanan);
    $stmt->execute();
    $hasil = [];
    foreach ($stmt->get_result() as $row) {
        $hasil[$row['tanggal_kunjungan']][(int)$row['sesi']] = (int)$row['terisi'];
    }
    return $hasil;
}

// Hasil: [tanggal][sesi|0 = seharian] => alasan
function jadwal_ditutup($conn, $tanggal_awal, $tanggal_akhir, $jenis_layanan) {
    $stmt = $conn->prepare('SELECT tanggal, sesi, alasan FROM jadwal_tutup
        WHERE tanggal BETWEEN ? AND ? AND (jenis_layanan IS NULL OR jenis_layanan = ?)');
    $stmt->bind_param('sss', $tanggal_awal, $tanggal_akhir, $jenis_layanan);
    $stmt->execute();
    $hasil = [];
    foreach ($stmt->get_result() as $row) {
        $hasil[$row['tanggal']][(int)($row['sesi'] ?? 0)] = $row['alasan'] ?: 'Ditutup';
    }
    return $hasil;
}

// Mengembalikan pesan kesalahan, atau null jika tanggal & sesi bisa dipesan.
function cek_jadwal($conn, $tanggal, $sesi, $jenis_layanan, $kategori_wbp, $jumlah_orang) {
    $hari_ini = date('Y-m-d');
    $batas = date('Y-m-d', strtotime('+' . BATAS_HARI_PENDAFTARAN . ' days'));
    if ($tanggal < $hari_ini || $tanggal > $batas) {
        return 'Tanggal kunjungan harus antara hari ini dan ' . BATAS_HARI_PENDAFTARAN . ' hari ke depan.';
    }
    if (!in_array((int)date('N', strtotime($tanggal)), hari_diizinkan($conn, $jenis_layanan, $kategori_wbp), true)) {
        return 'Tanggal tersebut bukan jadwal ' . strtolower($jenis_layanan) . ' untuk ' . $kategori_wbp . '.';
    }
    if (sesi_sudah_lewat($tanggal, $sesi)) {
        return 'Sesi yang dipilih sudah dimulai. Silakan pilih sesi lain.';
    }
    $tutup = jadwal_ditutup($conn, $tanggal, $tanggal, $jenis_layanan);
    if (isset($tutup[$tanggal][0]) || isset($tutup[$tanggal][$sesi])) {
        return 'Sesi ditutup: ' . ($tutup[$tanggal][$sesi] ?? $tutup[$tanggal][0]);
    }
    $terisi = kuota_terisi($conn, $tanggal, $tanggal, $jenis_layanan)[$tanggal][$sesi] ?? 0;
    $sisa = KUOTA_PER_SESI - $terisi;
    if ($sisa < $jumlah_orang) {
        return "Kuota sesi tidak cukup. Sisa $sisa orang, rombongan Anda $jumlah_orang orang.";
    }
    return null;
}

function nomor_identitas_valid($jenis, $nomor) {
    if ($jenis === 'KTP') {
        return (bool)preg_match('/^\d{16}$/', $nomor);
    }
    return (bool)preg_match('/^[A-Za-z0-9\-]{4,30}$/', $nomor);
}

function normalisasi_whatsapp($nomor) {
    $angka = preg_replace('/\D/', '', $nomor);
    if (strpos($angka, '62') === 0) {
        $angka = '0' . substr($angka, 2);
    }
    return preg_match('/^08\d{8,12}$/', $angka) ? $angka : null;
}

// Disimpan di luar akses publik (uploads/.htaccess menolak semua request).
// $pas_foto = true: hanya JPG/PNG, dipotong 3:4 dan diperkecil (foto wajah untuk bukti).
function simpan_dokumen(array $file, $pas_foto = false) {
    $nama_berkas = $pas_foto ? 'Pas foto pengunjung utama' : 'Foto/berkas identitas';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException("$nama_berkas wajib diunggah.");
    }
    if ($file['size'] > MAKS_UKURAN_FILE) {
        throw new RuntimeException('Ukuran berkas maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(TIPE_FILE_DIIZINKAN[$mime]) || ($pas_foto && $mime === 'application/pdf')) {
        throw new RuntimeException($pas_foto ? 'Pas foto harus berformat JPG atau PNG.' : 'Berkas harus berformat JPG, PNG, atau PDF.');
    }
    $dasar = bin2hex(random_bytes(16));
    if ($mime !== 'application/pdf' && kompres_gambar($file['tmp_name'], $mime, UPLOAD_DIR . $dasar . '.jpg', $pas_foto)) {
        return $dasar . '.jpg';
    }
    $nama = $dasar . '.' . TIPE_FILE_DIIZINKAN[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $nama)) {
        throw new RuntimeException('Gagal menyimpan berkas. Silakan coba lagi.');
    }
    return $nama;
}

// Mengecilkan foto identitas (sisi terpanjang maks DOKUMEN_SISI_MAKS, JPEG). false = simpan berkas asli.
function kompres_gambar($sumber, $mime, $tujuan, $pas_foto = false) {
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) return false;
    $info = @getimagesize($sumber);
    if (!$info || $info[0] * $info[1] > 16000000) return false;
    $img = $mime === 'image/png' ? @imagecreatefrompng($sumber) : @imagecreatefromjpeg($sumber);
    if (!$img) return false;

    $diputar = false;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $arah = (int)(@exif_read_data($sumber)['Orientation'] ?? 1);
        $sudut = [3 => 180, 6 => -90, 8 => 90][$arah] ?? 0;
        if ($sudut && ($putar = imagerotate($img, $sudut, 0))) {
            $img = $putar;
            $diputar = true;
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    // Pas foto: potong ke rasio 3:4 (wajah biasanya di bagian atas, jadi pemotongan tinggi condong ke atas).
    $sx = $sy = 0;
    if ($pas_foto) {
        if ($w * 4 > $h * 3) {
            $lebar_potong = (int)round($h * 3 / 4);
            $sx = intdiv($w - $lebar_potong, 2);
            $w = $lebar_potong;
        } else {
            $tinggi_potong = (int)round($w * 4 / 3);
            $sy = (int)round(($h - $tinggi_potong) * 0.25);
            $h = $tinggi_potong;
        }
    }
    $skala = min(1, ($pas_foto ? FOTO_SISI_MAKS : DOKUMEN_SISI_MAKS) / max($w, $h));
    $lebar = max(1, (int)round($w * $skala));
    $tinggi = max(1, (int)round($h * $skala));
    $kanvas = imagecreatetruecolor($lebar, $tinggi);
    imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
    imagecopyresampled($kanvas, $img, 0, 0, $sx, $sy, $lebar, $tinggi, $w, $h);
    if (!imagejpeg($kanvas, $tujuan, DOKUMEN_MUTU_JPEG)) return false;

    if (!$pas_foto && $mime === 'image/jpeg' && $skala === 1 && !$diputar && filesize($tujuan) >= filesize($sumber)) {
        @unlink($tujuan);
        return false;
    }
    return true;
}

// Foto identitas kunjungan yang lebih tua dari DOKUMEN_RETENSI_HARI dihapus; data pendaftaran tetap tersimpan.
function dokumen_kedaluwarsa($conn) {
    $batas = date('Y-m-d', strtotime('-' . DOKUMEN_RETENSI_HARI . ' days'));
    $hasil = [];
    $sumber = [
        ['pendaftaran', 'dokumen_file', 'SELECT id, dokumen_file AS berkas FROM pendaftaran WHERE tanggal_kunjungan < ? AND dokumen_file <> \'\''],
        ['pendaftaran', 'foto_file', 'SELECT id, foto_file AS berkas FROM pendaftaran WHERE tanggal_kunjungan < ? AND foto_file <> \'\''],
        ['pengikut', 'dokumen_file', 'SELECT k.id, k.dokumen_file AS berkas FROM pengikut k JOIN pendaftaran p ON p.id = k.pendaftaran_id WHERE p.tanggal_kunjungan < ? AND k.dokumen_file <> \'\''],
    ];
    foreach ($sumber as [$tabel, $kolom, $sql]) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $batas);
        $stmt->execute();
        foreach ($stmt->get_result() as $r) {
            $hasil[] = [$tabel, (int)$r['id'], $kolom, $r['berkas']];
        }
    }
    return $hasil;
}

function hapus_dokumen_kedaluwarsa($conn) {
    pastikan_kolom_pendaftaran($conn);
    $daftar = dokumen_kedaluwarsa($conn);
    foreach ($daftar as [$tabel, $id, $kolom, $file]) {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $file)) {
            @unlink(UPLOAD_DIR . $file);
        }
        $conn->query("UPDATE $tabel SET $kolom = '' WHERE id = " . (int)$id);
    }
    return count($daftar);
}

// Dijalankan paling banyak sekali sehari saat petugas membuka dashboard.
function hapus_dokumen_kedaluwarsa_harian($conn) {
    pastikan_tabel_pengaturan($conn);
    $hari_ini = date('Y-m-d');
    $stmt = $conn->prepare("SELECT nilai FROM pengaturan WHERE kunci = 'bersih_dokumen'");
    $stmt->execute();
    if (($stmt->get_result()->fetch_row()[0] ?? '') === $hari_ini) return 0;
    $n = hapus_dokumen_kedaluwarsa($conn);
    $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('bersih_dokumen', ?)");
    $stmt->bind_param('s', $hari_ini);
    $stmt->execute();
    return $n;
}

// Dipanggil saat GET_LOCK aktif dan SEBELUM begin_transaction (CREATE TABLE memicu commit otomatis).
// Penghitung harian disimpan terpisah agar nomor tidak pernah dipakai ulang walau pendaftaran dihapus.
function generate_kode_booking($conn) {
    pastikan_tabel_pengaturan($conn);
    $prefix = 'LAP-' . date('Ymd') . '-';
    $kunci = 'kode:' . date('Ymd');

    $stmt = $conn->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
    $stmt->bind_param('s', $kunci);
    $stmt->execute();
    $tersimpan = (int)($stmt->get_result()->fetch_row()[0] ?? 0);

    $pola = $prefix . '%';
    $stmt = $conn->prepare('SELECT MAX(kode_booking) FROM pendaftaran WHERE kode_booking LIKE ?');
    $stmt->bind_param('s', $pola);
    $stmt->execute();
    $terbesar = (int)substr((string)($stmt->get_result()->fetch_row()[0] ?? ''), -5);

    $urut = max($tersimpan, $terbesar) + 1;
    $nilai = (string)$urut;
    $stmt = $conn->prepare('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)');
    $stmt->bind_param('ss', $kunci, $nilai);
    $stmt->execute();
    return $prefix . str_pad($nilai, 5, '0', STR_PAD_LEFT);
}

function petugas_login() {
    return !empty($_SESSION['petugas_id']);
}

const BATAS_IDLE_PETUGAS = 4 * 3600;
const PERAN = ['Super Admin', 'Admin', 'Petugas Loket'];
const AKSES_PERAN = [
    'dashboard' => PERAN,
    'hapus_pendaftaran' => ['Super Admin', 'Admin'],
    'wbp' => ['Super Admin', 'Admin'],
    'pindah_blok' => ['Super Admin', 'Admin'],
    'antrian' => PERAN,
    'sanksi' => ['Super Admin', 'Admin'],
    'blokir' => ['Super Admin', 'Admin'],
    'tutup_jadwal' => ['Super Admin', 'Admin'],
    'hari_layanan' => ['Super Admin'],
    'logo' => ['Super Admin'],
    'user' => ['Super Admin'],
    'fonnte' => ['Super Admin'],
    // Jejak audit sengaja hanya untuk Super Admin: isinya memuat tindakan seluruh petugas,
    // dan petugas yang diawasi tidak boleh bisa membaca atau menilai catatannya sendiri.
    'log' => ['Super Admin'],
];

// Fitur yang dapat dicentang per user (Dashboard selalu ada; Kelola User khusus Super Admin).
const FITUR_AKSES = [
    'antrian' => 'Antrian Check-in',
    'hapus_pendaftaran' => 'Hapus pendaftaran (Dashboard)',
    'wbp' => 'Data WBP',
    'pindah_blok' => 'Pindah Blok',
    'sanksi' => 'Sanksi WBP',
    'blokir' => 'Blokir Pengunjung',
    'tutup_jadwal' => 'Pengaturan Jadwal (tutup jadwal)',
    'hari_layanan' => 'Ubah hari layanan rutin',
    'logo' => 'Pengaturan Situs (logo, kontak, footer)',
];

// Database lama belum punya kolom peran/aktif/fitur: tambahkan, dan jadikan akun yang sudah ada Super Admin.
function pastikan_kolom_petugas($conn) {
    if (skema_terbaru($conn)) return;
    if ($conn->query("SHOW COLUMNS FROM petugas LIKE 'peran'")->num_rows === 0) {
        $conn->query("ALTER TABLE petugas
            ADD peran ENUM('Super Admin', 'Admin', 'Petugas Loket') NOT NULL DEFAULT 'Petugas Loket',
            ADD aktif TINYINT NOT NULL DEFAULT 1");
        $conn->query("UPDATE petugas SET peran = 'Super Admin'");
    }
    if ($conn->query("SHOW COLUMNS FROM petugas LIKE 'fitur'")->num_rows === 0) {
        $conn->query('ALTER TABLE petugas ADD fitur VARCHAR(255) NULL');
    }
}

// Paket fitur bawaan sebuah peran.
function fitur_bawaan($peran) {
    return array_values(array_filter(array_keys(FITUR_AKSES), fn($k) => in_array($peran, AKSES_PERAN[$k], true)));
}

// Kolom fitur: NULL = paket bawaan peran, teks (boleh kosong) = daftar fitur pilihan Super Admin.
function baca_fitur($teks) {
    if ($teks === null) return null;
    return array_values(array_filter(explode(',', $teks), fn($k) => isset(FITUR_AKSES[$k])));
}

function boleh_akses($fitur) {
    $peran = $_SESSION['petugas_peran'] ?? '';
    if (!in_array($peran, PERAN, true) || !isset(AKSES_PERAN[$fitur])) return false;
    $khusus = $_SESSION['petugas_fitur'] ?? null;
    if ($peran === 'Super Admin' || !isset(FITUR_AKSES[$fitur]) || $khusus === null) {
        return in_array($peran, AKSES_PERAN[$fitur], true);
    }
    return in_array($fitur, $khusus, true);
}

function keluar_petugas() {
    unset($_SESSION['petugas_id'], $_SESSION['petugas_nama'], $_SESSION['petugas_peran'], $_SESSION['petugas_fitur'], $_SESSION['petugas_aktif']);
}

function wajib_login_petugas($fitur = 'dashboard') {
    global $conn;
    if (!petugas_login() || time() - ($_SESSION['petugas_aktif'] ?? 0) > BATAS_IDLE_PETUGAS) {
        keluar_petugas();
        redirect('login.php');
    }
    // Dibaca ulang tiap permintaan agar penonaktifan atau perubahan peran langsung berlaku.
    pastikan_kolom_petugas($conn);
    $stmt = $conn->prepare('SELECT nama, peran, aktif, fitur FROM petugas WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['petugas_id']);
    $stmt->execute();
    $akun = $stmt->get_result()->fetch_assoc();
    if (!$akun || !(int)$akun['aktif']) {
        keluar_petugas();
        flash('Akun Anda sudah dinonaktifkan. Hubungi Super Admin.', 'gagal');
        redirect('login.php');
    }
    $_SESSION['petugas_nama'] = $akun['nama'];
    $_SESSION['petugas_peran'] = $akun['peran'];
    $_SESSION['petugas_fitur'] = baca_fitur($akun['fitur']);
    $_SESSION['petugas_aktif'] = time();
    if (!boleh_akses($fitur)) {
        flash('Akun Anda tidak memiliki akses ke menu tersebut.', 'gagal');
        redirect('index.php');
    }
}

function validasi_password_baru($password, $ulang) {
    if (strlen($password) < 10) return 'Password minimal 10 karakter.';
    if ($password !== $ulang) return 'Konfirmasi password tidak sama.';
    return null;
}

function wajib_post_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function flash($pesan = null, $jenis = 'sukses') {
    if ($pesan !== null) {
        $_SESSION['flash'] = [$jenis, $pesan];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function boleh_lihat_bukti($kode) {
    return petugas_login() || in_array($kode, $_SESSION['bukti_diizinkan'] ?? [], true);
}

// ---------- Jejak audit tindakan petugas ----------

// Jenis aksi yang dicatat. Kunci disimpan di kolom `aksi`, nilainya dipakai sebagai label di halaman Jejak Audit.
// Tambahkan di sini dulu sebelum memanggil catat_aksi() dengan kunci baru.
const AKSI_AUDIT = [
    'login'                => 'Petugas masuk',
    'logout'               => 'Petugas keluar',
    'pendaftaran_terima'   => 'Pendaftaran diterima',
    'pendaftaran_tolak'    => 'Pendaftaran ditolak',
    'pendaftaran_hapus'    => 'Pendaftaran dihapus',
    'wbp_simpan'           => 'Data WBP disimpan',
    'wbp_hapus'            => 'Data WBP dihapus',
    'wbp_impor'            => 'Data WBP diimpor dari CSV',
    'blok_pindah'          => 'WBP dipindah blok',
    'sanksi_simpan'        => 'Sanksi WBP disimpan',
    'sanksi_hapus'         => 'Sanksi WBP dihapus',
    'blokir_tambah'        => 'Pengunjung diblokir',
    'blokir_hapus'         => 'Blokir pengunjung dicabut',
    'jadwal_ubah'          => 'Jadwal kunjungan diubah',
    'hari_layanan_ubah'    => 'Hari layanan diubah',
    'situs_ubah'           => 'Pengaturan situs diubah',
    'logo_ubah'            => 'Logo situs diubah',
    'petugas_tambah'       => 'Akun petugas dibuat',
    'petugas_ubah'         => 'Akun petugas diubah',
    'sandi_ubah'           => 'Kata sandi diubah',
    'fonnte_ubah'          => 'Pengaturan WhatsApp diubah',
];

function pastikan_tabel_admin_logs($conn) {
    if (skema_terbaru($conn)) return;
    // petugas_nama disimpan ikut (bukan hanya id) supaya jejak tetap terbaca setelah akun petugasnya dihapus.
    $conn->query("CREATE TABLE IF NOT EXISTS admin_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        petugas_id INT NULL,
        petugas_nama VARCHAR(100) NOT NULL DEFAULT '',
        peran VARCHAR(20) NOT NULL DEFAULT '',
        aksi VARCHAR(50) NOT NULL,
        ringkasan VARCHAR(255) NOT NULL DEFAULT '',
        ip VARCHAR(45) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (petugas_id) REFERENCES petugas(id) ON DELETE SET NULL,
        INDEX idx_created (created_at),
        INDEX idx_aksi (aksi),
        INDEX idx_petugas (petugas_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Catat satu tindakan petugas. Identitas diambil dari sesi, jadi pemanggil cukup menyebut aksi dan ringkasannya.
// Kegagalan pencatatan TIDAK boleh menggagalkan tindakan aslinya: cukup dicatat ke log galat.
function catat_aksi($conn, $aksi, $ringkasan = '', $petugas_id = null, $petugas_nama = null) {
    try {
        pastikan_tabel_admin_logs($conn);
        $id = $petugas_id ?? ($_SESSION['petugas_id'] ?? null);
        $id = $id === null ? null : (int)$id;
        $nama = mb_substr((string)($petugas_nama ?? ($_SESSION['petugas_nama'] ?? '')), 0, 100);
        $peran = mb_substr((string)($_SESSION['petugas_peran'] ?? ''), 0, 20);
        $aksi = mb_substr((string)$aksi, 0, 50);
        $ringkasan = mb_substr(trim((string)$ringkasan), 0, 255);
        $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $stmt = $conn->prepare('INSERT INTO admin_logs (petugas_id, petugas_nama, peran, aksi, ringkasan, ip) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssss', $id, $nama, $peran, $aksi, $ringkasan, $ip);
        $stmt->execute();
        return true;
    } catch (Throwable $e) {
        log_error('Gagal mencatat jejak audit (' . $aksi . '): ' . $e->getMessage());
        return false;
    }
}

function label_aksi($aksi) {
    return AKSI_AUDIT[$aksi] ?? $aksi;
}

// ---------- Riwayat pindah blok & masa penyesuaian Mapenaling ----------

function pastikan_tabel_riwayat_blok($conn) {
    if (skema_terbaru($conn)) return;
    $conn->query("CREATE TABLE IF NOT EXISTS riwayat_blok (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wbp_id INT NOT NULL,
        blok_lama VARCHAR(50) NOT NULL DEFAULT '',
        blok_baru VARCHAR(50) NOT NULL DEFAULT '',
        tanggal DATE NOT NULL,
        catatan VARCHAR(255) NOT NULL DEFAULT '',
        dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (wbp_id) REFERENCES wbp(id) ON DELETE CASCADE,
        INDEX idx_tanggal (tanggal)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function blok_adaptasi($blok) {
    return stripos(trim((string)$blok), BLOK_ADAPTASI) === 0;
}

// WBP baru pindahan di kamar Mapenaling tidak dapat dikunjungi selama MASA_ADAPTASI_HARI (memakai tabel sanksi).
function terapkan_masa_adaptasi($conn, $wbp_id, $mulai, $petugas) {
    $selesai = date('Y-m-d', strtotime($mulai . ' +' . (MASA_ADAPTASI_HARI - 1) . ' days'));
    $alasan = ALASAN_ADAPTASI;
    $stmt = $conn->prepare('SELECT id FROM sanksi_wbp WHERE wbp_id = ? AND alasan = ? AND tanggal_mulai = ?');
    $stmt->bind_param('iss', $wbp_id, $alasan, $mulai);
    $stmt->execute();
    if ($stmt->get_result()->num_rows) return false;
    $stmt = $conn->prepare('INSERT INTO sanksi_wbp (wbp_id, alasan, tanggal_mulai, tanggal_selesai, dicatat_oleh) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('issss', $wbp_id, $alasan, $mulai, $selesai, $petugas);
    $stmt->execute();
    return true;
}

// Tabel riwayat_blok dan sanksi_wbp harus sudah ada (buat sebelum transaksi: CREATE TABLE memicu commit).
// Mengembalikan true jika masa penyesuaian Mapenaling ikut diberlakukan.
function catat_perubahan_blok($conn, $wbp_id, $blok_lama, $blok_baru, $tanggal, $petugas, $catatan = '', $adaptasi = true) {
    $stmt = $conn->prepare('INSERT INTO riwayat_blok (wbp_id, blok_lama, blok_baru, tanggal, catatan, dicatat_oleh) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('isssss', $wbp_id, $blok_lama, $blok_baru, $tanggal, $catatan, $petugas);
    $stmt->execute();
    return $adaptasi && blok_adaptasi($blok_baru) && !blok_adaptasi($blok_lama)
        && terapkan_masa_adaptasi($conn, $wbp_id, $tanggal, $petugas);
}

// Hasil: ['dipindah' => n, 'sama' => n, 'adaptasi' => n]
function pindah_blok($conn, array $ids, $blok_baru, $tanggal, $petugas, $catatan = '', $adaptasi = true) {
    pastikan_tabel_riwayat_blok($conn);
    pastikan_tabel_sanksi($conn);
    $hasil = ['dipindah' => 0, 'sama' => 0, 'adaptasi' => 0];
    $ambil = $conn->prepare('SELECT blok FROM wbp WHERE id = ?');
    $ubah = $conn->prepare('UPDATE wbp SET blok = ? WHERE id = ?');
    foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
        $ambil->bind_param('i', $id);
        $ambil->execute();
        $baris = $ambil->get_result()->fetch_row();
        if (!$baris) continue;
        if (strcasecmp($baris[0], $blok_baru) === 0) {
            $hasil['sama']++;
            continue;
        }
        $ubah->bind_param('si', $blok_baru, $id);
        $ubah->execute();
        $hasil['dipindah']++;
        if (catat_perubahan_blok($conn, $id, $baris[0], $blok_baru, $tanggal, $petugas, $catatan, $adaptasi)) {
            $hasil['adaptasi']++;
        }
    }
    return $hasil;
}

// ---------- Check-in antrian ----------

// Kolom check-in dan foto_file ditambahkan ke tabel pendaftaran pada database yang sudah berjalan.
// Jangan dipanggil di dalam transaksi (ALTER TABLE memicu commit).
function pastikan_kolom_pendaftaran($conn) {
    if (skema_terbaru($conn)) return;
    static $sudah = false;
    if ($sudah) return;
    if ($conn->query("SHOW COLUMNS FROM pendaftaran LIKE 'foto_file'")->num_rows === 0) {
        $conn->query("ALTER TABLE pendaftaran ADD foto_file VARCHAR(64) NOT NULL DEFAULT '' AFTER dokumen_file");
    }
    if ($conn->query("SHOW COLUMNS FROM pendaftaran LIKE 'status_checkin'")->num_rows === 0) {
        $conn->query("ALTER TABLE pendaftaran
            ADD status_checkin ENUM('Menunggu', 'Disetujui', 'Ditolak') NULL,
            ADD nomor_antrian SMALLINT NULL,
            ADD waktu_checkin DATETIME NULL,
            ADD waktu_putusan DATETIME NULL,
            ADD alasan_tolak VARCHAR(255) NOT NULL DEFAULT '',
            ADD petugas_checkin VARCHAR(100) NOT NULL DEFAULT '',
            ADD INDEX idx_antrian (tanggal_kunjungan, nomor_antrian)");
    }
    $conn->query("CREATE TABLE IF NOT EXISTS pin_loket_gagal (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_waktu (ip, waktu)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS checkin_gagal (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_waktu (ip, waktu)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $sudah = true;
}

function batas_checkin($tanggal, $sesi) {
    return strtotime($tanggal . ' ' . SESI_KUNJUNGAN[$sesi]['selesai']) - CHECKIN_BATAS_MENIT * 60;
}

function samarkan_nama($nama) {
    $kata = preg_split('/\s+/', trim($nama));
    return implode(' ', array_map(fn($k) => mb_substr($k, 0, 1) . str_repeat('*', min(4, max(1, mb_strlen($k) - 1))), $kata));
}

function checkin_terblokir($conn) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM checkin_gagal WHERE ip = ? AND waktu > (NOW() - INTERVAL 10 MINUTE)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0] >= 20;
}

function catat_checkin_gagal($conn) {
    $stmt = $conn->prepare('INSERT INTO checkin_gagal (ip) VALUES (?)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    $conn->query('DELETE FROM checkin_gagal WHERE waktu < (NOW() - INTERVAL 1 DAY)');
}

// Nomor antrian per sesi: sesi 1 mulai 1, sesi 2 mulai 11, sesi 3 mulai 21, dst (blok sebesar KUOTA_PER_SESI).
// Jika satu blok penuh (mis. layanan lain di sesi yang sama), lanjut ke nomor kosong berikutnya agar tidak kembar pada hari itu.
function nomor_antrian_berikutnya($conn, $tanggal, $sesi) {
    $awal = ($sesi - 1) * KUOTA_PER_SESI + 1;
    $stmt = $conn->prepare('SELECT nomor_antrian FROM pendaftaran WHERE tanggal_kunjungan = ? AND nomor_antrian IS NOT NULL');
    $stmt->bind_param('s', $tanggal);
    $stmt->execute();
    $dipakai = array_flip(array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'nomor_antrian')));
    $stmt = $conn->prepare('SELECT COALESCE(MAX(nomor_antrian), 0) FROM pendaftaran WHERE tanggal_kunjungan = ? AND sesi = ?');
    $stmt->bind_param('si', $tanggal, $sesi);
    $stmt->execute();
    $nomor = max($awal, (int)$stmt->get_result()->fetch_row()[0] + 1);
    while (isset($dipakai[$nomor])) {
        $nomor++;
    }
    return $nomor;
}

// Diberikan sesuai urutan persetujuan di dalam sesinya. null = sudah diputuskan petugas lain.
function setujui_checkin($conn, $pendaftaran_id, $petugas) {
    $lock = (int)$conn->query("SELECT GET_LOCK('lapas_antrian', 10)")->fetch_row()[0] === 1;
    if (!$lock) return null;
    try {
        $stmt = $conn->prepare("SELECT tanggal_kunjungan, sesi, kode_booking FROM pendaftaran WHERE id = ? AND status_checkin = 'Menunggu'");
        $stmt->bind_param('i', $pendaftaran_id);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_row();
        if (!$baris) return null;
        $nomor = nomor_antrian_berikutnya($conn, $baris[0], (int)$baris[1]);
        $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Disetujui', nomor_antrian = ?, waktu_putusan = NOW(), petugas_checkin = ? WHERE id = ? AND status_checkin = 'Menunggu'");
        $stmt->bind_param('isi', $nomor, $petugas, $pendaftaran_id);
        $stmt->execute();
        if (!$stmt->affected_rows) return null;
        // Dicatat di sini, bukan di pemanggil, agar keputusan dari panel admin maupun mode loket kiosk sama-sama terekam.
        catat_aksi($conn, 'pendaftaran_terima', $baris[2] . ' - antrian nomor ' . $nomor, null, $petugas);
        return $nomor;
    } finally {
        $conn->query("SELECT RELEASE_LOCK('lapas_antrian')");
    }
}

// ---------- Mode petugas di layar check-in (PIN loket, tanpa login panel admin) ----------

const LOKET_IDLE_DETIK = 900;

// Petugas yang login panel, atau sesi kiosk yang sudah membuka mode petugas dengan PIN dan belum kedaluwarsa.
function loket_aktif($perpanjang = true) {
    if (petugas_login()) return true;
    if (($_SESSION['loket_sampai'] ?? 0) <= time()) return false;
    if ($perpanjang) $_SESSION['loket_sampai'] = time() + LOKET_IDLE_DETIK;
    return true;
}

function pin_loket_diatur($conn) {
    pastikan_tabel_pengaturan($conn);
    return (bool)$conn->query("SELECT 1 FROM pengaturan WHERE kunci = 'pin_loket'")->num_rows;
}

function simpan_pin_loket($conn, $pin) {
    pastikan_tabel_pengaturan($conn);
    $hash = password_hash($pin, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('pin_loket', ?)");
    $stmt->bind_param('s', $hash);
    $stmt->execute();
}

function pin_loket_benar($conn, $pin) {
    $hash = $conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'pin_loket'")->fetch_row()[0] ?? '';
    return $hash !== '' && password_verify($pin, $hash);
}

function pin_terblokir($conn) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM pin_loket_gagal WHERE ip = ? AND waktu > (NOW() - INTERVAL 10 MINUTE)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0] >= 5;
}

function catat_pin_gagal($conn) {
    $stmt = $conn->prepare('INSERT INTO pin_loket_gagal (ip) VALUES (?)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    $conn->query('DELETE FROM pin_loket_gagal WHERE waktu < (NOW() - INTERVAL 1 DAY)');
}

function tolak_checkin($conn, $pendaftaran_id, $alasan, $petugas) {
    $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Ditolak', alasan_tolak = ?, waktu_putusan = NOW(), petugas_checkin = ? WHERE id = ? AND status_checkin = 'Menunggu'");
    $stmt->bind_param('ssi', $alasan, $petugas, $pendaftaran_id);
    $stmt->execute();
    if (!$stmt->affected_rows) return false;
    // Penolakan adalah keputusan yang paling mungkin diadukan, jadi alasannya ikut disimpan di jejak audit.
    $kode = '';
    $cari = $conn->prepare('SELECT kode_booking FROM pendaftaran WHERE id = ?');
    $cari->bind_param('i', $pendaftaran_id);
    $cari->execute();
    if ($b = $cari->get_result()->fetch_row()) $kode = $b[0];
    catat_aksi($conn, 'pendaftaran_tolak', $kode . ' - alasan: ' . $alasan, null, $petugas);
    return true;
}

// Hal yang perlu diperhatikan petugas sebelum menyetujui: status WBP dan sanksi pada tanggal kunjungan.
function peringatan_kunjungan($conn, $wbp_id, $nama_wbp, $status, $alasan_status, $tanggal) {
    $hasil = [];
    if ($status !== 'Tersedia') {
        $hasil[] = 'WBP berstatus ' . $status . ($alasan_status ? ': ' . $alasan_status : '') . '.';
    }
    if ($s = sanksi_pada(sanksi_wbp($conn, (int)$wbp_id, $tanggal, $tanggal), $tanggal)) {
        $hasil[] = pesan_sanksi($nama_wbp, $s);
    }
    return $hasil;
}

// ---------- Berkas upload & dokumen pendukung ----------

function hapus_berkas_upload($nama) {
    if (preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', (string)$nama) && is_file(UPLOAD_DIR . $nama)) {
        @unlink(UPLOAD_DIR . $nama);
    }
}

// Menerima 2026-11-30, 30/11/2026, atau 30-11-2026; null jika tidak valid.
function tanggal_csv($teks) {
    $teks = trim((string)$teks);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $teks, $m)) [$t, $b, $h] = [$m[1], $m[2], $m[3]];
    elseif (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $teks, $m)) [$h, $b, $t] = [$m[1], $m[2], $m[3]];
    else return null;
    return checkdate((int)$b, (int)$h, (int)$t) ? sprintf('%04d-%02d-%02d', $t, $b, $h) : null;
}

// ---------- Blokir pengunjung (berdasarkan nomor identitas / NIK) ----------

function normalisasi_nomor_identitas($teks) {
    return strtoupper(preg_replace('/\s+/', '', (string)$teks));
}

function samarkan_nomor($nomor) {
    return str_repeat('*', max(0, strlen($nomor) - 4)) . substr($nomor, -4);
}

// Membuat tabel bila belum ada. Jangan dipanggil di dalam transaksi (CREATE TABLE memicu commit).
function pastikan_tabel_blokir($conn) {
    if (skema_terbaru($conn)) return;
    static $sudah = false;
    if ($sudah) return;
    $conn->query("CREATE TABLE IF NOT EXISTS blokir_pengunjung (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_identitas VARCHAR(30) NOT NULL,
        nama VARCHAR(100) NOT NULL DEFAULT '',
        alasan VARCHAR(255) NOT NULL,
        tanggal_mulai DATE NOT NULL,
        tanggal_selesai DATE NULL,
        dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_nomor (nomor_identitas)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS lookup_blokir_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_waktu (ip, waktu)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $sudah = true;
}

// Blokir yang beririsan dengan rentang tanggal (tanggal_selesai NULL = tanpa batas waktu).
function blokir_pengunjung($conn, array $nomor, $awal, $akhir) {
    $nomor = array_values(array_unique(array_filter(array_map('normalisasi_nomor_identitas', $nomor))));
    if (!$nomor) return [];
    pastikan_tabel_blokir($conn);
    $in = implode(',', array_fill(0, count($nomor), '?'));
    $stmt = $conn->prepare("SELECT * FROM blokir_pengunjung WHERE nomor_identitas IN ($in) AND tanggal_mulai <= ? AND (tanggal_selesai IS NULL OR tanggal_selesai >= ?) ORDER BY tanggal_mulai");
    $param = array_merge($nomor, [$akhir, $awal]);
    $stmt->bind_param(str_repeat('s', count($param)), ...$param);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function pesan_blokir(array $b) {
    $periode = $b['tanggal_selesai'] === null
        ? 'sejak ' . tanggal_indo($b['tanggal_mulai']) . ' tanpa batas waktu'
        : 'dari ' . tanggal_indo($b['tanggal_mulai']) . ' sampai ' . tanggal_indo($b['tanggal_selesai']);
    return 'Nomor identitas ' . samarkan_nomor($b['nomor_identitas']) . ' sedang diblokir ' . $periode . ' dikarenakan ' . $b['alasan'] . '.';
}

function saran_blokir(array $b) {
    return $b['tanggal_selesai'] === null
        ? 'Pendaftaran tidak dapat dilakukan.'
        : 'Pendaftaran baru dapat dilakukan untuk tanggal setelah ' . tanggal_indo($b['tanggal_selesai']) . '.';
}

// $peta: [nomor identitas => label orang]. Hasil: daftar peringatan untuk petugas.
function peringatan_blokir($conn, array $peta, $tanggal) {
    $label = [];
    foreach ($peta as $nomor => $nama) {
        $label[normalisasi_nomor_identitas($nomor)] = $nama;
    }
    $hasil = [];
    foreach (blokir_pengunjung($conn, array_keys($label), $tanggal, $tanggal) as $b) {
        $hasil[] = 'PENGUNJUNG DIBLOKIR: ' . $label[$b['nomor_identitas']] . '. ' . pesan_blokir($b);
    }
    return $hasil;
}

function lookup_blokir_dibatasi($conn) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM lookup_blokir_log WHERE ip = ? AND waktu > (NOW() - INTERVAL 10 MINUTE)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0] >= 40;
}

function catat_lookup_blokir($conn) {
    $stmt = $conn->prepare('INSERT INTO lookup_blokir_log (ip) VALUES (?)');
    $stmt->bind_param('s', $_SERVER['REMOTE_ADDR']);
    $stmt->execute();
    $conn->query('DELETE FROM lookup_blokir_log WHERE waktu < (NOW() - INTERVAL 1 DAY)');
}

// ---------- WhatsApp via Fonnte (pengaturan; pengiriman otomatis belum disambungkan ke alur pendaftaran) ----------

const PLACEHOLDER_WA = [
    '{nama}' => 'Nama pengunjung utama',
    '{kode}' => 'Kode booking',
    '{tanggal}' => 'Tanggal kunjungan',
    '{sesi}' => 'Sesi dan jam kunjungan',
    '{wbp}' => 'Nama WBP yang dikunjungi',
    '{nomor_antrian}' => 'Nomor antrian (setelah check-in)',
    '{alasan}' => 'Alasan (penolakan / penutupan / sanksi)',
    '{tautan_cek}' => 'Tautan Cek & Cetak Bukti',
];

const PESAN_WA = [
    'pendaftaran' => ['Pendaftaran berhasil', "Halo {nama}, pendaftaran kunjungan Anda ke Lapas Kelas IIA Subang berhasil.\n\nKode booking: {kode}\nWBP: {wbp}\nTanggal: {tanggal}\nSesi: {sesi}\n\nHadir 15 menit sebelum sesi dan bawa kartu identitas asli seluruh rombongan. Bukti dapat dicetak ulang di {tautan_cek}.\n\nLayanan ini gratis. Laporkan setiap pungutan kepada petugas."],
    'pengingat' => ['Pengingat H-1', "Halo {nama}, mengingatkan kunjungan Anda ke Lapas Kelas IIA Subang besok.\n\nKode booking: {kode}\nTanggal: {tanggal}\nSesi: {sesi}\n\nMohon hadir 15 menit sebelum sesi dan membawa kartu identitas asli."],
    'jadwal_ditutup' => ['Jadwal ditutup / dibatalkan', "Halo {nama}, mohon maaf, kunjungan Anda dengan kode {kode} pada {tanggal} ({sesi}) tidak dapat dilaksanakan dikarenakan {alasan}.\n\nSilakan mendaftar kembali untuk jadwal lain di {tautan_cek}."],
    'sanksi_wbp' => ['WBP tidak dapat dikunjungi (sanksi)', "Halo {nama}, kunjungan Anda dengan kode {kode} pada {tanggal} tidak dapat dilaksanakan. A.n {wbp} sedang menjalani sanksi dikarenakan {alasan}.\n\nSilakan mendaftar kembali setelah masa sanksi berakhir."],
    'checkin_disetujui' => ['Check-in disetujui', "Halo {nama}, check-in Anda disetujui.\n\nNomor antrian: {nomor_antrian}\nSesi: {sesi}\n\nMohon menunggu hingga nomor Anda dipanggil petugas."],
    'checkin_ditolak' => ['Check-in ditolak', "Halo {nama}, check-in Anda dengan kode {kode} belum dapat diproses dikarenakan {alasan}.\n\nSilakan menghubungi petugas loket untuk bantuan."],
];

// Isi pesan yang sedang dipakai: hasil suntingan Super Admin, atau teks bawaan bila belum diubah/dikosongkan.
function pesan_wa($kunci) {
    global $conn;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach ($conn->query("SELECT kunci, nilai FROM pengaturan WHERE kunci LIKE 'wa:%'") as $row) {
                $cache[substr($row['kunci'], 3)] = $row['nilai'];
            }
        } catch (mysqli_sql_exception $e) {
            // Tabel pengaturan belum dibuat: pakai teks bawaan.
        }
    }
    return trim($cache[$kunci] ?? '') !== '' ? $cache[$kunci] : PESAN_WA[$kunci][1];
}

function simpan_pesan_wa($conn, $kunci, $teks) {
    pastikan_tabel_pengaturan($conn);
    $k = 'wa:' . $kunci;
    $stmt = $conn->prepare('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)');
    $stmt->bind_param('ss', $k, $teks);
    $stmt->execute();
}

function reset_pesan_wa($conn, $kunci) {
    pastikan_tabel_pengaturan($conn);
    $k = 'wa:' . $kunci;
    $stmt = $conn->prepare('DELETE FROM pengaturan WHERE kunci = ?');
    $stmt->bind_param('s', $k);
    $stmt->execute();
}

function isi_pesan_wa($teks, array $data) {
    return strtr($teks, $data);
}

function contoh_data_wa() {
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return [
        '{nama}' => 'Dewi Lestari',
        '{kode}' => 'LAP-20261107-00001',
        '{tanggal}' => 'Sabtu, 7 November 2026',
        '{sesi}' => 'Sesi 1 (08.00 - 08.45 WIB)',
        '{wbp}' => 'Ahmad Fauzi bin Dedi',
        '{nomor_antrian}' => '5',
        '{alasan}' => 'contoh alasan',
        '{tautan_cek}' => $skema . '://' . ($_SERVER['HTTP_HOST'] ?? 'situs-anda') . '/cek.php',
    ];
}

function fonnte_token($conn) {
    pastikan_tabel_pengaturan($conn);
    return (string)($conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'fonnte_token'")->fetch_row()[0] ?? '');
}

function simpan_fonnte_token($conn, $token) {
    pastikan_tabel_pengaturan($conn);
    $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('fonnte_token', ?)");
    $stmt->bind_param('s', $token);
    $stmt->execute();
}

function hapus_fonnte_token($conn) {
    pastikan_tabel_pengaturan($conn);
    $conn->query("DELETE FROM pengaturan WHERE kunci = 'fonnte_token'");
}

function samarkan_token($token) {
    return str_repeat('•', min(12, max(0, strlen($token) - 4))) . substr($token, -4);
}

// Mengirim satu pesan lewat Fonnte. Hasil: ['ok' => bool, 'keterangan' => string].
function fonnte_kirim($token, $nomor, $pesan) {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'keterangan' => 'Ekstensi cURL tidak tersedia di server ini.'];
    }
    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['target' => $nomor, 'message' => $pesan, 'countryCode' => '62'],
        CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
    ]);
    $respons = curl_exec($ch);
    $galat = curl_error($ch);
    $kode_http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($respons === false) {
        return ['ok' => false, 'keterangan' => 'Tidak dapat menghubungi Fonnte: ' . $galat];
    }
    $json = json_decode($respons, true);
    if (is_array($json) && ($json['status'] ?? false) === true) {
        return ['ok' => true, 'keterangan' => 'Fonnte menerima pesan.'];
    }
    $alasan = is_array($json) ? (string)($json['reason'] ?? $json['detail'] ?? '') : '';
    return ['ok' => false, 'keterangan' => 'Fonnte menolak permintaan (HTTP ' . $kode_http . ')' . ($alasan !== '' ? ': ' . $alasan : '.')];
}

// Sesi kiosk hanya mengenali kode yang sedang di-check-in; bukti pendaftaran tetap butuh akses biasa.
function boleh_lihat_bukti_checkin($kode) {
    return boleh_lihat_bukti($kode) || loket_aktif(false) || (($_SESSION['checkin_kode'] ?? '') === $kode);
}

// Membaca CSV unggahan menjadi [nomor baris => [kolom => nilai]]; berhenti dengan pesan jika berkas/header salah.
function baca_csv_unggahan(array $wajib, $kembali) {
    $file = $_FILES['csv']['tmp_name'] ?? '';
    if (!$file || !is_uploaded_file($file)) {
        flash('Pilih file CSV terlebih dahulu.', 'gagal');
        redirect($kembali);
    }
    $isi = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($file));
    if (!mb_check_encoding($isi, 'UTF-8')) {
        $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
    }
    $baris = preg_split('/\r\n|\r|\n/', $isi);
    $pemisah = substr_count($baris[0] ?? '', ';') > substr_count($baris[0] ?? '', ',') ? ';' : ',';
    $header = array_map(fn($h) => strtolower(trim($h)), str_getcsv(array_shift($baris), $pemisah));
    $hilang = array_diff($wajib, $header);
    if ($hilang) {
        flash('Header CSV harus memuat kolom: ' . implode(', ', $wajib) . '. Kolom hilang: ' . implode(', ', $hilang), 'gagal');
        redirect($kembali);
    }
    $data = [];
    foreach ($baris as $i => $teks) {
        if (trim($teks) === '') continue;
        $kolom = str_getcsv($teks, $pemisah);
        foreach ($header as $k => $nama) {
            $data[$i + 2][$nama] = $kolom[$k] ?? '';
        }
    }
    return $data;
}

// ---------- Saklar per jenis pesan WhatsApp & hitungan kuota pesan ----------

function pastikan_tabel_wa_kuota_log($conn) {
    if (skema_terbaru($conn)) return;
    $conn->query("CREATE TABLE IF NOT EXISTS wa_kuota_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        perubahan INT NOT NULL,
        saldo_akhir INT NOT NULL,
        catatan VARCHAR(150) NOT NULL DEFAULT '',
        oleh VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Saklar "kirim otomatis" per jenis pesan. Bawaan MATI agar tidak ada pesan terkirim (dan token terpakai) tanpa disengaja.
function wa_aktif($kunci) {
    global $conn;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach ($conn->query("SELECT kunci, nilai FROM pengaturan WHERE kunci LIKE 'wa_aktif:%'") as $row) {
                $cache[substr($row['kunci'], 9)] = $row['nilai'] === '1';
            }
        } catch (mysqli_sql_exception $e) {
            // Tabel pengaturan belum dibuat: semua saklar mati.
        }
    }
    return $cache[$kunci] ?? false;
}

function simpan_wa_aktif($conn, $kunci, $aktif) {
    pastikan_tabel_pengaturan($conn);
    $k = 'wa_aktif:' . $kunci;
    $nilai = $aktif ? '1' : '0';
    $stmt = $conn->prepare('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)');
    $stmt->bind_param('ss', $k, $nilai);
    $stmt->execute();
}

function jumlah_wa_aktif($conn) {
    return (int)$conn->query("SELECT COUNT(*) FROM pengaturan WHERE kunci LIKE 'wa_aktif:%' AND nilai = '1'")->fetch_row()[0];
}

// Sisa kuota pesan menurut hitungan manual Super Admin. null = belum mulai dilacak.
function kuota_wa($conn) {
    $nilai = $conn->query("SELECT nilai FROM pengaturan WHERE kunci = 'wa_kuota'")->fetch_row()[0] ?? null;
    return $nilai === null ? null : (int)$nilai;
}

// Mengubah sisa kuota secara atomik dan mencatatnya di riwayat. Hasil: [bool ok, string pesan, int saldo].
function ubah_kuota_wa($conn, $selisih, $catatan, $oleh) {
    $kunci = (int)$conn->query("SELECT GET_LOCK('lapas_wa_kuota', 5)")->fetch_row()[0] === 1;
    if (!$kunci) return [false, 'Server sedang sibuk. Coba lagi sebentar.', (int)kuota_wa($conn)];
    try {
        $saldo = kuota_wa($conn) ?? 0;
        $baru = $saldo + $selisih;
        if ($baru < 0) {
            return [false, "Sisa kuota hanya $saldo, tidak bisa dikurangi " . abs($selisih) . '.', $saldo];
        }
        $stmt = $conn->prepare("REPLACE INTO pengaturan (kunci, nilai) VALUES ('wa_kuota', ?)");
        $teks = (string)$baru;
        $stmt->bind_param('s', $teks);
        $stmt->execute();
        $stmt = $conn->prepare('INSERT INTO wa_kuota_log (perubahan, saldo_akhir, catatan, oleh) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiss', $selisih, $baru, $catatan, $oleh);
        $stmt->execute();
        return [true, 'OK', $baru];
    } finally {
        $conn->query("SELECT RELEASE_LOCK('lapas_wa_kuota')");
    }
}

// Apakah satu jenis pesan boleh dikirim sekarang. Hasil: [bool siap, string keterangan]. Dipakai juga oleh pengirim otomatis nanti.
function status_kirim_wa($conn, $kunci) {
    if (fonnte_token($conn) === '') return [false, 'API key belum diatur'];
    if (!wa_aktif($kunci)) return [false, 'Nonaktif'];
    $kuota = kuota_wa($conn);
    if ($kuota !== null && $kuota <= 0) return [false, 'Kuota habis'];
    return [true, 'Siap dikirim'];
}
