<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM jadwal_tutup WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Penutupan jadwal dihapus. Sesi kembali dibuka.');
        redirect('jadwal.php');
    }

    $tanggal = $_POST['tanggal'] ?? '';
    $sesi = ($_POST['sesi'] ?? '') === '' ? null : (int)$_POST['sesi'];
    $jenis = in_array($_POST['jenis_layanan'] ?? '', JENIS_LAYANAN, true) ? $_POST['jenis_layanan'] : null;
    $alasan = trim($_POST['alasan'] ?? '');
    if (!DateTime::createFromFormat('Y-m-d', $tanggal) || $tanggal < date('Y-m-d')) {
        flash('Pilih tanggal hari ini atau setelahnya.', 'gagal');
    } elseif ($sesi !== null && !isset(SESI_KUNJUNGAN[$sesi])) {
        flash('Sesi tidak valid.', 'gagal');
    } elseif (mb_strlen($alasan) < 3) {
        flash('Alasan penutupan wajib diisi (akan terlihat oleh pendaftar).', 'gagal');
    } else {
        $stmt = $conn->prepare('INSERT INTO jadwal_tutup (tanggal, sesi, jenis_layanan, alasan) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('siss', $tanggal, $sesi, $jenis, $alasan);
        $stmt->execute();

        $sql = 'SELECT COUNT(*), COALESCE(SUM(jumlah_pengunjung), 0) FROM pendaftaran WHERE tanggal_kunjungan = ?';
        $types = 's';
        $params = [$tanggal];
        if ($sesi !== null) { $sql .= ' AND sesi = ?'; $types .= 'i'; $params[] = $sesi; }
        if ($jenis !== null) { $sql .= ' AND jenis_layanan = ?'; $types .= 's'; $params[] = $jenis; }
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        [$rombongan, $orang] = $stmt->get_result()->fetch_row();
        $pesan = 'Jadwal ' . tanggal_indo($tanggal) . ' ditutup.';
        if ($rombongan > 0) {
            $pesan .= "\nPerhatian: sudah ada $rombongan rombongan ($orang orang) terdaftar pada jadwal ini. Hubungi mereka melalui WhatsApp dari Dashboard.";
        }
        flash($pesan, $rombongan > 0 ? 'gagal' : 'sukses');
    }
    redirect('jadwal.php');
}

$hari_ini = date('Y-m-d');
$stmt = $conn->prepare('SELECT * FROM jadwal_tutup WHERE tanggal >= ? ORDER BY tanggal, sesi');
$stmt->bind_param('s', $hari_ini);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Penutupan Jadwal';
$menu_aktif = 'jadwal';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
?>
<div class="grid lg:grid-cols-[380px_1fr] gap-4 items-start">
  <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">event_busy</span>Tutup Jadwal</h2>
    <p class="text-body-sm text-on-surface-variant">Jadwal rutin (Narapidana: Sel/Kam/Sab, Tahanan: Sen/Rab, penitipan setiap hari) berjalan otomatis. Gunakan ini untuk libur, razia, atau keadaan khusus.</p>
    <label class="block text-label-md">Tanggal<input type="date" name="tanggal" min="<?= $hari_ini ?>" required class="<?= $input ?>"></label>
    <label class="block text-label-md">Sesi
      <select name="sesi" class="<?= $input ?>">
        <option value="">Seharian (semua sesi)</option>
        <?php foreach (SESI_KUNJUNGAN as $no => $s): ?><option value="<?= $no ?>">Sesi <?= $no ?> (<?= e($s['label']) ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <label class="block text-label-md">Layanan
      <select name="jenis_layanan" class="<?= $input ?>">
        <option value="">Semua layanan</option>
        <?php foreach (JENIS_LAYANAN as $j): ?><option><?= e($j) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="block text-label-md">Alasan<input name="alasan" required maxlength="255" placeholder="mis. Libur Nasional" class="<?= $input ?>"></label>
    <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Tutup Jadwal</button>
  </form>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <h2 class="p-4 border-b border-surface-container text-title-md font-bold text-primary">Penutupan Mendatang</h2>
    <?php if (!$daftar): ?>
      <p class="p-6 text-center text-on-surface-variant">Tidak ada penutupan. Semua jadwal rutin berjalan normal.</p>
    <?php else: ?>
      <ul class="divide-y divide-surface-container">
        <?php foreach ($daftar as $t): ?>
          <li class="p-4 flex items-center justify-between gap-3">
            <div>
              <span class="block font-semibold text-primary"><?= e(tanggal_indo($t['tanggal'])) ?></span>
              <span class="text-body-sm text-on-surface-variant">
                <?= $t['sesi'] ? 'Sesi ' . (int)$t['sesi'] . ' (' . e(SESI_KUNJUNGAN[(int)$t['sesi']]['label']) . ')' : 'Seharian' ?>
                • <?= e($t['jenis_layanan'] ?? 'Semua layanan') ?> • <?= e($t['alasan']) ?>
              </span>
            </div>
            <form method="post" onsubmit="return confirm('Buka kembali jadwal ini?')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="h-9 px-3 rounded-lg bg-surface-container-high text-primary text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">delete</span>Buka lagi</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
