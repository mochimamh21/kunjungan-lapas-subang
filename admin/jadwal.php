<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('tutup_jadwal');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    if (($_POST['aksi'] ?? '') === 'hari' && !boleh_akses('hari_layanan')) {
        flash('Hanya Super Admin yang dapat mengubah hari layanan rutin.', 'gagal');
        redirect('jadwal.php');
    }
    if (($_POST['aksi'] ?? '') === 'hari') {
        $baru = [];
        foreach (array_keys(HARI_LAYANAN_BAWAAN) as $i => $grup) {
            $dipilih = array_map('intval', (array)($_POST['hari'][$i] ?? []));
            $baru[$grup] = array_values(array_intersect(array_keys(NAMA_HARI), $dipilih));
        }
        $kosong = array_keys(array_filter($baru, fn($h) => !$h));
        if ($kosong) {
            flash('Pilih minimal satu hari untuk: ' . implode(', ', $kosong) . '. Untuk menutup sementara, gunakan formulir Tutup Jadwal.', 'gagal');
        } else {
            simpan_pengaturan_hari($conn, $baru);
            $ringkas = [];
            foreach ($baru as $grup => $hari) {
                $ringkas[] = "$grup: " . label_hari($hari);
            }
            catat_aksi($conn, 'hari_layanan_ubah', implode('; ', $ringkas));
            flash("Hari layanan rutin disimpan dan langsung berlaku di kalender pendaftaran.\n" . implode("\n", $ringkas)
                . "\nPendaftaran yang sudah ada tetap berlaku walaupun harinya diubah.");
        }
        redirect('jadwal.php');
    }
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        catat_aksi($conn, 'jadwal_ubah', 'Penutupan jadwal dihapus (id ' . (int)($_POST['id'] ?? 0) . ')');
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
        catat_aksi($conn, 'jadwal_ubah', 'Tutup ' . $tanggal
            . ($sesi !== null ? " sesi $sesi" : ' (seharian)')
            . ($jenis !== null ? " - $jenis" : '') . ' - ' . $alasan);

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

$hari_layanan = pengaturan_hari($conn);
$keterangan_grup = [
    'Narapidana' => ['assignment_ind', 'Kunjungan tatap muka WBP berstatus Narapidana'],
    'Tahanan' => ['shield_person', 'Kunjungan tatap muka WBP berstatus Tahanan'],
    'Penitipan Barang' => ['inventory_2', 'Penitipan barang/makanan untuk semua WBP'],
];

$judul_halaman = 'Pengaturan Jadwal';
$menu_aktif = 'jadwal';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
?>
<form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 mb-4">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="aksi" value="hari">
  <div class="flex flex-col md:flex-row md:items-start justify-between gap-3 mb-4">
    <div>
      <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">calendar_month</span>Hari Layanan Rutin</h2>
      <p class="text-body-sm text-on-surface-variant"><?= boleh_akses('hari_layanan') ? 'Centang hari yang bisa dipilih pengunjung di kalender. Berlaku setiap minggu.' : 'Hanya Super Admin yang dapat mengubah hari layanan rutin.' ?></p>
    </div>
    <?php if (boleh_akses('hari_layanan')): ?><button class="h-10 px-5 rounded-lg bg-primary text-white font-bold shrink-0">Simpan Hari Layanan</button><?php endif; ?>
  </div>
  <div class="space-y-3">
    <?php foreach (array_keys(HARI_LAYANAN_BAWAAN) as $i => $grup): [$ikon, $ket] = $keterangan_grup[$grup]; ?>
      <div class="grid grid-cols-1 lg:grid-cols-[260px_minmax(0,1fr)] gap-3 items-center rounded-xl bg-surface-container-low p-3">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-primary"><?= $ikon ?></span>
          <div><span class="block font-bold text-primary"><?= e($grup) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($ket) ?></span></div>
        </div>
        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
          <?php foreach (NAMA_HARI as $no => $nama): ?>
            <label class="flex items-center justify-center gap-1.5 h-10 rounded-lg border-2 border-surface-container-high bg-white cursor-pointer text-label-md has-[:checked]:border-primary has-[:checked]:bg-primary has-[:checked]:text-white">
              <input type="checkbox" name="hari[<?= $i ?>][]" value="<?= $no ?>" class="sr-only" <?= in_array($no, $hari_layanan[$grup], true) ? 'checked' : '' ?> <?= boleh_akses('hari_layanan') ? '' : 'disabled' ?>><?= e(substr($nama, 0, 3)) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</form>
<div class="grid grid-cols-1 lg:grid-cols-[380px_minmax(0,1fr)] gap-4 items-start">
  <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">event_busy</span>Tutup Jadwal</h2>
    <p class="text-body-sm text-on-surface-variant">Menutup tanggal atau sesi tertentu di luar hari layanan rutin di atas, misalnya untuk libur nasional, razia, atau keadaan khusus.</p>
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
