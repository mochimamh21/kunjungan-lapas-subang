<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();
pastikan_kolom_pendaftaran($conn);
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    hapus_dokumen_kedaluwarsa_harian($conn);
}

const PER_HALAMAN_DASHBOARD = 50;
const PERIODE = ['mendatang' => 'Akan datang', 'lewat' => 'Sudah lewat', 'semua' => 'Semua'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $kembali = $_POST['kembali'] ?? '';
    if (!preg_match('/^index\.php(\?[^\r\n]*)?$/', $kembali)) {
        $kembali = 'index.php';
    }
    if (!boleh_akses('hapus_pendaftaran')) {
        flash('Hanya Super Admin dan Admin yang dapat menghapus pendaftaran.', 'gagal');
        redirect($kembali);
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
    if (!$ids) {
        flash('Centang pendaftaran yang akan dihapus terlebih dahulu.', 'gagal');
        redirect($kembali);
    }
    $daftar_id = implode(',', $ids);
    $kode = array_column($conn->query("SELECT kode_booking FROM pendaftaran WHERE id IN ($daftar_id)")->fetch_all(MYSQLI_ASSOC), 'kode_booking');
    $berkas = array_merge(
        array_column($conn->query("SELECT dokumen_file FROM pendaftaran WHERE id IN ($daftar_id)")->fetch_all(MYSQLI_ASSOC), 'dokumen_file'),
        array_column($conn->query("SELECT foto_file FROM pendaftaran WHERE id IN ($daftar_id)")->fetch_all(MYSQLI_ASSOC), 'foto_file'),
        array_column($conn->query("SELECT dokumen_file FROM pengikut WHERE pendaftaran_id IN ($daftar_id)")->fetch_all(MYSQLI_ASSOC), 'dokumen_file')
    );
    $conn->query("DELETE FROM pendaftaran WHERE id IN ($daftar_id)"); // pengikut ikut terhapus (ON DELETE CASCADE)
    foreach ($berkas as $nama_berkas) {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $nama_berkas) && is_file(UPLOAD_DIR . $nama_berkas)) {
            unlink(UPLOAD_DIR . $nama_berkas);
        }
    }
    catat_aksi($conn, 'pendaftaran_hapus', count($kode) . ' pendaftaran: ' . implode(', ', $kode));
    flash(count($kode) . ' pendaftaran dihapus: ' . implode(', ', $kode) . '. Kuota sesinya sudah kembali tersedia.');
    redirect($kembali);
}

$hari_ini = date('Y-m-d');
$tanggal = $_GET['tanggal'] ?? $hari_ini;
if (!DateTime::createFromFormat('Y-m-d', $tanggal)) {
    $tanggal = $hari_ini;
}
$cari = trim($_GET['q'] ?? '');
$mode = $cari !== '' ? 'cari' : (($_GET['mode'] ?? '') === 'semua' ? 'semua' : 'tanggal');
$periode = isset(PERIODE[$_GET['periode'] ?? '']) ? $_GET['periode'] : 'mendatang';
$jenis_filter = in_array($_GET['jenis'] ?? '', JENIS_LAYANAN, true) ? $_GET['jenis'] : '';
$halaman = max(1, (int)($_GET['hal'] ?? 1));

