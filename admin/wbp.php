<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('wbp');

const KOLOM_CSV = ['nama_wbp', 'bin_binti', 'kategori', 'blok', 'status', 'alasan_status'];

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
        if (strcasecmp(trim($nilai), $p) === 0) return $p;
    }
    return null;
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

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
        $baru = $ubah = $sama = 0;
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
            $hasil = simpan_wbp($conn, $valid);
            $hasil === 1 ? $baru++ : ($hasil === 2 ? $ubah++ : $sama++);
        }
        $conn->commit();
        $pesan = "Import selesai: $baru WBP baru, $ubah diperbarui, $sama tidak berubah.";
        if ($salah) {
            $pesan .= "\n" . count($salah) . " baris dilewati:\n" . implode("\n", array_slice($salah, 0, 15)) . (count($salah) > 15 ? "\n..." : '');
        }
        flash($pesan, $salah ? 'gagal' : 'sukses');
        redirect('wbp.php');
    }

    if ($aksi === 'hapus') {
        $kembali = 'wbp.php?' . http_build_query(array_filter(['q' => $_POST['kembali_q'] ?? '']));
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
        if (!$ids) {
            flash('Centang WBP yang akan dihapus terlebih dahulu.', 'gagal');
            redirect($kembali);
        }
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
        $pesan = $terhapus ? count($terhapus) . ' WBP dihapus: ' . implode(', ', $terhapus) . '.' : '';
        if ($ditolak) {
            $pesan .= ($pesan ? "\n" : '') . 'Tidak dihapus karena sudah punya riwayat pendaftaran: ' . implode(', ', $ditolak)
                . '. Jika WBP sudah bebas atau dipindah, ubah statusnya menjadi "Tidak Tersedia".';
        }
        flash($pesan, $ditolak ? 'gagal' : 'sukses');
        redirect($kembali);
    }

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        [$valid, $alasan] = validasi_wbp($_POST);
        if (!$valid) {
            flash('Gagal menyimpan: ' . $alasan, 'gagal');
        } elseif ($id) {
            $stmt = $conn->prepare('UPDATE wbp SET nama_wbp = ?, bin_binti = ?, kategori = ?, blok = ?, status = ?, alasan_status = ? WHERE id = ?');
            $stmt->bind_param('ssssssi', $valid['nama_wbp'], $valid['bin_binti'], $valid['kategori'], $valid['blok'], $valid['status'], $valid['alasan_status'], $id);
            try {
                $stmt->execute();
                flash('Data ' . $valid['nama_wbp'] . ' diperbarui.');
            } catch (mysqli_sql_exception $e) {
                flash('Nama dan bin/binti tersebut sudah dipakai WBP lain.', 'gagal');
            }
        } else {
            simpan_wbp($conn, $valid);
            flash('WBP ' . $valid['nama_wbp'] . ' disimpan.');
        }
        redirect('wbp.php?' . http_build_query(array_filter(['q' => $_POST['kembali_q'] ?? ''])));
    }
}

$cari = trim($_GET['q'] ?? '');
$filter_status = cocokkan_pilihan($_GET['status'] ?? '', STATUS_WBP);
$halaman = max(1, (int)($_GET['hal'] ?? 1));
$per_halaman = 50;

$where = 'WHERE (nama_wbp LIKE ? OR bin_binti LIKE ? OR blok LIKE ?)';
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$params = [$pola, $pola, $pola];
if ($filter_status) {
    $where .= ' AND status = ?';
    $params[] = $filter_status;
}
$stmt = $conn->prepare("SELECT COUNT(*) FROM wbp $where");
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_row()[0];
$jumlah_halaman = max(1, (int)ceil($total / $per_halaman));
$halaman = min($halaman, $jumlah_halaman);
$offset = ($halaman - 1) * $per_halaman;

$stmt = $conn->prepare("SELECT * FROM wbp $where ORDER BY nama_wbp, bin_binti LIMIT $per_halaman OFFSET $offset");
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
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
$jumlah_status = [];
foreach ($conn->query('SELECT status, COUNT(*) n FROM wbp GROUP BY status') as $r) {
    $jumlah_status[$r['status']] = (int)$r['n'];
}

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
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2 mb-3"><span class="material-symbols-outlined">person_add</span>Tambah WBP</h2>
    <div class="grid grid-cols-2 gap-2">
      <input name="nama_wbp" required placeholder="Nama lengkap" class="<?= $input ?>">
      <input name="bin_binti" placeholder="bin/binti ..." class="<?= $input ?>">
      <select name="kategori" class="<?= $input ?>"><?= $opsi(KATEGORI_WBP, null) ?></select>
      <input name="blok" placeholder="Blok / kamar" class="<?= $input ?>">
    </div>
    <button class="mt-3 h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan</button>
  </form>
</div>

