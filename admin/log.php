<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('log');
pastikan_tabel_admin_logs($conn);

const LOG_PER_HAL = 50;

$cari     = trim($_GET['q'] ?? '');
$f_aksi   = $_GET['aksi'] ?? '';
$f_petugas = (int)($_GET['petugas'] ?? 0);
$dari     = $_GET['dari'] ?? '';
$sampai   = $_GET['sampai'] ?? '';
$halaman  = max(1, (int)($_GET['hal'] ?? 1));

if (!isset(AKSI_AUDIT[$f_aksi])) $f_aksi = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = '';

// Penyaring disusun sebagai potongan WHERE + parameter terpisah agar tetap memakai prepared statement.
$where = [];
$types = '';
$params = [];
if ($cari !== '') {
    $pola = '%' . addcslashes($cari, '%_\\') . '%';
    $where[] = '(ringkasan LIKE ? OR petugas_nama LIKE ?)';
    $types .= 'ss';
    array_push($params, $pola, $pola);
}
if ($f_aksi !== '') {
    $where[] = 'aksi = ?';
    $types .= 's';
    $params[] = $f_aksi;
}
if ($f_petugas > 0) {
    $where[] = 'petugas_id = ?';
    $types .= 'i';
    $params[] = $f_petugas;
}
if ($dari !== '') {
    $where[] = 'created_at >= ?';
    $types .= 's';
    $params[] = $dari . ' 00:00:00';
}
if ($sampai !== '') {
    $where[] = 'created_at <= ?';
    $types .= 's';
    $params[] = $sampai . ' 23:59:59';
}
$klausa = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$jml = $conn->prepare('SELECT COUNT(*) FROM admin_logs' . $klausa);
if ($types !== '') $jml->bind_param($types, ...$params);
$jml->execute();
$total = (int)$jml->get_result()->fetch_row()[0];

$halaman_akhir = max(1, (int)ceil($total / LOG_PER_HAL));
if ($halaman > $halaman_akhir) $halaman = $halaman_akhir;
$offset = ($halaman - 1) * LOG_PER_HAL;