$where = [];
$types = '';
$params = [];
if ($mode === 'cari') {
    $pola = '%' . addcslashes($cari, '%_\\') . '%';
    $where[] = '(p.kode_booking LIKE ? OR p.nama_ketua LIKE ? OR p.nomor_identitas LIKE ? OR w.nama_wbp LIKE ?)';
    $types .= 'ssss';
    array_push($params, $pola, $pola, $pola, $pola);
    $urutan = 'p.tanggal_kunjungan DESC, p.sesi';
} elseif ($mode === 'semua') {
    if ($periode === 'mendatang') {
        $where[] = 'p.tanggal_kunjungan >= ?';
        $urutan = 'p.tanggal_kunjungan, p.sesi, p.created_at';
    } elseif ($periode === 'lewat') {
        $where[] = 'p.tanggal_kunjungan < ?';
        $urutan = 'p.tanggal_kunjungan DESC, p.sesi';
    } else {
        $urutan = 'p.created_at DESC';
    }
    if ($periode !== 'semua') {
        $types .= 's';
        $params[] = $hari_ini;
    }
} else {
    $where[] = 'p.tanggal_kunjungan = ?';
    $types .= 's';
    $params[] = $tanggal;
    $urutan = 'p.sesi, p.jenis_layanan, p.created_at';
}
if ($mode !== 'tanggal' && $jenis_filter !== '') {
    $where[] = 'p.jenis_layanan = ?';
    $types .= 's';
    $params[] = $jenis_filter;
}
$sql_where = 'FROM pendaftaran p JOIN wbp w ON w.id = p.wbp_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$stmt = $conn->prepare("SELECT COUNT(*), COALESCE(SUM(p.jumlah_pengunjung), 0) $sql_where");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
[$total_rombongan, $total_orang] = array_map('intval', $stmt->get_result()->fetch_row());

$jumlah_halaman = $mode === 'tanggal' ? 1 : max(1, (int)ceil($total_rombongan / PER_HALAMAN_DASHBOARD));
$halaman = min($halaman, $jumlah_halaman);
$batas = $mode === 'tanggal' ? '' : ' LIMIT ' . PER_HALAMAN_DASHBOARD . ' OFFSET ' . (($halaman - 1) * PER_HALAMAN_DASHBOARD);
$stmt = $conn->prepare("SELECT p.*, w.nama_wbp, w.bin_binti, w.blok, w.kategori $sql_where ORDER BY $urutan$batas");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pengikut = [];
if ($daftar) {
    $ids = implode(',', array_map('intval', array_column($daftar, 'id')));
    foreach ($conn->query("SELECT * FROM pengikut WHERE pendaftaran_id IN ($ids) ORDER BY id") as $row) {
        $pengikut[$row['pendaftaran_id']][] = $row;
    }
}

$rekap = [];
if ($mode === 'tanggal') {
    foreach (JENIS_LAYANAN as $jenis) {
        $rekap[$jenis] = kuota_terisi($conn, $tanggal, $tanggal, $jenis)[$tanggal] ?? [];
    }
}

$url = function (array $ubah) use ($mode, $tanggal, $periode, $jenis_filter, $cari) {
    $q = array_filter(array_merge(['mode' => $mode === 'tanggal' ? '' : 'semua', 'tanggal' => $mode === 'tanggal' ? $tanggal : '',
        'periode' => $mode === 'semua' ? $periode : '', 'jenis' => $jenis_filter, 'q' => $cari], $ubah), 'strlen');
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
};
$judul = ['tanggal' => 'Pendaftaran ' . tanggal_indo($tanggal), 'semua' => 'Semua Pendaftaran — ' . PERIODE[$periode], 'cari' => 'Hasil Pencarian "' . $cari . '"'][$mode];

$judul_halaman = 'Dashboard Petugas';
$menu_aktif = 'dashboard';
require __DIR__ . '/../includes/admin-header.php';
$dok = fn($f) => 'dokumen.php?f=' . urlencode($f);
$tab = 'px-4 py-2 rounded-lg text-label-lg inline-flex items-center gap-1.5';
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
  <div class="inline-flex p-1 bg-white border border-surface-container-high rounded-xl">
    <a href="index.php" class="<?= $tab ?> <?= $mode === 'tanggal' ? 'bg-primary text-white font-bold' : 'text-on-surface-variant' ?>"><span class="material-symbols-outlined text-[18px]">today</span>Per Tanggal</a>
    <a href="index.php?mode=semua" class="<?= $tab ?> <?= $mode === 'semua' ? 'bg-primary text-white font-bold' : 'text-on-surface-variant' ?>"><span class="material-symbols-outlined text-[18px]">list</span>Semua Pendaftaran</a>
  </div>
  <form class="flex flex-wrap gap-2" method="get">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Kode booking / nama / NIK / WBP" class="h-10 px-3 rounded-lg border border-outline-variant bg-white w-64">
    <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">search</span>Cari</button>
  </form>
