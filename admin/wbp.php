<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('wbp');

const KOLOM_CSV = ['nama_wbp', 'bin_binti', 'kategori', 'blok', 'status', 'alasan_status'];
const PER_HALAMAN_WBP = 50;

if (isset($_GET['template_kategori'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template-ubah-kategori.csv"');
    echo "\xEF\xBB\xBFnama_wbp;bin_binti;kategori\n";
    echo "Ahmad Fauzi;bin Dedi;Narapidana\n";
    echo "Siti Aminah;binti Subur;Narapidana\n";
    exit;
}

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template-data-wbp.csv"');
    echo "\xEF\xBB\xBF" . implode(';', KOLOM_CSV) . "\n";
    echo "Ahmad Fauzi;bin Dedi;Narapidana;Bima K-04;Tersedia;\n";
    echo "Siti Aminah;binti Subur;Tahanan;Srikandi A-01;Isolasi;perawatan di poliklinik\n";
    exit;
}

function cocokkan_pilihan($nilai, array $pilihan) {
    foreach ($pilihan as $p) {
        if (strcasecmp(trim((string)$nilai), $p) === 0) return $p;
    }
    return null;
}

function cari_wbp($conn, $nama, $bin) {
    $stmt = $conn->prepare('SELECT id, blok FROM wbp WHERE nama_wbp = ? AND bin_binti = ?');
    $stmt->bind_param('ss', $nama, $bin);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

// Membaca CSV unggahan menjadi [nomor baris => [kolom => nilai]]; berhenti dengan pesan jika berkas/header salah.
function baca_csv_unggahan(array $wajib) {
    $file = $_FILES['csv']['tmp_name'] ?? '';
    if (!$file || !is_uploaded_file($file)) {
        flash('Pilih file CSV terlebih dahulu.', 'gagal');
        redirect('wbp.php');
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
        redirect('wbp.php');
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

function validasi_wbp(array $d) {
    $data = [
        'nama_wbp' => preg_replace('/\s+/', ' ', trim($d['nama_wbp'] ?? '')),
        'bin_binti' => preg_replace('/\s+/', ' ', trim($d['bin_binti'] ?? '')),
        'kategori' => cocokkan_pilihan($d['kategori'] ?? '', KATEGORI_WBP),
        'blok' => trim($d['blok'] ?? ''),
        'status' => cocokkan_pilihan(($d['status'] ?? '') === '' ? 'Tersedia' : $d['status'], STATUS_WBP),
        'alasan_status' => trim($d['alasan_status'] ?? ''),
    ];
    if (mb_strlen($data['nama_wbp']) < 3 || mb_strlen($data['nama_wbp']) > 150) return [null, 'nama WBP kosong/terlalu pendek'];
    if (!$data['kategori']) return [null, 'kategori harus Narapidana atau Tahanan'];
    if (!$data['status']) return [null, 'status harus Tersedia, Isolasi, atau Tidak Tersedia'];
    if ($data['status'] === 'Tersedia') $data['alasan_status'] = '';
    return [$data, null];
}

function simpan_wbp($conn, array $d) {
    $stmt = $conn->prepare('INSERT INTO wbp (nama_wbp, bin_binti, kategori, blok, status, alasan_status) VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE kategori = VALUES(kategori), blok = VALUES(blok), status = VALUES(status), alasan_status = VALUES(alasan_status)');
    $stmt->bind_param('ssssss', $d['nama_wbp'], $d['bin_binti'], $d['kategori'], $d['blok'], $d['status'], $d['alasan_status']);
    $stmt->execute();
    return $stmt->affected_rows; // 1 = baru, 2 = diperbarui, 0 = tidak berubah
}

// Filter dibaca dari GET (daftar) atau dari POST berawalan f_ (edit massal "semua hasil filter").
function baca_filter(array $sumber, $awalan = '') {
    return [
        'q' => trim((string)($sumber[$awalan . 'q'] ?? '')),
        'blok' => trim((string)($sumber[$awalan . 'blok'] ?? '')),
        'kategori' => cocokkan_pilihan($sumber[$awalan . 'kategori'] ?? '', KATEGORI_WBP),
        'status' => cocokkan_pilihan($sumber[$awalan . 'status'] ?? '', STATUS_WBP),
    ];
}

function sql_filter(array $f) {
    $syarat = [];
    $types = '';
    $params = [];
    if ($f['q'] !== '') {
        $pola = '%' . addcslashes($f['q'], '%_\\') . '%';
        $syarat[] = '(nama_wbp LIKE ? OR bin_binti LIKE ?)';
        $types .= 'ss';
        array_push($params, $pola, $pola);
    }
    if ($f['blok'] !== '') {
        $syarat[] = 'blok LIKE ?';
        $types .= 's';
        $params[] = addcslashes($f['blok'], '%_\\') . '%';
    }
    foreach (['kategori', 'status'] as $kolom) {
        if ($f[$kolom]) {
            $syarat[] = "$kolom = ?";
            $types .= 's';
            $params[] = $f[$kolom];
        }
    }
    return [$syarat ? 'WHERE ' . implode(' AND ', $syarat) : '', $types, $params];
}

function url_wbp(array $f, array $tambahan = []) {
    $q = array_filter(array_merge($f, $tambahan), fn($v) => $v !== null && $v !== '');
    return 'wbp.php' . ($q ? '?' . http_build_query($q) : '');
}

function hapus_wbp($conn, array $ids) {
    // WBP yang sudah punya pendaftaran tidak dihapus agar riwayat kunjungan dan bukti A5 tetap utuh.
    $cek = $conn->prepare('SELECT nama_wbp, bin_binti, (SELECT COUNT(*) FROM pendaftaran WHERE wbp_id = wbp.id) AS jumlah FROM wbp WHERE id = ?');
    $hapus = $conn->prepare('DELETE FROM wbp WHERE id = ?');
    $terhapus = $ditolak = [];
    foreach ($ids as $id) {
        $cek->bind_param('i', $id);
        $cek->execute();
        $w = $cek->get_result()->fetch_assoc();
        if (!$w) continue;
        $nama = trim($w['nama_wbp'] . ' ' . $w['bin_binti']);
        if ((int)$w['jumlah'] > 0) {
            $ditolak[] = "$nama ({$w['jumlah']} pendaftaran)";
            continue;
        }
        $hapus->bind_param('i', $id);
        $hapus->execute();
        $terhapus[] = $nama;
    }
    $pesan = $terhapus ? count($terhapus) . ' WBP dihapus' . (count($terhapus) <= 20 ? ': ' . implode(', ', $terhapus) : '') . '.' : '';
    if ($ditolak) {
        $pesan .= ($pesan ? "\n" : '') . count($ditolak) . ' WBP tidak dihapus karena sudah punya riwayat pendaftaran'
            . (count($ditolak) <= 20 ? ': ' . implode(', ', $ditolak) : '')
            . '. Jika WBP sudah bebas atau dipindah, ubah statusnya menjadi "Tidak Tersedia".';
    }
    return [$pesan, $ditolak ? 'gagal' : 'sukses'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    pastikan_tabel_riwayat_blok($conn);
    pastikan_tabel_sanksi($conn);
    $petugas = $_SESSION['petugas_nama'] ?? '';
    $aksi = $_POST['aksi'] ?? '';
    $kembali = $_POST['kembali'] ?? '';
    if (!preg_match('/^wbp\.php(\?[^\r\n]*)?$/', $kembali)) {
        $kembali = 'wbp.php';
    }

    if ($aksi === 'csv') {
        $file = $_FILES['csv']['tmp_name'] ?? '';
        if (!$file || !is_uploaded_file($file)) {
            flash('Pilih file CSV terlebih dahulu.', 'gagal');
            redirect('wbp.php');
        }
        $isi = file_get_contents($file);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        $baris = preg_split('/\r\n|\r|\n/', $isi);
        $pemisah = substr_count($baris[0] ?? '', ';') > substr_count($baris[0] ?? '', ',') ? ';' : ',';
        $header = array_map(fn($h) => strtolower(trim($h)), str_getcsv(array_shift($baris), $pemisah));
        $hilang = array_diff(['nama_wbp', 'kategori'], $header);
        if ($hilang) {
            flash('Header CSV harus memuat kolom: ' . implode(', ', KOLOM_CSV) . '. Kolom hilang: ' . implode(', ', $hilang), 'gagal');
            redirect('wbp.php');
        }
        $baru = $ubah = $sama = $adaptasi = 0;
        $salah = [];
        $conn->begin_transaction();
        foreach ($baris as $i => $teks) {
            if (trim($teks) === '') continue;
            $kolom = str_getcsv($teks, $pemisah);
            $data = [];
            foreach ($header as $k => $nama) {
                $data[$nama] = $kolom[$k] ?? '';
            }
            [$valid, $alasan] = validasi_wbp($data);
            if (!$valid) {
                $salah[] = 'Baris ' . ($i + 2) . ": $alasan";
                continue;
            }
            $sebelum = cari_wbp($conn, $valid['nama_wbp'], $valid['bin_binti']);
            $hasil = simpan_wbp($conn, $valid);
            $hasil === 1 ? $baru++ : ($hasil === 2 ? $ubah++ : $sama++);
            if ($valid['blok'] !== '' && (!$sebelum || strcasecmp($sebelum['blok'], $valid['blok']) !== 0)) {
                $id_wbp = $sebelum['id'] ?? cari_wbp($conn, $valid['nama_wbp'], $valid['bin_binti'])['id'];
                if (catat_perubahan_blok($conn, (int)$id_wbp, $sebelum['blok'] ?? '', $valid['blok'], date('Y-m-d'), $petugas, 'Import CSV')) $adaptasi++;
            }
        }
        $conn->commit();
        $pesan = "Import selesai: $baru WBP baru, $ubah diperbarui, $sama tidak berubah.";
        if ($adaptasi) {
            $pesan .= "\n$adaptasi WBP masuk " . BLOK_ADAPTASI . ' dan otomatis tidak dapat dikunjungi ' . MASA_ADAPTASI_HARI . ' hari (bisa dicabut di menu Sanksi WBP).';
        }
        if ($salah) {
            $pesan .= "\n" . count($salah) . " baris dilewati:\n" . implode("\n", array_slice($salah, 0, 15)) . (count($salah) > 15 ? "\n..." : '');
        }
        flash($pesan, $salah ? 'gagal' : 'sukses');
        redirect('wbp.php');
    }

    if ($aksi === 'csv_kategori') {
        $data = baca_csv_unggahan(['nama_wbp', 'kategori']);
        $diubah = [];
        $sama = 0;
        $tidak_ada = $salah = [];
        $conn->begin_transaction();
        $per_nama = $conn->prepare('SELECT id, kategori FROM wbp WHERE nama_wbp = ?');
        $per_bin = $conn->prepare('SELECT id, kategori FROM wbp WHERE nama_wbp = ? AND bin_binti = ?');
        $ubah = $conn->prepare('UPDATE wbp SET kategori = ? WHERE id = ?');
        foreach ($data as $no => $r) {
            $nama = preg_replace('/\s+/', ' ', trim($r['nama_wbp']));
            $bin = preg_replace('/\s+/', ' ', trim($r['bin_binti'] ?? ''));
            $kategori = cocokkan_pilihan($r['kategori'], KATEGORI_WBP);
            if (mb_strlen($nama) < 3 || !$kategori) {
                $salah[] = "Baris $no: nama kosong atau kategori bukan Narapidana/Tahanan";
                continue;
            }
            if ($bin !== '') {
                $per_bin->bind_param('ss', $nama, $bin);
                $per_bin->execute();
                $cocok = $per_bin->get_result()->fetch_all(MYSQLI_ASSOC);
            } else {
                $per_nama->bind_param('s', $nama);
                $per_nama->execute();
                $cocok = $per_nama->get_result()->fetch_all(MYSQLI_ASSOC);
            }
            if (!$cocok) {
                $tidak_ada[] = "Baris $no: " . trim("$nama $bin");
            } elseif (count($cocok) > 1) {
                $salah[] = "Baris $no: " . trim("$nama $bin") . ' cocok dengan ' . count($cocok) . ' WBP, isi kolom bin_binti';
            } elseif ($cocok[0]['kategori'] === $kategori) {
                $sama++;
            } else {
                $id_wbp = (int)$cocok[0]['id'];
                $ubah->bind_param('si', $kategori, $id_wbp);
                $ubah->execute();
                $diubah[$id_wbp] = $kategori;
            }
        }
        $conn->commit();

        $bentrok = 0;
        $pendaftaran = $conn->prepare('SELECT jenis_layanan, tanggal_kunjungan FROM pendaftaran WHERE wbp_id = ? AND tanggal_kunjungan >= CURDATE()');
        foreach ($diubah as $id_wbp => $kategori) {
            $pendaftaran->bind_param('i', $id_wbp);
            $pendaftaran->execute();
            foreach ($pendaftaran->get_result() as $p) {
                if (!in_array((int)date('N', strtotime($p['tanggal_kunjungan'])), hari_diizinkan($conn, $p['jenis_layanan'], $kategori), true)) $bentrok++;
            }
        }

        $pesan = 'Ubah kategori selesai: ' . count($diubah) . " WBP diperbarui, $sama sudah sesuai.";
        if ($tidak_ada) $pesan .= "\n" . count($tidak_ada) . " tidak ditemukan:\n" . implode("\n", array_slice($tidak_ada, 0, 10)) . (count($tidak_ada) > 10 ? "\n..." : '');
        if ($salah) $pesan .= "\n" . count($salah) . " baris dilewati:\n" . implode("\n", array_slice($salah, 0, 10)) . (count($salah) > 10 ? "\n..." : '');
        if ($bentrok) $pesan .= "\nPerhatian: $bentrok pendaftaran mendatang jatuh pada hari yang bukan jadwal kategori barunya. Periksa di Dashboard.";
        flash($pesan, ($tidak_ada || $salah || $bentrok) ? 'gagal' : 'sukses');
        redirect('wbp.php');
    }

    if ($aksi === 'massal') {
        if (!empty($_POST['semua_hasil'])) {
            [$where, $types, $params] = sql_filter(baca_filter($_POST, 'f_'));
            $stmt = $conn->prepare("SELECT id FROM wbp $where");
            if ($types) $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
        } else {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
        }
        if (!$ids) {
            flash('Centang WBP yang akan diubah terlebih dahulu.', 'gagal');
            redirect($kembali);
        }
        $daftar_id = implode(',', $ids);
        $n = count($ids);
        $tindakan = $_POST['tindakan'] ?? '';

        if ($tindakan === 'hapus') {
            [$pesan, $jenis] = hapus_wbp($conn, $ids);
            flash($pesan, $jenis);
        } elseif ($tindakan === 'status') {
            $status = cocokkan_pilihan($_POST['status_baru'] ?? '', STATUS_WBP);
            $alasan = $status === 'Tersedia' ? '' : trim($_POST['alasan_baru'] ?? '');
            if (!$status) {
                flash('Pilih status baru.', 'gagal');
            } elseif ($status !== 'Tersedia' && mb_strlen($alasan) < 3) {
                flash('Isi alasan untuk status ' . $status . '. Alasan ini tampil di popup pengunjung.', 'gagal');
            } else {
                $stmt = $conn->prepare("UPDATE wbp SET status = ?, alasan_status = ? WHERE id IN ($daftar_id)");
                $stmt->bind_param('ss', $status, $alasan);
                $stmt->execute();
                flash("$n WBP diubah statusnya menjadi $status" . ($alasan ? " (alasan: $alasan)" : '') . '.');
            }
        } elseif ($tindakan === 'kategori') {
            $kategori = cocokkan_pilihan($_POST['kategori_baru'] ?? '', KATEGORI_WBP);
            if (!$kategori) {
                flash('Pilih kategori baru.', 'gagal');
            } else {
                $stmt = $conn->prepare("UPDATE wbp SET kategori = ? WHERE id IN ($daftar_id)");
                $stmt->bind_param('s', $kategori);
                $stmt->execute();
                flash("$n WBP diubah kategorinya menjadi $kategori. Hari kunjungan mereka ikut menyesuaikan.");
            }
        } elseif ($tindakan === 'blok') {
            $blok = trim($_POST['blok_baru'] ?? '');
            if ($blok === '') {
                flash('Isi blok/kamar tujuan.', 'gagal');
            } else {
                $hasil = pindah_blok($conn, $ids, $blok, date('Y-m-d'), $petugas, 'Pindah massal dari Data WBP');
                $pesan = $hasil['dipindah'] . " WBP dipindahkan ke blok $blok." . ($hasil['sama'] ? ' ' . $hasil['sama'] . ' sudah berada di blok tersebut.' : '');
                if ($hasil['adaptasi']) {
                    $pesan .= "\n" . $hasil['adaptasi'] . ' WBP otomatis tidak dapat dikunjungi ' . MASA_ADAPTASI_HARI . ' hari (masa penyesuaian ' . BLOK_ADAPTASI . ').';
                }
                flash($pesan);
            }
        } else {
            flash('Pilih tindakan yang akan diterapkan.', 'gagal');
        }
        redirect($kembali);
    }

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        [$valid, $alasan] = validasi_wbp($_POST);
        if (!$valid) {
            flash('Gagal menyimpan: ' . $alasan, 'gagal');
        } elseif ($id) {
            $lama = $conn->query('SELECT blok FROM wbp WHERE id = ' . $id)->fetch_row()[0] ?? null;
            $stmt = $conn->prepare('UPDATE wbp SET nama_wbp = ?, bin_binti = ?, kategori = ?, blok = ?, status = ?, alasan_status = ? WHERE id = ?');
            $stmt->bind_param('ssssssi', $valid['nama_wbp'], $valid['bin_binti'], $valid['kategori'], $valid['blok'], $valid['status'], $valid['alasan_status'], $id);
            try {
                $stmt->execute();
                $pesan = 'Data ' . $valid['nama_wbp'] . ' diperbarui.';
                if ($lama !== null && $valid['blok'] !== '' && strcasecmp($lama, $valid['blok']) !== 0
                    && catat_perubahan_blok($conn, $id, $lama, $valid['blok'], date('Y-m-d'), $petugas, 'Ubah data WBP')) {
                    $pesan .= ' WBP otomatis tidak dapat dikunjungi ' . MASA_ADAPTASI_HARI . ' hari (masa penyesuaian ' . BLOK_ADAPTASI . ').';
                }
                flash($pesan);
            } catch (mysqli_sql_exception $e) {
                flash('Nama dan bin/binti tersebut sudah dipakai WBP lain.', 'gagal');
            }
        } else {
            $sebelum = cari_wbp($conn, $valid['nama_wbp'], $valid['bin_binti']);
            simpan_wbp($conn, $valid);
            $pesan = 'WBP ' . $valid['nama_wbp'] . ' disimpan.';
            if ($valid['blok'] !== '' && (!$sebelum || strcasecmp($sebelum['blok'], $valid['blok']) !== 0)) {
                $id_wbp = $sebelum['id'] ?? cari_wbp($conn, $valid['nama_wbp'], $valid['bin_binti'])['id'];
                if (catat_perubahan_blok($conn, (int)$id_wbp, $sebelum['blok'] ?? '', $valid['blok'], date('Y-m-d'), $petugas, 'Tambah WBP')) {
                    $pesan .= ' WBP otomatis tidak dapat dikunjungi ' . MASA_ADAPTASI_HARI . ' hari (masa penyesuaian ' . BLOK_ADAPTASI . ').';
                }
            }
            flash($pesan);
        }
        redirect($kembali);
    }
}

$filter = baca_filter($_GET);
$ada_filter = (bool)array_filter($filter, fn($v) => $v !== null && $v !== '');
[$where, $types, $params] = sql_filter($filter);

$stmt = $conn->prepare("SELECT COUNT(*) FROM wbp $where");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_row()[0];
$jumlah_halaman = max(1, (int)ceil($total / PER_HALAMAN_WBP));
$halaman = min(max(1, (int)($_GET['hal'] ?? 1)), $jumlah_halaman);
$offset = ($halaman - 1) * PER_HALAMAN_WBP;

$stmt = $conn->prepare("SELECT * FROM wbp $where ORDER BY blok, nama_wbp, bin_binti LIMIT " . PER_HALAMAN_WBP . " OFFSET $offset");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sanksi_aktif = [];
if ($daftar) {
    $ids = implode(',', array_map('intval', array_column($daftar, 'id')));
    $hari_ini = date('Y-m-d');
    try {
        foreach ($conn->query("SELECT wbp_id, MAX(tanggal_selesai) AS selesai FROM sanksi_wbp
            WHERE wbp_id IN ($ids) AND tanggal_selesai >= '$hari_ini' GROUP BY wbp_id") as $r) {
            $sanksi_aktif[(int)$r['wbp_id']] = $r['selesai'];
        }
    } catch (mysqli_sql_exception $e) {
        // Tabel sanksi belum dibuat.
    }
}
$jumlah = ['status' => [], 'kategori' => []];
foreach (['status', 'kategori'] as $kolom) {
    foreach ($conn->query("SELECT $kolom AS nilai, COUNT(*) n FROM wbp GROUP BY $kolom") as $r) {
        $jumlah[$kolom][$r['nilai']] = (int)$r['n'];
    }
}
$semua_wbp = array_sum($jumlah['status']);
$daftar_blok = array_column($conn->query("SELECT DISTINCT blok FROM wbp WHERE blok <> '' ORDER BY blok LIMIT 1000")->fetch_all(MYSQLI_ASSOC), 'blok');
$url_kini = url_wbp($filter, ['hal' => $halaman > 1 ? $halaman : null]);

$judul_halaman = 'Data WBP';
$menu_aktif = 'wbp';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full';
$opsi = function (array $pilihan, $terpilih) {
    $html = '';
    foreach ($pilihan as $p) {
        $html .= '<option' . ($p === $terpilih ? ' selected' : '') . '>' . e($p) . '</option>';
    }
    return $html;
};
$warna_status = ['Tersedia' => 'bg-[#ECFDF5] text-[#065F46]', 'Isolasi' => 'bg-[#FFFBEB] text-[#92400E]', 'Tidak Tersedia' => 'bg-[#FEF2F2] text-[#991B1B]'];
?>
<div class="grid lg:grid-cols-2 gap-4 mb-6">
  <form method="post" enctype="multipart/form-data" class="bg-white rounded-2xl border border-surface-container-high p-5">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="csv">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">upload_file</span>Upload CSV Data WBP</h2>
    <p class="text-body-sm text-on-surface-variant mt-1 mb-3">Kolom: <code><?= implode(', ', KOLOM_CSV) ?></code>. WBP dengan nama + bin/binti yang sama akan diperbarui, bukan diduplikasi. <a href="?template=1" class="text-primary underline">Unduh template</a></p>
    <div class="flex flex-col sm:flex-row gap-2">
      <input type="file" name="csv" accept=".csv,text/csv" required class="flex-1 text-body-sm file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-surface-container-high file:text-primary file:font-semibold">
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Import</button>
    </div>
  </form>
  <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2 mb-3"><span class="material-symbols-outlined">person_add</span>Tambah WBP</h2>
    <div class="grid grid-cols-2 gap-2">
      <input name="nama_wbp" required placeholder="Nama lengkap" class="<?= $input ?>">
      <input name="bin_binti" placeholder="bin/binti ..." class="<?= $input ?>">
      <select name="kategori" class="<?= $input ?>"><?= $opsi(KATEGORI_WBP, null) ?></select>
      <input name="blok" placeholder="Blok / kamar" list="daftar-blok" class="<?= $input ?>">
    </div>
    <button class="mt-3 h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan</button>
  </form>
  <form method="post" enctype="multipart/form-data" class="bg-white rounded-2xl border border-surface-container-high p-5 lg:col-span-2">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="csv_kategori">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">sync_alt</span>Ubah Kategori Massal via CSV</h2>
    <p class="text-body-sm text-on-surface-variant mt-1 mb-3">Untuk mengubah banyak WBP dari Tahanan menjadi Narapidana (atau sebaliknya) sekaligus. Kolom: <code>nama_wbp, bin_binti, kategori</code>. Hanya kategori yang diubah; status, blok, dan data lain tidak tersentuh. <a href="?template_kategori=1" class="text-primary underline">Unduh template</a></p>
    <div class="flex flex-col sm:flex-row gap-2">
      <input type="file" name="csv" accept=".csv,text/csv" required class="flex-1 text-body-sm file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-surface-container-high file:text-primary file:font-semibold">
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold" onclick="return confirm('Terapkan perubahan kategori dari file CSV ini?')">Terapkan Kategori</button>
    </div>
  </form>
</div>

<datalist id="daftar-blok"><?php foreach ($daftar_blok as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?></datalist>

<div class="bg-white rounded-2xl border border-surface-container-high">
  <form method="get" class="p-4 grid sm:grid-cols-2 lg:grid-cols-[1fr_200px_190px_210px_auto] gap-2 items-end border-b border-surface-container">
    <label class="text-label-md text-on-surface-variant">Nama / bin-binti<input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="mis. Ahmad Fauzi" class="<?= $input ?> mt-1"></label>
    <label class="text-label-md text-on-surface-variant">Blok / kamar<input type="search" name="blok" value="<?= e($filter['blok']) ?>" list="daftar-blok" placeholder="mis. F.2" class="<?= $input ?> mt-1"></label>
    <label class="text-label-md text-on-surface-variant">Kategori
      <select name="kategori" class="<?= $input ?> mt-1">
        <option value="">Semua kategori (<?= $semua_wbp ?>)</option>
        <?php foreach (KATEGORI_WBP as $k): ?><option value="<?= e($k) ?>" <?= $k === $filter['kategori'] ? 'selected' : '' ?>><?= e($k) ?> (<?= $jumlah['kategori'][$k] ?? 0 ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <label class="text-label-md text-on-surface-variant">Status
      <select name="status" class="<?= $input ?> mt-1">
        <option value="">Semua status (<?= $semua_wbp ?>)</option>
        <?php foreach (STATUS_WBP as $s): ?><option value="<?= e($s) ?>" <?= $s === $filter['status'] ? 'selected' : '' ?>><?= e($s) ?> (<?= $jumlah['status'][$s] ?? 0 ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <div class="flex gap-2">
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">filter_alt</span>Filter</button>
      <?php if ($ada_filter): ?><a href="wbp.php" class="h-10 px-3 rounded-lg bg-surface-container-high text-primary text-label-md inline-flex items-center">Reset</a><?php endif; ?>
    </div>
    <p class="sm:col-span-2 lg:col-span-5 text-body-sm text-on-surface-variant">Menampilkan <strong class="text-primary"><?= $total ?></strong> dari <?= $semua_wbp ?> WBP<?= $ada_filter ? ' sesuai filter' : '' ?>. Pencarian blok mencocokkan awalan: "F.2" menampilkan F.2, F.2.1, F.2.3, dan seterusnya.</p>
  </form>

  <?php if ($daftar): ?>
    <form method="post" id="form-massal" onsubmit="return konfirmasiMassal()" class="px-4 py-3 border-b border-surface-container bg-surface-bright space-y-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="massal">
      <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
      <input type="hidden" name="semua_hasil" id="semua_hasil" value="">
      <?php foreach ($filter as $k => $v): ?><input type="hidden" name="f_<?= $k ?>" value="<?= e($v ?? '') ?>"><?php endforeach; ?>
      <div class="flex flex-wrap items-center gap-3">
        <label class="flex items-center gap-2 text-label-md text-on-surface-variant"><input type="checkbox" id="pilih-semua" class="w-4 h-4 accent-[#00102d]">Pilih semua di halaman ini</label>
        <span class="text-label-md text-primary"><span id="jumlah-terpilih">0</span> dipilih</span>
        <?php if ($total > count($daftar)): ?>
          <button type="button" id="tombol-semua-hasil" class="text-label-md text-primary underline">Pilih semua <?= $total ?> WBP hasil filter</button>
        <?php endif; ?>
      </div>
      <div id="info-semua-hasil" class="hidden rounded-lg bg-secondary-fixed/30 px-3 py-2 text-body-sm text-primary">
        Semua <strong><?= $total ?></strong> WBP hasil filter dipilih (termasuk yang ada di halaman lain). <button type="button" id="batal-semua-hasil" class="underline">Batal</button>
      </div>
      <div class="grid sm:grid-cols-2 lg:grid-cols-[200px_1fr_auto] gap-2 items-end">
        <label class="text-label-md text-on-surface-variant">Tindakan untuk yang dipilih
          <select name="tindakan" id="tindakan" class="<?= $input ?> mt-1">
            <option value="status">Ubah status / isolasi</option>
            <option value="kategori">Ubah kategori</option>
            <option value="blok">Pindah blok / kamar</option>
            <option value="hapus">Hapus</option>
          </select>
        </label>
        <div>
          <div data-tindakan="status" class="grid sm:grid-cols-[180px_1fr] gap-2">
            <label class="text-label-md text-on-surface-variant">Status baru<select name="status_baru" id="status_baru" class="<?= $input ?> mt-1"><?= $opsi(STATUS_WBP, 'Isolasi') ?></select></label>
            <label class="text-label-md text-on-surface-variant" id="label-alasan">Alasan (tampil di popup pengunjung)<input name="alasan_baru" maxlength="255" placeholder="mis. karantina kesehatan blok F" class="<?= $input ?> mt-1"></label>
          </div>
          <label data-tindakan="kategori" class="hidden text-label-md text-on-surface-variant">Kategori baru<select name="kategori_baru" class="<?= $input ?> mt-1"><?= $opsi(KATEGORI_WBP, null) ?></select></label>
          <label data-tindakan="blok" class="hidden text-label-md text-on-surface-variant">Blok / kamar tujuan<input name="blok_baru" list="daftar-blok" placeholder="mis. F.2.4" class="<?= $input ?> mt-1"></label>
          <p data-tindakan="hapus" class="hidden text-body-sm text-error pb-2">WBP yang sudah punya riwayat pendaftaran akan dilewati. Data yang dihapus tidak bisa dikembalikan.</p>
        </div>
        <button id="tombol-terapkan" disabled class="h-10 px-5 rounded-lg bg-primary text-white font-bold disabled:bg-surface-container-high disabled:text-outline">Terapkan ke yang dipilih</button>
      </div>
    </form>
  <?php endif; ?>

  <div class="divide-y divide-surface-container">
    <?php foreach ($daftar as $w): ?>
      <details class="group">
        <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[20px_1fr_auto] md:grid-cols-[20px_1fr_120px_140px_130px_24px] gap-3 items-center hover:bg-surface-bright">
          <input type="checkbox" name="ids[]" value="<?= (int)$w['id'] ?>" form="form-massal" class="pilih-wbp w-4 h-4 accent-[#00102d]" aria-label="Pilih <?= e($w['nama_wbp']) ?>">
          <span><span class="font-semibold text-primary"><?= e($w['nama_wbp']) ?></span> <span class="text-on-surface-variant"><?= e($w['bin_binti']) ?></span>
            <span class="md:hidden block text-body-sm text-on-surface-variant"><?= e($w['kategori']) ?> • Blok <?= e($w['blok'] ?: '-') ?></span>
            <?php if ($w['alasan_status']): ?><span class="block text-body-sm text-on-surface-variant"><?= e($w['alasan_status']) ?></span><?php endif; ?>
            <?php if (isset($sanksi_aktif[(int)$w['id']])): ?><a href="larangan.php?q=<?= urlencode($w['nama_wbp']) ?>" class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md bg-[#FEF2F2] text-[#991B1B] text-label-sm"><span class="material-symbols-outlined text-[14px]">gavel</span>Sanksi s.d. <?= e(tanggal_indo($sanksi_aktif[(int)$w['id']])) ?></a><?php endif; ?></span>
          <span class="hidden md:block text-body-sm"><?= e($w['kategori']) ?></span>
          <span class="hidden md:block text-body-sm">Blok <?= e($w['blok'] ?: '-') ?></span>
          <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $warna_status[$w['status']] ?>"><?= e($w['status']) ?></span>
          <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
        </summary>
        <form method="post" class="px-4 pb-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-2 items-end bg-surface-bright">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="simpan">
          <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
          <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
          <label class="text-label-md">Nama<input name="nama_wbp" value="<?= e($w['nama_wbp']) ?>" required class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Bin/Binti<input name="bin_binti" value="<?= e($w['bin_binti']) ?>" class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Kategori<select name="kategori" class="<?= $input ?> mt-1"><?= $opsi(KATEGORI_WBP, $w['kategori']) ?></select></label>
          <label class="text-label-md">Blok<input name="blok" value="<?= e($w['blok']) ?>" list="daftar-blok" class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Status<select name="status" class="<?= $input ?> mt-1"><?= $opsi(STATUS_WBP, $w['status']) ?></select></label>
          <label class="text-label-md">Alasan (jika isolasi)<input name="alasan_status" value="<?= e($w['alasan_status']) ?>" placeholder="mis. perawatan di poliklinik" class="<?= $input ?> mt-1"></label>
          <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold sm:col-span-2 lg:col-span-1">Simpan</button>
        </form>
        <form method="post" class="px-4 pb-4 bg-surface-bright" onsubmit="return confirm('Hapus WBP <?= e(addslashes(trim($w['nama_wbp'] . ' ' . $w['bin_binti']))) ?>? Data yang dihapus tidak bisa dikembalikan.')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="massal">
          <input type="hidden" name="tindakan" value="hapus">
          <input type="hidden" name="ids[]" value="<?= (int)$w['id'] ?>">
          <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
          <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">delete</span>Hapus WBP ini</button>
        </form>
      </details>
    <?php endforeach; ?>
    <?php if (!$daftar): ?>
      <p class="p-6 text-center text-on-surface-variant"><?= $ada_filter ? 'Tidak ada WBP yang cocok dengan filter.' : 'Belum ada data WBP. Upload CSV atau tambah manual.' ?></p>
    <?php endif; ?>
  </div>
  <?php if ($jumlah_halaman > 1): ?>
    <nav class="p-4 flex flex-wrap gap-1 border-t border-surface-container">
      <?php for ($h = 1; $h <= $jumlah_halaman; $h++): ?>
        <a href="<?= e(url_wbp($filter, ['hal' => $h])) ?>" class="min-w-9 h-9 px-2 inline-flex items-center justify-center rounded-lg <?= $h === $halaman ? 'bg-primary text-white' : 'bg-surface-container-low text-primary' ?>"><?= $h ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</div>
<script>
  (function () {
    var form = document.getElementById('form-massal');
    if (!form) return;
    var TOTAL = <?= $total ?>;
    var semua = document.getElementById('pilih-semua');
    var kotak = document.querySelectorAll('.pilih-wbp');
    var semuaHasil = document.getElementById('semua_hasil');
    var info = document.getElementById('info-semua-hasil');
    var tombolSemuaHasil = document.getElementById('tombol-semua-hasil');
    var tindakan = document.getElementById('tindakan');
    var statusBaru = document.getElementById('status_baru');

    function jumlahDipilih() {
      return semuaHasil.value ? TOTAL : document.querySelectorAll('.pilih-wbp:checked').length;
    }
    function perbarui() {
      var n = jumlahDipilih();
      document.getElementById('jumlah-terpilih').textContent = n;
      document.getElementById('tombol-terapkan').disabled = n === 0;
      semua.checked = kotak.length > 0 && document.querySelectorAll('.pilih-wbp:checked').length === kotak.length;
      info.classList.toggle('hidden', !semuaHasil.value);
    }
    function aturSemuaHasil(aktif) {
      semuaHasil.value = aktif ? '1' : '';
      kotak.forEach(function (k) { k.checked = aktif; });
      perbarui();
    }
    kotak.forEach(function (k) {
      k.addEventListener('change', function () {
        if (semuaHasil.value) semuaHasil.value = '';
        perbarui();
      });
    });
    semua.addEventListener('change', function () {
      semuaHasil.value = '';
      kotak.forEach(function (k) { k.checked = semua.checked; });
      perbarui();
    });
    if (tombolSemuaHasil) tombolSemuaHasil.addEventListener('click', function () { aturSemuaHasil(true); });
    document.getElementById('batal-semua-hasil').addEventListener('click', function () { aturSemuaHasil(false); });

    function tampilkanIsian() {
      document.querySelectorAll('[data-tindakan]').forEach(function (el) {
        el.classList.toggle('hidden', el.dataset.tindakan !== tindakan.value);
      });
      document.getElementById('label-alasan').classList.toggle('hidden', statusBaru.value === 'Tersedia');
    }
    tindakan.addEventListener('change', tampilkanIsian);
    statusBaru.addEventListener('change', tampilkanIsian);
    tampilkanIsian();

    window.konfirmasiMassal = function () {
      var label = tindakan.options[tindakan.selectedIndex].text.toLowerCase();
      var rincian = tindakan.value === 'status' ? ' menjadi ' + statusBaru.value
        : tindakan.value === 'kategori' ? ' menjadi ' + form.kategori_baru.value
        : tindakan.value === 'blok' ? ' ke ' + (form.blok_baru.value || '(kosong)') : '';
      return confirm('Terapkan "' + label + '"' + rincian + ' untuk ' + jumlahDipilih() + ' WBP?');
    };
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