<div class="bg-white rounded-2xl border border-surface-container-high">
  <form method="get" class="p-4 flex flex-wrap items-center gap-2 border-b border-surface-container">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, bin/binti, blok" class="h-10 px-3 rounded-lg border border-outline-variant w-64">
    <select name="status" class="h-10 px-3 rounded-lg border border-outline-variant" onchange="this.form.submit()">
      <option value="">Semua status (<?= array_sum($jumlah_status) ?>)</option>
      <?php foreach (STATUS_WBP as $s): ?><option <?= $s === $filter_status ? 'selected' : '' ?>><?= e($s) ?> (<?= $jumlah_status[$s] ?? 0 ?>)</option><?php endforeach; ?>
    </select>
    <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Cari</button>
    <span class="ml-auto text-body-sm text-on-surface-variant"><?= $total ?> WBP</span>
  </form>
  <form method="post" id="form-hapus-wbp" onsubmit="return konfirmasiHapus(this)">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
  </form>
  <?php if ($daftar): ?>
    <div class="px-4 py-2 flex items-center gap-3 border-b border-surface-container bg-surface-bright">
      <label class="flex items-center gap-2 text-label-md text-on-surface-variant"><input type="checkbox" id="pilih-semua" class="w-4 h-4 accent-[#00102d]">Pilih semua di halaman ini</label>
      <button form="form-hapus-wbp" id="tombol-hapus-terpilih" disabled class="ml-auto h-9 px-3 rounded-lg bg-error text-white text-label-md inline-flex items-center gap-1 disabled:bg-surface-container-high disabled:text-outline"><span class="material-symbols-outlined text-[18px]">delete</span><span>Hapus yang dipilih (<span id="jumlah-terpilih">0</span>)</span></button>
    </div>
  <?php endif; ?>
  <div class="divide-y divide-surface-container">
    <?php foreach ($daftar as $w): ?>
      <details class="group">
        <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[20px_1fr_auto] md:grid-cols-[20px_1fr_120px_140px_130px_24px] gap-3 items-center hover:bg-surface-bright">
          <input type="checkbox" name="ids[]" value="<?= (int)$w['id'] ?>" form="form-hapus-wbp" class="pilih-wbp w-4 h-4 accent-[#00102d]" aria-label="Pilih <?= e($w['nama_wbp']) ?>">
          <span><span class="font-semibold text-primary"><?= e($w['nama_wbp']) ?></span> <span class="text-on-surface-variant"><?= e($w['bin_binti']) ?></span>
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
          <input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
          <label class="text-label-md">Nama<input name="nama_wbp" value="<?= e($w['nama_wbp']) ?>" required class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Bin/Binti<input name="bin_binti" value="<?= e($w['bin_binti']) ?>" class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Kategori<select name="kategori" class="<?= $input ?> mt-1"><?= $opsi(KATEGORI_WBP, $w['kategori']) ?></select></label>
          <label class="text-label-md">Blok<input name="blok" value="<?= e($w['blok']) ?>" class="<?= $input ?> mt-1"></label>
          <label class="text-label-md">Status<select name="status" class="<?= $input ?> mt-1"><?= $opsi(STATUS_WBP, $w['status']) ?></select></label>
          <label class="text-label-md">Alasan (jika isolasi)<input name="alasan_status" value="<?= e($w['alasan_status']) ?>" placeholder="mis. perawatan di poliklinik" class="<?= $input ?> mt-1"></label>
          <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold sm:col-span-2 lg:col-span-1">Simpan</button>
        </form>
        <form method="post" class="px-4 pb-4 bg-surface-bright" onsubmit="return confirm('Hapus WBP <?= e(addslashes(trim($w['nama_wbp'] . ' ' . $w['bin_binti']))) ?>? Data yang dihapus tidak bisa dikembalikan.')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="ids[]" value="<?= (int)$w['id'] ?>">
          <input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
          <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">delete</span>Hapus WBP ini</button>
        </form>
      </details>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><p class="p-6 text-center text-on-surface-variant">Belum ada data WBP. Upload CSV atau tambah manual.</p><?php endif; ?>
  </div>
  <?php if ($jumlah_halaman > 1): ?>
    <nav class="p-4 flex flex-wrap gap-1 border-t border-surface-container">
      <?php for ($h = 1; $h <= $jumlah_halaman; $h++): ?>
        <a href="?<?= e(http_build_query(['q' => $cari, 'status' => $filter_status, 'hal' => $h])) ?>" class="min-w-9 h-9 px-2 inline-flex items-center justify-center rounded-lg <?= $h === $halaman ? 'bg-primary text-white' : 'bg-surface-container-low text-primary' ?>"><?= $h ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</div>
<script>
  (function () {
    var semua = document.getElementById('pilih-semua');
    var kotak = document.querySelectorAll('.pilih-wbp');
    var tombol = document.getElementById('tombol-hapus-terpilih');
    function perbarui() {
      var n = document.querySelectorAll('.pilih-wbp:checked').length;
      if (!tombol) return;
      document.getElementById('jumlah-terpilih').textContent = n;
      tombol.disabled = n === 0;
      semua.checked = n > 0 && n === kotak.length;
    }
    kotak.forEach(function (k) { k.addEventListener('change', perbarui); });
    if (semua) semua.addEventListener('change', function () {
      kotak.forEach(function (k) { k.checked = semua.checked; });
      perbarui();
    });
  })();
  function konfirmasiHapus() {
    var n = document.querySelectorAll('.pilih-wbp:checked').length;
    return confirm('Hapus ' + n + ' WBP yang dipilih? WBP yang sudah punya riwayat pendaftaran akan dilewati. Data yang dihapus tidak bisa dikembalikan.');
  }
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