</div>

<div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-6">
  <div>
    <h1 class="text-headline-md font-bold text-primary"><?= e($judul) ?></h1>
    <p class="text-body-sm text-on-surface-variant">Halaman diperbarui otomatis setiap 60 detik.</p>
  </div>
  <?php if ($mode === 'tanggal'): ?>
    <form method="get" class="flex items-center gap-2">
      <label class="text-label-md text-on-surface-variant" for="tgl">Tanggal kunjungan</label>
      <input id="tgl" type="date" name="tanggal" value="<?= e($tanggal) ?>" class="h-10 px-3 rounded-lg border border-outline-variant bg-white" onchange="this.form.submit()">
    </form>
  <?php else: ?>
    <div class="flex flex-wrap items-center gap-2">
      <?php if ($mode === 'semua'): ?>
        <div class="inline-flex p-1 bg-surface-container-low rounded-lg text-label-md">
          <?php foreach (PERIODE as $kunci => $label): ?>
            <a href="<?= e($url(['periode' => $kunci, 'hal' => ''])) ?>" class="px-3 py-1.5 rounded-md <?= $periode === $kunci ? 'bg-primary text-white' : 'text-on-surface-variant' ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="inline-flex p-1 bg-surface-container-low rounded-lg text-label-md">
        <?php foreach (array_merge([''], JENIS_LAYANAN) as $j): ?>
          <a href="<?= e($url(['jenis' => $j, 'hal' => ''])) ?>" class="px-3 py-1.5 rounded-md <?= $jenis_filter === $j ? 'bg-primary text-white' : 'text-on-surface-variant' ?>"><?= e($j ?: 'Semua layanan') ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-white rounded-2xl border border-surface-container-high p-4"><span class="block text-label-sm text-on-surface-variant uppercase">Rombongan</span><span class="text-headline-lg font-extrabold text-primary tabular"><?= $total_rombongan ?></span></div>
  <div class="bg-white rounded-2xl border border-surface-container-high p-4"><span class="block text-label-sm text-on-surface-variant uppercase">Total Pengunjung</span><span class="text-headline-lg font-extrabold text-primary tabular"><?= $total_orang ?></span></div>
  <?php foreach ($rekap as $jenis => $isi_sesi): ?>
    <div class="col-span-2 lg:col-span-1 bg-white rounded-2xl border border-surface-container-high p-4">
      <span class="block text-label-sm text-on-surface-variant uppercase mb-2"><?= e($jenis) ?> per Sesi</span>
      <div class="grid grid-cols-4 gap-1 text-center">
        <?php foreach (SESI_KUNJUNGAN as $no => $s): $isi = $isi_sesi[$no] ?? 0; ?>
          <div class="rounded-lg py-1 <?= $isi >= KUOTA_PER_SESI ? 'bg-error-container text-on-error-container' : 'bg-surface-container-low text-primary' ?>">
            <span class="block text-label-sm">S<?= $no ?></span><span class="font-bold tabular"><?= $isi ?>/<?= KUOTA_PER_SESI ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if (!$daftar): ?>
  <div class="bg-white rounded-2xl border border-surface-container-high p-8 text-center text-on-surface-variant">
    Belum ada pendaftaran<?= $mode === 'tanggal' ? ' untuk tanggal ini.' : '.' ?>
    <?php if ($mode === 'tanggal'): ?><a href="index.php?mode=semua" class="block mt-2 text-primary underline">Lihat semua pendaftaran</a><?php endif; ?>
  </div>
