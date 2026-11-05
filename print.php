<?php
require_once __DIR__ . '/config.php';

$kode = strtoupper(trim($_GET['kode'] ?? ''));
if ($kode === '' || !boleh_lihat_bukti($kode)) {
    redirect('cek.php' . ($kode !== '' ? '?kode=' . urlencode($kode) : ''));
}

$stmt = $conn->prepare('SELECT p.*, w.nama_wbp, w.bin_binti, w.blok, w.kategori FROM pendaftaran p JOIN wbp w ON w.id = p.wbp_id WHERE p.kode_booking = ?');
$stmt->bind_param('s', $kode);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$d) {
    redirect('cek.php');
}

$stmt = $conn->prepare('SELECT nama FROM pengikut WHERE pendaftaran_id = ? ORDER BY id');
$stmt->bind_param('i', $d['id']);
$stmt->execute();
$pengikut = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'nama');

$judul_halaman = 'Bukti Pendaftaran ' . $kode;
$halaman_aktif = 'cek';
$baris = function ($label, $nilai) {
    return '<div class="flex gap-3 py-1.5 border-b border-surface-container"><span class="w-36 shrink-0 text-on-surface-variant">' . e($label) . '</span><span class="font-semibold text-primary">: ' . e($nilai) . '</span></div>';
};
require __DIR__ . '/includes/header.php';
?>
<style>
  @page { size: A5 portrait; margin: 8mm; }
  @media print {
    .no-print { display: none !important; }
    body, main { background: #fff !important; padding: 0 !important; }
    #bukti { box-shadow: none !important; border: 1px solid #c5c6cf !important; max-width: none !important; margin: 0 !important; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
<div class="max-w-xl mx-auto px-4 py-space-xl print:p-0">
  <div class="no-print flex items-center gap-3 mb-5 p-4 rounded-xl bg-[#ECFDF5] text-[#065F46]">
    <span class="material-symbols-outlined">check_circle</span>
    <span class="font-semibold">Pendaftaran berhasil. Simpan atau cetak bukti ini dan tunjukkan di loket pendaftaran.</span>
  </div>

  <article id="bukti" class="bg-white rounded-2xl shadow-xl overflow-hidden text-body-md">
    <header class="bg-primary text-white px-5 py-4 flex items-center gap-3">
      <img src="<?= e(LOGO_URL) ?>" alt="" class="h-9 w-auto">
      <div class="flex-1">
        <span class="block text-label-sm text-secondary-fixed uppercase">Bukti Pendaftaran <?= e($d['jenis_layanan']) ?></span>
        <span class="block font-bold">LAPAS KELAS IIA SUBANG</span>
      </div>
    </header>
    <div class="h-1 bg-secondary-fixed-dim"></div>

    <div class="p-5">
      <div class="rounded-2xl border-2 border-secondary-fixed-dim bg-surface-bright p-4 text-center mb-5">
        <span class="inline-block px-3 py-0.5 rounded-full bg-secondary-fixed/40 text-on-secondary-fixed text-label-sm uppercase">Kode Booking</span>
        <div class="mt-2 text-[28px] leading-9 font-extrabold tracking-wider text-primary tabular"><?= e($d['kode_booking']) ?></div>
      </div>

      <?= $baris('Nama Pengunjung', $d['nama_ketua']) ?>
      <?= $baris('Alamat', $d['alamat']) ?>
      <?= $baris('Nomor HP', $d['whatsapp']) ?>
      <?= $baris('Hubungan', $d['hubungan']) ?>
      <?= $baris('Jumlah Pengunjung', $d['jumlah_pengunjung'] . ' orang') ?>
      <div class="flex gap-3 py-1.5 border-b border-surface-container">
        <span class="w-36 shrink-0 text-on-surface-variant">Nama-nama Pengikut</span>
        <span class="font-semibold text-primary flex gap-1"><span>:</span>
          <?php if (!$pengikut): ?><span>-</span><?php else: ?>
            <ul><?php foreach ($pengikut as $nama): ?><li>• <?= e($nama) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </span>
      </div>
      <?= $baris('WBP', trim($d['nama_wbp'] . ' ' . $d['bin_binti']) . ' - Blok ' . ($d['blok'] ?: '-')) ?>

      <div class="grid grid-cols-2 gap-3 mt-4">
        <div class="rounded-xl bg-surface-container-low p-3">
          <span class="block text-label-sm text-on-surface-variant uppercase">Tanggal</span>
          <span class="font-bold text-primary"><?= e(tanggal_indo($d['tanggal_kunjungan'])) ?></span>
        </div>
        <div class="rounded-xl bg-surface-container-low p-3">
          <span class="block text-label-sm text-on-surface-variant uppercase">Sesi</span>
          <span class="font-bold text-primary tabular">Sesi <?= (int)$d['sesi'] ?> (<?= e(SESI_KUNJUNGAN[(int)$d['sesi']]['label']) ?> WIB)</span>
        </div>
      </div>

      <ul class="mt-4 space-y-1 text-body-sm text-on-surface-variant">
        <li>• Hadir 15 menit sebelum sesi dan tunjukkan kartu identitas asli seluruh rombongan.</li>
        <li>• Dilarang membawa HP, kamera, uang tunai berlebih, narkoba, dan senjata tajam.</li>
        <li>• Layanan ini 100% gratis. Laporkan setiap pungutan kepada petugas.</li>
      </ul>
      <p class="mt-3 text-label-sm text-outline">Didaftarkan: <?= e(date('d/m/Y H:i', strtotime($d['created_at']))) ?> WIB</p>
    </div>
  </article>

  <div class="no-print grid grid-cols-2 gap-3 mt-5">
    <button type="button" onclick="window.print()" class="h-12 rounded-lg bg-primary text-white font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span>Cetak Bukti (A5)</button>
    <button type="button" onclick="window.print()" class="h-12 rounded-lg bg-surface-container-high text-primary font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">download</span>Simpan PDF</button>
  </div>
  <a href="register.php" class="no-print block text-center mt-4 text-label-lg text-primary underline">Daftarkan rombongan lain</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
