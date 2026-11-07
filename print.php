<?php
require_once __DIR__ . '/config.php';
pastikan_kolom_pendaftaran($conn);

$kode = strtoupper(trim($_GET['kode'] ?? ''));
$antrian = isset($_GET['antrian']);
if ($kode === '' || !($antrian ? boleh_lihat_bukti_checkin($kode) : boleh_lihat_bukti($kode))) {
    redirect('cek.php' . ($kode !== '' ? '?kode=' . urlencode($kode) : ''));
}

$stmt = $conn->prepare('SELECT p.*, w.nama_wbp, w.bin_binti, w.blok, w.kategori FROM pendaftaran p JOIN wbp w ON w.id = p.wbp_id WHERE p.kode_booking = ?');
$stmt->bind_param('s', $kode);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$d) {
    redirect('cek.php');
}
if ($antrian && $d['status_checkin'] !== 'Disetujui') {
    redirect(petugas_login() ? 'print.php?kode=' . urlencode($kode) : 'check-in.php');
}

$stmt = $conn->prepare('SELECT nama FROM pengikut WHERE pendaftaran_id = ? ORDER BY id');
$stmt->bind_param('i', $d['id']);
$stmt->execute();
$pengikut = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'nama');

$berkas_foto = $d['foto_file'] !== '' ? $d['foto_file'] : $d['dokumen_file'];
$ada_foto = (bool)preg_match('/\.(jpg|png)$/', $berkas_foto) && is_file(UPLOAD_DIR . $berkas_foto);
$judul_halaman = ($antrian ? 'Bukti Check-in ' : 'Bukti Pendaftaran ') . $kode;
$halaman_aktif = 'cek';
$baris = function ($label, $nilai) {
    return '<div class="baris-bukti flex gap-3 py-1.5 border-b border-surface-container"><span class="w-28 sm:w-36 shrink-0 text-on-surface-variant">' . e($label) . '</span><span class="min-w-0 break-words font-semibold text-primary">: ' . e($nilai) . '</span></div>';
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
    #bukti { font-size: 13px; line-height: 1.35; }
    #bukti .kepala-bukti { padding-top: 10px; padding-bottom: 10px; }
    #bukti .isi-bukti { padding: 12px 16px; }
    #bukti .atas-bukti { margin-bottom: 10px; }
    #bukti .baris-bukti { padding-top: 3px; padding-bottom: 3px; }
    #bukti .jadwal-bukti { margin-top: 10px; }
    #bukti .catatan-bukti { margin-top: 10px; }
    #bukti .nomor-besar { font-size: 52px; line-height: 56px; }
  }