<?php else: $bisa_hapus = boleh_akses('hapus_pendaftaran'); $url_kini = $url(['hal' => $mode === 'tanggal' ? '' : $halaman]); ?>
<?php if ($bisa_hapus): ?>
  <form method="post" id="form-hapus-pendaftaran" onsubmit="return confirm('Hapus ' + document.querySelectorAll('.pilih-daftar:checked').length + ' pendaftaran yang dipilih? Foto identitas ikut dihapus dan tidak bisa dikembalikan.')">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
  </form>
  <div class="mb-3 px-4 py-2 flex items-center gap-3 rounded-xl bg-white border border-surface-container-high">
    <label class="flex items-center gap-2 text-label-md text-on-surface-variant"><input type="checkbox" id="pilih-semua" class="w-4 h-4 accent-[#00102d]">Pilih semua di halaman ini</label>
    <button form="form-hapus-pendaftaran" id="tombol-hapus-terpilih" disabled class="ml-auto h-9 px-3 rounded-lg bg-error text-white text-label-md inline-flex items-center gap-1 disabled:bg-surface-container-high disabled:text-outline"><span class="material-symbols-outlined text-[18px]">delete</span><span>Hapus yang dipilih (<span id="jumlah-terpilih">0</span>)</span></button>
  </div>
<?php endif; ?>
<div class="space-y-3">
  <?php foreach ($daftar as $d): ?>
    <details class="bg-white rounded-2xl border border-surface-container-high group">
      <summary class="cursor-pointer list-none p-4 grid <?= $bisa_hapus ? 'grid-cols-[20px_minmax(0,1fr)] md:grid-cols-[20px_180px_minmax(0,1fr)_minmax(0,1fr)_170px_auto]' : 'grid-cols-[minmax(0,1fr)] md:grid-cols-[180px_minmax(0,1fr)_minmax(0,1fr)_170px_auto]' ?> gap-3 items-center">
        <?php if ($bisa_hapus): ?><input type="checkbox" name="ids[]" value="<?= (int)$d['id'] ?>" form="form-hapus-pendaftaran" class="pilih-daftar self-start mt-1 w-4 h-4 accent-[#00102d]" aria-label="Pilih <?= e($d['kode_booking']) ?>"><?php endif; ?>
        <div class="grid grid-cols-2 gap-x-3 gap-y-2 md:contents">
        <span class="min-w-0">
          <span class="block font-bold text-primary tabular"><?= e($d['kode_booking']) ?></span>
          <span class="text-body-sm text-on-surface-variant"><?= e($d['jenis_layanan']) ?> • Sesi <?= (int)$d['sesi'] ?></span>
        </span>
        <span class="min-w-0"><span class="block font-semibold break-words"><?= e($d['nama_ketua']) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($d['hubungan']) ?> • <?= (int)$d['jumlah_pengunjung'] ?> orang</span></span>
        <span class="min-w-0"><span class="block font-semibold break-words"><?= e(trim($d['nama_wbp'] . ' ' . $d['bin_binti'])) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($d['kategori']) ?> • Blok <?= e($d['blok'] ?: '-') ?></span></span>
        <span class="min-w-0 text-body-sm">
          <?php if ($mode !== 'tanggal'): ?><span class="block font-semibold <?= $d['tanggal_kunjungan'] < $hari_ini ? 'text-on-surface-variant' : 'text-primary' ?>"><?= e(tanggal_indo($d['tanggal_kunjungan'])) ?></span><?php endif; ?>
          <span class="text-on-surface-variant"><?= e(SESI_KUNJUNGAN[(int)$d['sesi']]['label']) ?> WIB</span>
        </span>
        <span class="col-span-2 md:col-span-1 flex items-center gap-2 justify-end">
          <a href="../print.php?kode=<?= urlencode($d['kode_booking']) ?>" target="_blank" class="inline-flex items-center gap-1 h-9 px-3 rounded-lg bg-primary text-white text-label-md" onclick="event.stopPropagation()"><span class="material-symbols-outlined text-[18px]">print</span>Cetak</a>
          <span class="material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
        </span>
        </div>
      </summary>
      <div class="border-t border-surface-container p-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-body-md">
        <div class="space-y-1">
          <p><span class="text-on-surface-variant">Identitas:</span> <?= e($d['jenis_identitas']) ?> <span class="tabular"><?= e($d['nomor_identitas']) ?></span> — <?php if ($d['dokumen_file'] !== ''): ?><a class="text-primary underline" target="_blank" href="<?= e($dok($d['dokumen_file'])) ?>">lihat berkas</a><?php else: ?><span class="text-outline">berkas dihapus (lewat <?= DOKUMEN_RETENSI_HARI ?> hari)</span><?php endif; ?><?php if ($d['foto_file'] !== ''): ?> • <a class="text-primary underline" target="_blank" href="<?= e($dok($d['foto_file'])) ?>">lihat pas foto</a><?php endif; ?></p>
          <p><span class="text-on-surface-variant">WhatsApp:</span> <a class="text-primary underline tabular" target="_blank" rel="noopener" href="https://wa.me/62<?= e(substr($d['whatsapp'], 1)) ?>"><?= e($d['whatsapp']) ?></a></p>
          <p><span class="text-on-surface-variant">Alamat:</span> <?= e($d['alamat']) ?></p>
          <p class="text-body-sm text-outline">Didaftarkan <?= e(date('d/m/Y H:i', strtotime($d['created_at']))) ?> WIB</p>
        </div>
        <div>
          <p class="text-on-surface-variant mb-1">Pengikut:</p>
          <?php if (empty($pengikut[$d['id']])): ?><p>-</p><?php else: ?>
            <ol class="list-decimal pl-5 space-y-1">
              <?php foreach ($pengikut[$d['id']] as $p): ?>
                <li><?= e($p['nama']) ?> — <?= e($p['jenis_identitas']) ?> <span class="tabular"><?= e($p['nomor_identitas']) ?></span> <?php if ($p['dokumen_file'] !== ''): ?>(<a class="text-primary underline" target="_blank" href="<?= e($dok($p['dokumen_file'])) ?>">berkas</a>)<?php else: ?><span class="text-outline">(berkas dihapus)</span><?php endif; ?></li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
        <?php if ($bisa_hapus): ?>
          <form method="post" class="md:col-span-2" onsubmit="return confirm('Hapus pendaftaran <?= e($d['kode_booking']) ?> a.n <?= e(addslashes($d['nama_ketua'])) ?>? Foto identitas ikut dihapus dan tidak bisa dikembalikan.')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
            <input type="hidden" name="ids[]" value="<?= (int)$d['id'] ?>">
            <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">delete</span>Hapus pendaftaran ini</button>
          </form>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</div>
