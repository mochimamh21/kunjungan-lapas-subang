<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $tanggal)) {
    $tanggal = date('Y-m-d');
}
$cari = trim($_GET['q'] ?? '');

$sql = 'SELECT p.*, w.nama_wbp, w.bin_binti, w.blok, w.kategori FROM pendaftaran p JOIN wbp w ON w.id = p.wbp_id ';
if ($cari !== '') {
    $pola = '%' . addcslashes($cari, '%_\\') . '%';
    $stmt = $conn->prepare($sql . 'WHERE p.kode_booking LIKE ? OR p.nama_ketua LIKE ? OR p.nomor_identitas LIKE ? OR w.nama_wbp LIKE ?
        ORDER BY p.tanggal_kunjungan DESC, p.sesi LIMIT 100');
    $stmt->bind_param('ssss', $pola, $pola, $pola, $pola);
} else {
    $stmt = $conn->prepare($sql . 'WHERE p.tanggal_kunjungan = ? ORDER BY p.sesi, p.jenis_layanan, p.created_at');
    $stmt->bind_param('s', $tanggal);
}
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
foreach (JENIS_LAYANAN as $jenis) {
    $rekap[$jenis] = kuota_terisi($conn, $tanggal, $tanggal, $jenis)[$tanggal] ?? [];
}
$total_rombongan = $cari === '' ? count($daftar) : null;
$total_orang = $cari === '' ? array_sum(array_column($daftar, 'jumlah_pengunjung')) : null;

$judul_halaman = 'Dashboard Petugas';
$menu_aktif = 'dashboard';
require __DIR__ . '/../includes/admin-header.php';
$dok = fn($f) => 'dokumen.php?f=' . urlencode($f);
?>
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
  <div>
    <h1 class="text-headline-md font-bold text-primary">Pendaftaran <?= $cari !== '' ? 'Hasil Pencarian' : e(tanggal_indo($tanggal)) ?></h1>
    <p class="text-body-sm text-on-surface-variant">Halaman diperbarui otomatis setiap 60 detik.</p>
  </div>
  <form class="flex flex-wrap gap-2" method="get">
    <input type="date" name="tanggal" value="<?= e($tanggal) ?>" class="h-10 px-3 rounded-lg border border-outline-variant bg-white" onchange="this.form.q.value='';this.form.submit()">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Kode booking / nama / NIK / WBP" class="h-10 px-3 rounded-lg border border-outline-variant bg-white w-64">
    <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">search</span>Cari</button>
  </form>
</div>

<?php if ($cari === ''): ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="bg-white rounded-2xl border border-surface-container-high p-4"><span class="block text-label-sm text-on-surface-variant uppercase">Rombongan</span><span class="text-headline-lg font-extrabold text-primary tabular"><?= $total_rombongan ?></span></div>
  <div class="bg-white rounded-2xl border border-surface-container-high p-4"><span class="block text-label-sm text-on-surface-variant uppercase">Total Pengunjung</span><span class="text-headline-lg font-extrabold text-primary tabular"><?= $total_orang ?></span></div>
  <?php foreach (JENIS_LAYANAN as $jenis): ?>
    <div class="bg-white rounded-2xl border border-surface-container-high p-4">
      <span class="block text-label-sm text-on-surface-variant uppercase mb-2"><?= e($jenis) ?> per Sesi</span>
      <div class="grid grid-cols-4 gap-1 text-center">
        <?php foreach (SESI_KUNJUNGAN as $no => $s): $isi = $rekap[$jenis][$no] ?? 0; ?>
          <div class="rounded-lg py-1 <?= $isi >= KUOTA_PER_SESI ? 'bg-error-container text-on-error-container' : 'bg-surface-container-low text-primary' ?>">
            <span class="block text-label-sm">S<?= $no ?></span><span class="font-bold tabular"><?= $isi ?>/<?= KUOTA_PER_SESI ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$daftar): ?>
  <div class="bg-white rounded-2xl border border-surface-container-high p-8 text-center text-on-surface-variant">Belum ada pendaftaran.</div>
<?php else: ?>
<div class="space-y-3">
  <?php foreach ($daftar as $d): ?>
    <details class="bg-white rounded-2xl border border-surface-container-high group">
      <summary class="cursor-pointer list-none p-4 grid grid-cols-2 md:grid-cols-[180px_1fr_1fr_140px_auto] gap-3 items-center">
        <span>
          <span class="block font-bold text-primary tabular"><?= e($d['kode_booking']) ?></span>
          <span class="text-body-sm text-on-surface-variant"><?= e($d['jenis_layanan']) ?> • Sesi <?= (int)$d['sesi'] ?></span>
        </span>
        <span><span class="block font-semibold"><?= e($d['nama_ketua']) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($d['hubungan']) ?> • <?= (int)$d['jumlah_pengunjung'] ?> orang</span></span>
        <span><span class="block font-semibold"><?= e(trim($d['nama_wbp'] . ' ' . $d['bin_binti'])) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($d['kategori']) ?> • Blok <?= e($d['blok'] ?: '-') ?></span></span>
        <span class="text-body-sm text-on-surface-variant"><?= $cari !== '' ? e(tanggal_indo($d['tanggal_kunjungan'])) : e(SESI_KUNJUNGAN[(int)$d['sesi']]['label']) . ' WIB' ?></span>
        <span class="flex items-center gap-2 justify-end">
          <a href="../print.php?kode=<?= urlencode($d['kode_booking']) ?>" target="_blank" class="inline-flex items-center gap-1 h-9 px-3 rounded-lg bg-primary text-white text-label-md" onclick="event.stopPropagation()"><span class="material-symbols-outlined text-[18px]">print</span>Cetak</a>
          <span class="material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
        </span>
      </summary>
      <div class="border-t border-surface-container p-4 grid md:grid-cols-2 gap-4 text-body-md">
        <div class="space-y-1">
          <p><span class="text-on-surface-variant">Identitas:</span> <?= e($d['jenis_identitas']) ?> <span class="tabular"><?= e($d['nomor_identitas']) ?></span> — <a class="text-primary underline" target="_blank" href="<?= e($dok($d['dokumen_file'])) ?>">lihat berkas</a></p>
          <p><span class="text-on-surface-variant">WhatsApp:</span> <a class="text-primary underline tabular" target="_blank" rel="noopener" href="https://wa.me/62<?= e(substr($d['whatsapp'], 1)) ?>"><?= e($d['whatsapp']) ?></a></p>
          <p><span class="text-on-surface-variant">Alamat:</span> <?= e($d['alamat']) ?></p>
          <p class="text-body-sm text-outline">Didaftarkan <?= e(date('d/m/Y H:i', strtotime($d['created_at']))) ?> WIB</p>
        </div>
        <div>
          <p class="text-on-surface-variant mb-1">Pengikut:</p>
          <?php if (empty($pengikut[$d['id']])): ?><p>-</p><?php else: ?>
            <ol class="list-decimal pl-5 space-y-1">
              <?php foreach ($pengikut[$d['id']] as $p): ?>
                <li><?= e($p['nama']) ?> — <?= e($p['jenis_identitas']) ?> <span class="tabular"><?= e($p['nomor_identitas']) ?></span> (<a class="text-primary underline" target="_blank" href="<?= e($dok($p['dokumen_file'])) ?>">berkas</a>)</li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
      </div>
    </details>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<script>
  setTimeout(function () {
    if (!document.querySelector('details[open]') && document.activeElement.tagName !== 'INPUT') location.reload();
  }, 60000);
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