</style>
<div class="max-w-xl mx-auto px-4 py-space-xl print:p-0">
  <div class="no-print flex items-center gap-3 mb-5 p-4 rounded-xl bg-[#ECFDF5] text-[#065F46]">
    <span class="material-symbols-outlined">check_circle</span>
    <span class="font-semibold"><?= $antrian ? 'Check-in disetujui. Cetak bukti ini lalu tunggu nomor antrian Anda dipanggil.' : 'Pendaftaran berhasil. Simpan atau cetak bukti ini dan tunjukkan di loket pendaftaran.' ?></span>
  </div>

  <article id="bukti" class="bg-white rounded-2xl shadow-xl overflow-hidden text-body-md">
    <header class="kepala-bukti bg-primary text-white px-5 py-4 flex items-center gap-3">
      <img src="<?= e(LOGO_URL) ?>" alt="" class="h-9 w-auto">
      <div class="flex-1">
        <span class="block text-label-sm text-secondary-fixed uppercase"><?= $antrian ? 'Bukti Check-in' : 'Bukti Pendaftaran' ?> <?= e($d['jenis_layanan']) ?></span>
        <span class="block font-bold">LAPAS KELAS IIA SUBANG</span>
      </div>
    </header>
    <div class="h-1 bg-secondary-fixed-dim"></div>

    <div class="isi-bukti p-5">
      <div class="atas-bukti flex gap-4 mb-5 items-center">
        <div class="flex-1 min-w-0 rounded-2xl border-2 border-secondary-fixed-dim bg-surface-bright p-4 flex flex-col justify-center text-center">
          <?php if ($antrian): ?>
            <span class="inline-block px-3 py-0.5 rounded-full bg-secondary-fixed/40 text-on-secondary-fixed text-label-sm uppercase self-center">Nomor Antrian</span>
            <div class="mt-1 nomor-besar text-[64px] leading-[72px] font-extrabold text-primary tabular"><?= (int)$d['nomor_antrian'] ?></div>
          <?php else: ?>
            <span class="inline-block px-3 py-0.5 rounded-full bg-secondary-fixed/40 text-on-secondary-fixed text-label-sm uppercase self-center">Kode Booking</span>
            <div class="mt-2 text-[clamp(13px,3.6vw,24px)] leading-8 font-extrabold tracking-wide text-primary tabular break-all"><?= e($d['kode_booking']) ?></div>
          <?php endif; ?>
        </div>
        <?php if ($ada_foto): ?>
          <img src="foto.php?kode=<?= urlencode($d['kode_booking']) ?>" alt="Foto identitas" style="width:30mm;height:40mm;object-fit:cover;object-position:center top" class="shrink-0">
        <?php else: ?>
          <div style="width:30mm;height:40mm" class="shrink-0 bg-surface-container flex items-center justify-center text-label-sm text-on-surface-variant text-center px-1">Foto tidak tersedia</div>
        <?php endif; ?>
      </div>

      <?php if ($antrian) echo $baris('Kode Booking', $d['kode_booking']); ?>
      <?= $baris('Nama Pengunjung', $d['nama_ketua']) ?>
      <?= $baris($d['jenis_identitas'] === 'KTP' ? 'NIK' : 'No. ' . $d['jenis_identitas'], $d['nomor_identitas']) ?>
      <?= $baris('Alamat', $d['alamat']) ?>
      <?= $baris('Nomor HP', $d['whatsapp']) ?>
      <?= $baris('Hubungan', $d['hubungan']) ?>
      <?= $baris('Jumlah Pengunjung', $d['jumlah_pengunjung'] . ' orang') ?>
      <div class="baris-bukti flex gap-3 py-1.5 border-b border-surface-container">
        <span class="w-28 sm:w-36 shrink-0 text-on-surface-variant">Nama-nama Pengikut</span>
        <span class="min-w-0 font-semibold text-primary flex gap-1"><span>:</span>
          <?php if (!$pengikut): ?><span>-</span><?php else: ?>
            <ul class="min-w-0"><?php foreach ($pengikut as $nama): ?><li class="break-words">• <?= e($nama) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </span>
      </div>
      <?= $baris('WBP', trim($d['nama_wbp'] . ' ' . $d['bin_binti']) . ' - Blok ' . ($d['blok'] ?: '-')) ?>

      <div class="jadwal-bukti grid grid-cols-2 gap-3 mt-4">
        <div class="rounded-xl bg-surface-container-low p-3">
          <span class="block text-label-sm text-on-surface-variant uppercase">Tanggal</span>
          <span class="font-bold text-primary"><?= e(tanggal_indo($d['tanggal_kunjungan'])) ?></span>
        </div>
        <div class="rounded-xl bg-surface-container-low p-3">
          <span class="block text-label-sm text-on-surface-variant uppercase">Sesi</span>
          <span class="font-bold text-primary tabular">Sesi <?= (int)$d['sesi'] ?> (<?= e(SESI_KUNJUNGAN[(int)$d['sesi']]['label']) ?> WIB)</span>
        </div>
      </div>

      <ul class="catatan-bukti mt-4 space-y-1 text-body-sm text-on-surface-variant">
        <?php if ($antrian): ?>
          <li>• Tunggu hingga nomor antrian Anda dipanggil petugas.</li>
          <li>• Tunjukkan kartu identitas asli seluruh rombongan kepada petugas.</li>
        <?php else: ?>
          <li>• Hadir 15 menit sebelum sesi dan tunjukkan kartu identitas asli seluruh rombongan.</li>
          <li>• Dilarang membawa HP, kamera, uang tunai berlebih, narkoba, dan senjata tajam.</li>
        <?php endif; ?>
        <li>• Layanan ini 100% gratis. Laporkan setiap pungutan kepada petugas.</li>
      </ul>
      <p class="mt-3 text-label-sm text-outline">
        <?= $antrian ? 'Check-in: ' . e(date('d/m/Y H:i', strtotime($d['waktu_putusan']))) : 'Didaftarkan: ' . e(date('d/m/Y H:i', strtotime($d['created_at']))) ?> WIB
      </p>
    </div>
  </article>

  <div class="no-print grid grid-cols-2 gap-3 mt-5">
    <button type="button" onclick="window.print()" class="h-12 rounded-lg bg-primary text-white font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span>Cetak Bukti (A5)</button>
    <button type="button" onclick="window.print()" class="h-12 rounded-lg bg-surface-container-high text-primary font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">download</span>Simpan PDF</button>
  </div>
  <?php if ($antrian): ?>
    <a href="check-in.php" class="no-print block text-center mt-4 text-label-lg text-primary underline">Kembali ke halaman check-in</a>
  <?php else: ?>
    <a href="register.php" class="no-print block text-center mt-4 text-label-lg text-primary underline">Daftarkan rombongan lain</a>
  <?php endif; ?>
</div>
<?php if ($antrian && isset($_GET['cetak'])): ?><script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