<?php if ($jumlah_halaman > 1): ?>
  <nav class="mt-4 flex flex-wrap items-center gap-1">
    <span class="text-body-sm text-on-surface-variant mr-2">Halaman</span>
    <?php for ($h = 1; $h <= $jumlah_halaman; $h++): ?>
      <a href="<?= e($url(['hal' => $h])) ?>" class="min-w-9 h-9 px-2 inline-flex items-center justify-center rounded-lg <?= $h === $halaman ? 'bg-primary text-white' : 'bg-white border border-surface-container-high text-primary' ?>"><?= $h ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php endif; ?>
<script>
  setTimeout(function () {
    if (!document.querySelector('details[open]') && !document.querySelector('.pilih-daftar:checked') && document.activeElement.tagName !== 'INPUT') location.reload();
  }, 60000);
  (function () {
    var semua = document.getElementById('pilih-semua');
    var kotak = document.querySelectorAll('.pilih-daftar');
    var tombol = document.getElementById('tombol-hapus-terpilih');
    if (!tombol) return;
    function perbarui() {
      var n = document.querySelectorAll('.pilih-daftar:checked').length;
      document.getElementById('jumlah-terpilih').textContent = n;
      tombol.disabled = n === 0;
      semua.checked = n > 0 && n === kotak.length;
    }
    kotak.forEach(function (k) { k.addEventListener('change', perbarui); });
    semua.addEventListener('change', function () {
      kotak.forEach(function (k) { k.checked = semua.checked; });
      perbarui();
    });
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