$sql = 'SELECT * FROM admin_logs' . $klausa . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?';
$stmt = $conn->prepare($sql);
$t2 = $types . 'ii';
$p2 = array_merge($params, [LOG_PER_HAL, $offset]);
$stmt->bind_param($t2, ...$p2);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Hanya petugas yang pernah tercatat, supaya daftar pilihan tidak penuh akun yang tak relevan.
$petugas_pilihan = $conn->query('SELECT DISTINCT petugas_id, petugas_nama FROM admin_logs
    WHERE petugas_id IS NOT NULL ORDER BY petugas_nama')->fetch_all(MYSQLI_ASSOC);

$tautan = function (array $ganti) {
    $q = array_merge($_GET, $ganti);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return 'log.php' . ($q ? '?' . http_build_query($q) : '');
};

$judul_halaman = 'Jejak Audit';
$menu_aktif = 'log';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white';
$ada_filter = $cari !== '' || $f_aksi !== '' || $f_petugas > 0 || $dari !== '' || $sampai !== '';
?>
<div class="bg-white rounded-2xl border border-surface-container-high">
  <div class="p-5 border-b border-surface-container">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">history</span>Jejak Audit</h2>
    <p class="text-body-sm text-on-surface-variant mt-1">Catatan tindakan petugas di panel ini: siapa, apa, dan kapan. Dipakai untuk menelusuri aduan dan memastikan setiap keputusan dapat dipertanggungjawabkan. Catatan tidak dapat diubah atau dihapus dari halaman ini.</p>
  </div>

  <form method="get" class="p-4 flex flex-wrap items-end gap-2 border-b border-surface-container">
    <label class="block text-label-md">Cari<br><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Ringkasan atau nama petugas" class="<?= $input ?> w-56 mt-1"></label>
    <label class="block text-label-md">Jenis tindakan<br>
      <select name="aksi" class="<?= $input ?> mt-1">
        <option value="">Semua tindakan</option>
        <?php foreach (AKSI_AUDIT as $kunci => $label): ?>
          <option value="<?= e($kunci) ?>" <?= $f_aksi === $kunci ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="block text-label-md">Petugas<br>
      <select name="petugas" class="<?= $input ?> mt-1">
        <option value="">Semua petugas</option>
        <?php foreach ($petugas_pilihan as $p): ?>
          <option value="<?= (int)$p['petugas_id'] ?>" <?= $f_petugas === (int)$p['petugas_id'] ? 'selected' : '' ?>><?= e($p['petugas_nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="block text-label-md">Dari<br><input type="date" name="dari" value="<?= e($dari) ?>" class="<?= $input ?> mt-1"></label>
    <label class="block text-label-md">Sampai<br><input type="date" name="sampai" value="<?= e($sampai) ?>" class="<?= $input ?> mt-1"></label>
    <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Saring</button>
    <?php if ($ada_filter): ?><a href="log.php" class="h-10 px-4 rounded-lg border border-outline-variant inline-flex items-center text-label-lg">Reset</a><?php endif; ?>
    <span class="ml-auto text-body-sm text-on-surface-variant"><?= number_format($total, 0, ',', '.') ?> catatan</span>
  </form>

  <?php if (!$daftar): ?>
    <p class="p-8 text-center text-on-surface-variant"><?= $ada_filter ? 'Tidak ada catatan yang cocok dengan penyaring ini.' : 'Belum ada tindakan yang tercatat.' ?></p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-body-sm">
        <thead class="bg-surface-container-low text-label-md text-on-surface-variant">
          <tr>
            <th class="text-left font-semibold px-4 py-3 whitespace-nowrap">Waktu</th>
            <th class="text-left font-semibold px-4 py-3">Petugas</th>
            <th class="text-left font-semibold px-4 py-3">Tindakan</th>
            <th class="text-left font-semibold px-4 py-3">Rincian</th>
            <th class="text-left font-semibold px-4 py-3 whitespace-nowrap">IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $b): ?>
            <tr class="border-t border-surface-container align-top">
              <td class="px-4 py-3 whitespace-nowrap tabular"><?= e(date('d/m/Y H:i', strtotime($b['created_at']))) ?></td>
              <td class="px-4 py-3">
                <?php if ($b['petugas_nama'] === ''): ?>
                  <span class="text-on-surface-variant">(tidak diketahui)</span>
                <?php else: ?>
                  <span class="font-semibold"><?= e($b['petugas_nama']) ?></span>
                  <?php if ($b['peran'] !== ''): ?><span class="block text-label-sm text-on-surface-variant"><?= e($b['peran']) ?></span><?php endif; ?>
                  <?php if ($b['petugas_id'] === null): ?><span class="block text-label-sm text-on-surface-variant">akun sudah dihapus</span><?php endif; ?>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3 whitespace-nowrap"><?= e(label_aksi($b['aksi'])) ?></td>
              <td class="px-4 py-3 break-words"><?= e($b['ringkasan']) ?></td>
              <td class="px-4 py-3 whitespace-nowrap tabular text-on-surface-variant"><?= e($b['ip']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($halaman_akhir > 1): ?>
      <div class="p-4 flex items-center justify-between gap-3 border-t border-surface-container text-label-lg">
        <?php if ($halaman > 1): ?>
          <a href="<?= e($tautan(['hal' => $halaman - 1])) ?>" class="h-10 px-4 rounded-lg border border-outline-variant inline-flex items-center">Sebelumnya</a>
        <?php else: ?><span></span><?php endif; ?>
        <span class="text-on-surface-variant">Halaman <?= $halaman ?> dari <?= $halaman_akhir ?></span>
        <?php if ($halaman < $halaman_akhir): ?>
          <a href="<?= e($tautan(['hal' => $halaman + 1])) ?>" class="h-10 px-4 rounded-lg border border-outline-variant inline-flex items-center">Berikutnya</a>
        <?php else: ?><span></span><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
