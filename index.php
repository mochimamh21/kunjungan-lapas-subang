<?php
require_once __DIR__ . '/config.php';
$judul_halaman = 'Beranda Layanan Kunjungan';
$halaman_aktif = 'beranda';

$hari_ini = date('Y-m-d');
$batas_kuota = date('Y-m-d', strtotime('+' . BATAS_HARI_PENDAFTARAN . ' days'));
$daftar_tanggal = [$hari_ini => 'Hari Ini', date('Y-m-d', strtotime('+1 day')) => 'Besok'];
$tanggal_pilihan = $_GET['tanggal'] ?? '';
if (!DateTime::createFromFormat('Y-m-d', $tanggal_pilihan) || $tanggal_pilihan < $hari_ini || $tanggal_pilihan > $batas_kuota) {
    $tanggal_pilihan = '';
}
if ($tanggal_pilihan !== '' && !isset($daftar_tanggal[$tanggal_pilihan])) {
    $daftar_tanggal[$tanggal_pilihan] = explode(' ', tanggal_indo($tanggal_pilihan), 3)[0] . ' ' . (int)date('j', strtotime($tanggal_pilihan)) . '/' . (int)date('n', strtotime($tanggal_pilihan));
}
$tab_aktif = $tanggal_pilihan !== '' ? array_search($tanggal_pilihan, array_keys($daftar_tanggal), true) : 0;

$hari_kuota = [];
foreach ($daftar_tanggal as $tanggal => $label) {
    $iso = (int)date('N', strtotime($tanggal));
    $kategori = kategori_kunjungan_pada($conn, $iso);
    $jenis = $kategori ? 'Kunjungan' : 'Penitipan Barang';
    $libur = !$kategori && !in_array($iso, hari_diizinkan($conn, 'Penitipan Barang', null), true);
    $terisi = kuota_terisi($conn, $tanggal, $tanggal, $jenis)[$tanggal] ?? [];
    $tutup = jadwal_ditutup($conn, $tanggal, $tanggal, $jenis)[$tanggal] ?? [];
    $hari_kuota[] = compact('label', 'tanggal', 'kategori', 'jenis', 'libur', 'terisi', 'tutup');
}
$hari_layanan = pengaturan_hari($conn);

require __DIR__ . '/includes/header.php';
?>
<div class="flex flex-col w-full">
<!-- HERO PRESTIGE SECTION (Navy & State Gold) -->
<section class="relative w-full bg-primary text-on-primary overflow-hidden pt-space-xl pb-24 rounded-b-[2rem] shadow-xl">
<!-- Ambient Gold & Deep Tint Glows -->
<div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-secondary-fixed/10 blur-3xl pointer-events-none"></div>
<div class="absolute -bottom-24 -left-20 w-80 h-80 rounded-full bg-primary-container/40 blur-2xl pointer-events-none"></div>
<div class="max-w-7xl mx-auto px-margin relative z-10">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-center">
<!-- Main Pitch -->
<div class="lg:col-span-8 space-y-space-md">
<div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-secondary-container/20 border border-secondary-fixed/30 backdrop-blur-md">
<span class="w-2 h-2 rounded-full bg-secondary-fixed animate-ping"></span>
<span class="font-label-sm text-label-sm text-secondary-fixed font-bold tracking-wider uppercase">Pelayanan Publik Terintegrasi SPBE • Zero Pungli</span>
</div>
<h1 class="font-headline-xl text-headline-xl text-white font-extrabold tracking-tight leading-tight">
            Sistem Informasi &amp; Pendaftaran Kunjungan Tatap Muka
            <span class="block text-secondary-fixed mt-1">Lapas Kelas IIA Subang</span>
</h1>
<p class="font-body-lg text-body-lg text-on-primary-container max-w-2xl leading-relaxed">
            Kementerian Imigrasi dan Pemasyarakatan Republik Indonesia — Memberikan kepastian jadwal, kenyamanan keluarga warga binaan, serta pelayanan kunjungan yang transparan, humanis, aman, dan akuntabel.
          </p>
<!-- CTAs -->
<div class="pt-space-sm flex flex-wrap items-center gap-space-md">
<a class="inline-flex items-center justify-center gap-3 px-6 py-3.5 bg-secondary-fixed hover:bg-secondary-fixed-dim text-on-secondary-fixed font-title-md text-title-md font-bold rounded-xl shadow-lg transition-all transform hover:-translate-y-0.5 active:translate-y-0" href="register.php">
<span class="material-symbols-outlined text-title-lg">how_to_reg</span>
<span class="">Daftar Kunjungan Sekarang</span>
<span class="material-symbols-outlined text-title-md">arrow_forward</span>
</a>
<a class="inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-white/10 hover:bg-white/20 text-white text-title-md font-bold rounded-xl transition-colors" href="cek.php">
<span class="material-symbols-outlined">confirmation_number</span>
<span>Cek &amp; Cetak Bukti</span>
</a>
</div>
</div>
<!-- Official Seal / Visual Emblem Card -->
<div class="lg:col-span-4 flex justify-center">
<div class="relative group p-6 rounded-2xl bg-gradient-to-b from-primary-container/80 to-primary-container/30 backdrop-blur-md shadow-2xl flex flex-col items-center text-center max-w-xs w-full">
<div class="w-36 h-36 rounded-full p-2 bg-gradient-to-br from-secondary-fixed via-secondary to-primary-container shadow-inner flex items-center justify-center mb-4">
<?php if (LOGO_KUSTOM): ?>
<img class="w-32 h-32 rounded-full object-contain bg-white p-3 shadow-md" alt="Logo Lapas Kelas IIA Subang" src="<?= e(LOGO_URL) ?>">
<?php else: ?>
<img class="w-32 h-32 rounded-full object-cover shadow-md" alt="Lambang Lapas Kelas IIA Subang" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDs7rXRBSzyEh8tXFoPRkdcPvy4GpaHmZCS_v4ik8rxXphG_zdzjtLPmwi4vqjYpKISYI9BSo5qL04sNedA1RmS7N1kbNApmLEQvcaGeZmilY2D8onL6dtDZez4Gfn-bFOYqMLlZpX4kYFTMJiO2Ah5hGoyashdBfQSfCpJn955X2aApEUfqs3uwL51LmvEnOEygv8dGjPx8wSedGiFCPB3ZDLmSrmFsujgGCr-iZY">
<?php endif; ?>
</div>
<span class="font-title-sm text-title-md text-secondary-fixed font-bold tracking-tight">Kemenimipas RI</span>
<span class="font-body-sm text-body-sm text-on-primary-container mt-0.5">Lembaga Pemasyarakatan Kelas IIA Subang</span>
<div class="w-full mt-4 pt-3 flex items-center justify-center gap-2 text-label-sm font-label-sm text-secondary-fixed bg-primary/40 rounded-lg py-1.5 px-3">
<span class="material-symbols-outlined text-label-md">shield</span>
<span class="">Zona Integritas Wilayah Bebas dari Korupsi</span>
</div>
</div>
</div>
</div>
<!-- Quick Operational Metrics Strip -->
<div class="mt-14 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-space-md">
<div class="p-4 rounded-xl bg-primary-container/50 backdrop-blur-sm flex items-center gap-3.5 shadow-sm">
<div class="w-11 h-11 rounded-lg bg-secondary-fixed/20 flex items-center justify-center text-secondary-fixed shrink-0">
<span class="material-symbols-outlined text-headline-sm">groups</span>
</div>
<div class="min-w-0">
<span class="block font-headline-sm text-headline-sm text-white font-extrabold leading-none">10 Orang</span>
<span class="block font-body-sm text-body-sm text-on-primary-container leading-snug">Kapasitas Maks per Sesi</span>
</div>
</div>
<div class="p-4 rounded-xl bg-primary-container/50 backdrop-blur-sm flex items-center gap-3.5 shadow-sm">
<div class="w-11 h-11 rounded-lg bg-secondary-fixed/20 flex items-center justify-center text-secondary-fixed shrink-0">
<span class="material-symbols-outlined text-headline-sm">badge</span>
</div>
<div class="min-w-0">
<span class="block font-headline-sm text-headline-sm text-white font-extrabold leading-none">Maks. 5</span>
<span class="block font-body-sm text-body-sm text-on-primary-container leading-snug">Pengunjung / Rombongan</span>
</div>
</div>
<div class="p-4 rounded-xl bg-primary-container/50 backdrop-blur-sm flex items-center gap-3.5 shadow-sm">
<div class="w-11 h-11 rounded-lg bg-secondary-fixed/20 flex items-center justify-center text-secondary-fixed shrink-0">
<span class="material-symbols-outlined text-headline-sm">nest_clock_farsight_analog</span>
</div>
<div class="min-w-0">
<span class="block font-headline-sm text-headline-sm text-white font-extrabold leading-none">4 Sesi / Hari</span>
<span class="block font-body-sm text-body-sm text-on-primary-container leading-snug">08.00 s/d 11.00 WIB</span>
</div>
</div>
<div class="p-4 rounded-xl bg-primary-container/50 backdrop-blur-sm flex items-center gap-3.5 shadow-sm">
<div class="w-11 h-11 rounded-lg bg-secondary-fixed/20 flex items-center justify-center text-secondary-fixed shrink-0">
<span class="material-symbols-outlined text-headline-sm">volunteer_activism</span>
</div>
<div class="min-w-0">
<span class="block font-headline-sm text-headline-sm text-white font-extrabold leading-none">100% Gratis</span>
<span class="block font-body-sm text-body-sm text-on-primary-container leading-snug">Tanpa Pungutan Biaya</span>
</div>
</div>
</div>
</div>
</section>
<!-- KUOTA & JADWAL (data asli) -->
<section id="kuota" class="max-w-7xl mx-auto w-full px-4 md:px-margin -mt-10 relative z-20 scroll-mt-32">
<div class="bg-surface-container-lowest rounded-2xl shadow-xl p-6 lg:p-8">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6">
<div>
<div class="flex items-center gap-2 text-secondary text-label-md uppercase font-bold tracking-wider">
<span class="material-symbols-outlined text-[18px]">query_builder</span>
<span>Pemantauan Langsung Kuota &amp; Jadwal</span>
</div>
<h2 class="text-headline-md text-primary font-bold mt-1">Status Kuota Kunjungan</h2>
</div>
<div class="flex flex-wrap items-center gap-2">
<div class="inline-flex p-1 bg-surface-container-low rounded-xl">
<?php foreach ($hari_kuota as $i => $h): ?>
<button type="button" data-kuota-tab="<?= $i ?>" onclick="toggleQuotaTab('<?= $i ?>')" class="px-4 py-2 rounded-lg text-label-md font-bold transition-all <?= $i === $tab_aktif ? 'bg-primary text-on-primary' : 'text-on-surface-variant' ?>"><?= e($h['label']) ?></button>
<?php endforeach; ?>
</div>
<form method="get" action="index.php#kuota" class="flex items-center gap-2 h-11 px-3 rounded-xl bg-surface-container-low">
<label for="tanggal-kuota" class="flex items-center gap-1 text-label-md text-on-surface-variant"><span class="material-symbols-outlined text-[18px]">calendar_month</span>Pilih tanggal</label>
<input id="tanggal-kuota" type="date" name="tanggal" value="<?= e($tanggal_pilihan) ?>" min="<?= $hari_ini ?>" max="<?= $batas_kuota ?>" class="bg-transparent text-label-lg text-primary font-semibold focus:outline-none" onchange="if (this.value) this.form.submit()">
<noscript><button class="text-label-md text-primary underline">Lihat</button></noscript>
</form>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
<div class="p-3.5 rounded-xl bg-surface-container-low flex items-start gap-3">
<span class="material-symbols-outlined text-headline-sm text-primary mt-0.5">assignment_ind</span>
<div>
<span class="block text-title-md text-primary font-bold">Kunjungan Narapidana</span>
<span class="text-body-sm text-on-surface-variant"><?= e(label_hari($hari_layanan['Narapidana'])) ?></span>
<span class="inline-block mt-1 px-2 py-0.5 bg-primary/10 text-primary text-label-sm rounded-md font-bold">Sesi 1 s/d 4 (08.00 - 11.45 WIB)</span>
</div>
</div>
<div class="p-3.5 rounded-xl bg-surface-container-low flex items-start gap-3">
<span class="material-symbols-outlined text-headline-sm text-primary mt-0.5">shield_person</span>
<div>
<span class="block text-title-md text-primary font-bold">Kunjungan Tahanan</span>
<span class="text-body-sm text-on-surface-variant"><?= e(label_hari($hari_layanan['Tahanan'])) ?></span>
<span class="inline-block mt-1 px-2 py-0.5 bg-secondary-container/40 text-on-secondary-container text-label-sm rounded-md font-bold">Wajib Bawa Surat Izin Penahan</span>
</div>
</div>
<div class="p-3.5 rounded-xl bg-surface-container-low flex items-start gap-3">
<span class="material-symbols-outlined text-headline-sm text-secondary mt-0.5">inventory_2</span>
<div>
<span class="block text-title-md text-primary font-bold">Penitipan Barang &amp; Makanan</span>
<span class="text-body-sm text-on-surface-variant"><?= e(label_hari($hari_layanan['Penitipan Barang'])) ?></span>
<span class="inline-block mt-1 px-2 py-0.5 bg-surface-container-highest text-on-surface text-label-sm rounded-md font-bold">Pemeriksaan X-Ray</span>
</div>
</div>
</div>
<?php foreach ($hari_kuota as $i => $h): ?>
<div data-kuota-panel="<?= $i ?>" class="<?= $i === $tab_aktif ? '' : 'hidden' ?>">
<p class="text-body-md text-on-surface-variant mb-3"><strong class="text-primary"><?= e(tanggal_indo($h['tanggal'])) ?></strong> —
<?php if ($h['libur']): ?>Tidak ada layanan kunjungan maupun penitipan barang.<?php elseif ($h['kategori']): ?>Kunjungan tatap muka <?= e(implode(' & ', $h['kategori'])) ?><?php else: ?>Tidak ada kunjungan tatap muka. Kuota di bawah untuk penitipan barang.<?php endif; ?></p>
<?php if (!$h['libur']): ?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<?php foreach (SESI_KUNJUNGAN as $no => $sesi):
    $sisa = max(0, KUOTA_PER_SESI - ($h['terisi'][$no] ?? 0));
    $alasan = isset($h['tutup'][0]) || isset($h['tutup'][$no]) ? 'Ditutup' : (sesi_sudah_lewat($h['tanggal'], $no) ? 'Selesai' : ($sisa === 0 ? 'Penuh' : null));
    $persen = (int)round((KUOTA_PER_SESI - $sisa) / KUOTA_PER_SESI * 100);
?>
<div class="p-4 rounded-xl bg-surface-bright flex flex-col justify-between shadow-sm">
<div>
<div class="flex items-center justify-between mb-2">
<span class="text-label-sm uppercase font-bold text-on-surface-variant">Sesi 0<?= $no ?></span>
<span class="px-2.5 py-0.5 rounded-full text-label-sm font-bold <?= $alasan ? 'bg-error-container text-on-error-container' : ($sisa <= 3 ? 'bg-secondary-fixed/30 text-on-secondary-fixed' : 'bg-surface-container-high text-primary') ?>"><?= $alasan ?: ($sisa <= 3 ? 'Sisa Sedikit' : 'Tersedia') ?></span>
</div>
<span class="text-headline-sm font-extrabold tabular <?= $alasan ? 'text-on-surface-variant' : 'text-primary' ?>"><?= e($sesi['label']) ?></span>
<span class="block text-body-sm text-on-surface-variant mt-0.5">WIB</span>
</div>
<div class="mt-4 pt-3 space-y-2">
<div class="flex items-center justify-between text-body-sm font-semibold">
<span class="text-on-surface-variant">Sisa Kuota:</span>
<span class="font-bold tabular <?= $alasan ? 'text-error' : 'text-primary' ?>"><?= $sisa ?> dari <?= KUOTA_PER_SESI ?> Orang</span>
</div>
<div class="w-full h-2.5 bg-surface-container-highest rounded-full overflow-hidden">
<div class="h-full rounded-full <?= $sisa === 0 ? 'bg-error' : ($sisa <= 3 ? 'bg-secondary-fixed-dim' : 'bg-primary') ?>" style="width: <?= $persen ?>%;"></div>
</div>
<?php if ($alasan): ?>
<span class="block w-full text-center py-2 bg-surface-container-high text-outline text-label-md rounded-lg font-bold mt-2">Tidak Tersedia</span>
<?php else: ?>
<a class="block w-full text-center py-2 bg-primary hover:bg-primary-container text-white text-label-md rounded-lg font-bold transition-colors mt-2" href="register.php">Daftar Sesi Ini</a>
<?php endif; ?>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
</section>
<!-- ZERO HALINAR / ANTI-PUNGLI ANNOUNCEMENT BANNER -->
<section class="max-w-7xl mx-auto w-full px-margin mt-10">
<div class="p-6 md:p-8 rounded-2xl bg-gradient-to-r from-primary to-primary-container text-on-primary flex flex-col md:flex-row items-center justify-between gap-6 shadow-lg">
<div class="flex items-start md:items-center gap-4">
<div class="w-14 h-14 rounded-2xl bg-secondary-fixed/20 flex items-center justify-center shrink-0 text-secondary-fixed shadow-inner">
<span class="material-symbols-outlined text-headline-md font-bold">gavel</span>
</div>
<div class="space-y-1">
<div class="flex items-center gap-2">
<span class="px-2.5 py-0.5 rounded-md bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-extrabold tracking-wide uppercase">Pemberitahuan Resmi</span>
<span class="font-label-md text-label-md text-secondary-fixed font-bold">KEMENIMIPAS RI</span>
</div>
<h3 class="font-headline-sm text-headline-sm font-extrabold text-white">Layanan Pendaftaran &amp; Kunjungan 100% GRATIS</h3>
<p class="font-body-md text-body-md text-on-primary-container max-w-2xl leading-relaxed">
            Tidak dipungut biaya sepeser pun. Komitmen Zona Integritas Lapas Kelas IIA Subang: <strong>Zero Pungli, Zero Halinar (HP, Pungli, &amp; Narkoba)</strong>. Laporkan segala bentuk pemerasan melalui Unit Pengaduan Masyarakat resmi.
          </p>
</div>
</div>
<div class="flex flex-col sm:flex-row items-center gap-3 shrink-0 w-full md:w-auto">
<a class="w-full sm:w-auto px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 transition-colors" href="tel:0812SUBANGPAS">
<span class="material-symbols-outlined text-secondary-fixed text-title-md">support_agent</span>
<span class="">Hotline Pengaduan</span>
</a>
</div>
</div>
</section>
<!-- 4-STEP PROCEDURE SECTION -->
<section class="max-w-7xl mx-auto w-full px-margin mt-16">
<div class="text-center max-w-3xl mx-auto space-y-2 mb-12">
<span class="font-label-sm text-label-sm font-bold text-secondary tracking-widest uppercase">Prosedur Kunjungan Tatap Muka</span>
<h2 class="font-headline-lg text-headline-lg text-primary font-extrabold">4 Langkah Mudah Melakukan Kunjungan</h2>
<p class="font-body-lg text-body-lg text-on-surface-variant">
        Proses pendaftaran mandiri cepat tanpa perlu antre panjang di ruang tunggu pendaftaran manual loket lapas.
      </p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
<!-- Step 1 -->
<div class="p-6 rounded-2xl bg-surface-container-lowest shadow-md flex flex-col justify-between hover:-translate-y-1 transition-transform relative overflow-hidden group">
<div class="absolute top-0 right-0 w-24 h-24 bg-primary/5 rounded-bl-full pointer-events-none transition-transform group-hover:scale-110"></div>
<div>
<div class="flex items-center justify-between mb-5">
<div class="w-12 h-12 rounded-xl bg-primary text-secondary-fixed flex items-center justify-center shadow-md">
<span class="material-symbols-outlined text-headline-sm">edit_document</span>
</div>
<span class="font-headline-md text-headline-md font-extrabold text-surface-container-highest">01</span>
</div>
<h3 class="font-title-lg text-title-lg font-bold text-primary mb-2">Isi Form &amp; Verifikasi WBP</h3>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
            Isi data pengunjung utama dan rombongan (maks. 5 orang), cari WBP berdasarkan nama lengkap dan bin/binti, lalu unggah foto identitas.
          </p>
</div>
<div class="mt-6 pt-4 border-t border-surface-container flex items-center gap-2 text-label-sm font-label-sm font-bold text-secondary">
<span class="material-symbols-outlined text-label-md">person_search</span>
<span class="">Pengecekan Status WBP Otomatis</span>
</div>
</div>
<!-- Step 2 -->
<div class="p-6 rounded-2xl bg-surface-container-lowest shadow-md flex flex-col justify-between hover:-translate-y-1 transition-transform relative overflow-hidden group">
<div class="absolute top-0 right-0 w-24 h-24 bg-primary/5 rounded-bl-full pointer-events-none transition-transform group-hover:scale-110"></div>
<div>
<div class="flex items-center justify-between mb-5">
<div class="w-12 h-12 rounded-xl bg-primary-container text-white flex items-center justify-center shadow-md">
<span class="material-symbols-outlined text-headline-sm">calendar_month</span>
</div>
<span class="font-headline-md text-headline-md font-extrabold text-surface-container-highest">02</span>
</div>
<h3 class="font-title-lg text-title-lg font-bold text-primary mb-2">Pilih Jadwal &amp; Sesi</h3>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
            Kalender hanya menampilkan hari sesuai kategori WBP (Narapidana atau Tahanan) atau setiap hari untuk penitipan barang. Pilih sesi yang kuotanya masih tersedia.
          </p>
</div>
<div class="mt-6 pt-4 border-t border-surface-container flex items-center gap-2 text-label-sm font-label-sm font-bold text-secondary">
<span class="material-symbols-outlined text-label-md">groups</span>
<span class="">Maks. 10 Orang per Sesi</span>
</div>
</div>
<!-- Step 3 -->
<div class="p-6 rounded-2xl bg-surface-container-lowest shadow-md flex flex-col justify-between hover:-translate-y-1 transition-transform relative overflow-hidden group">
<div class="absolute top-0 right-0 w-24 h-24 bg-secondary-fixed/20 rounded-bl-full pointer-events-none transition-transform group-hover:scale-110"></div>
<div>
<div class="flex items-center justify-between mb-5">
<div class="w-12 h-12 rounded-xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center shadow-md">
<span class="material-symbols-outlined text-headline-sm">confirmation_number</span>
</div>
<span class="font-headline-md text-headline-md font-extrabold text-surface-container-highest">03</span>
</div>
<h3 class="font-title-lg text-title-lg font-bold text-primary mb-2">Dapatkan Kode Booking Resmi</h3>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
            Kode booking langsung terbit setelah formulir dikirim. Cetak bukti ukuran A5 atau simpan sebagai PDF.
          </p>
</div>
<div class="mt-6 pt-4 border-t border-surface-container flex items-center gap-2 text-label-sm font-label-sm font-bold text-primary">
<span class="material-symbols-outlined text-label-md">bookmark</span>
<span class="">Simpan Nomor Registrasi / Kode Booking</span>
</div>
</div>
<!-- Step 4 -->
<div class="p-6 rounded-2xl bg-surface-container-lowest shadow-md flex flex-col justify-between hover:-translate-y-1 transition-transform relative overflow-hidden group">
<div class="absolute top-0 right-0 w-24 h-24 bg-primary/5 rounded-bl-full pointer-events-none transition-transform group-hover:scale-110"></div>
<div>
<div class="flex items-center justify-between mb-5">
<div class="w-12 h-12 rounded-xl bg-primary text-secondary-fixed flex items-center justify-center shadow-md">
<span class="material-symbols-outlined text-headline-sm">sensor_door</span>
</div>
<span class="font-headline-md text-headline-md font-extrabold text-surface-container-highest">04</span>
</div>
<h3 class="font-title-lg text-title-lg font-bold text-primary mb-2">Tunjukkan KTP Asli &amp; Kode Booking di Petugas Loket</h3>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
            Hadir 15 menit sebelum sesi di Lapas Subang, verifikasi Kode Booking dan KTP asli kepada petugas loket, lalu ikuti pemeriksaan badan &amp; barang.
          </p>
</div>
<div class="mt-6 pt-4 border-t border-surface-container flex items-center gap-2 text-label-sm font-label-sm font-bold text-secondary">
<span class="material-symbols-outlined text-label-md">login</span>
<span class="">P2U &amp; Ruang Kunjungan</span>
</div>
</div>
</div>
</section>
<!-- QUICK CHECK & ON-SITE VERIFICATION SHORTCUT -->

<!-- RULES, DRESS CODE, & STRICT PROHIBITIONS -->
<section id="tata-tertib" class="max-w-7xl mx-auto w-full px-margin mt-16 scroll-mt-32">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
<!-- Rules & Requirements Card -->
<div class="lg:col-span-6 bg-surface-container-lowest p-6 lg:p-8 rounded-2xl shadow-md space-y-5">
<div class="flex items-center gap-3">
<div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
<span class="material-symbols-outlined text-title-lg">fact_check</span>
</div>
<div>
<h3 class="font-headline-sm text-headline-sm font-bold text-primary">Ketentuan &amp; Syarat Kunjungan</h3>
<span class="font-body-sm text-body-sm text-on-surface-variant">Standar Operasional Prosedur (SOP) Lapas Kelas IIA Subang</span>
</div>
</div>
<ul class="space-y-3 font-body-md text-body-md text-on-surface">
<li class="flex items-start gap-3 p-3 rounded-xl bg-surface-bright">
<span class="material-symbols-outlined text-secondary shrink-0 mt-0.5">check_circle</span>
<span class=""><strong>Kartu Identitas Resmi:</strong> Pengunjung dewasa wajib membawa KTP Elektronik asli / KK asli / Surat Izin Penahanan sah dari instansi berwenang.</span>
</li>
<li class="flex items-start gap-3 p-3 rounded-xl bg-surface-bright">
<span class="material-symbols-outlined text-secondary shrink-0 mt-0.5">check_circle</span>
<span class=""><strong>Batas Jumlah Pengunjung:</strong> Maksimal 5 orang per rombongan (termasuk anak-anak dan balita) demi kenyamanan dan kapasitas aula.</span>
</li>
<li class="flex items-start gap-3 p-3 rounded-xl bg-surface-bright">
<span class="material-symbols-outlined text-secondary shrink-0 mt-0.5">check_circle</span>
<span class=""><strong>Tata Busana Sopan:</strong> Wajib mengenakan pakaian rapi, kemeja/kaos berkerah, celana panjang sopan. Dilarang celana pendek, pakaian transparan, atau sandal jepit.</span>
</li>
<li class="flex items-start gap-3 p-3 rounded-xl bg-surface-bright">
<span class="material-symbols-outlined text-secondary shrink-0 mt-0.5">check_circle</span>
<span class=""><strong>Waktu Kedatangan:</strong> Hadir selambatnya 15 menit sebelum sesi kunjungan dimulai untuk proses cetak kartu tanda pengenal tamu lapas.</span>
</li>
</ul>
</div>
<!-- Strict Prohibitions (Warning/Halinar) Card -->
<div class="lg:col-span-6 bg-error-container/20 p-6 lg:p-8 rounded-2xl shadow-md space-y-5">
<div class="flex items-center gap-3">
<div class="w-10 h-10 rounded-xl bg-error text-on-error flex items-center justify-center">
<span class="material-symbols-outlined text-title-lg">warning</span>
</div>
<div>
<h3 class="font-headline-sm text-headline-sm font-bold text-error">Larangan Tegas di Dalam Lapas</h3>
<span class="font-body-sm text-body-sm text-on-error-container">Sanksi Pidana Sesuai UU No. 22 Tahun 2022 tentang Pemasyarakatan</span>
</div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
<div class="p-3.5 rounded-xl bg-surface-container-lowest shadow-sm flex items-start gap-3">
<span class="material-symbols-outlined text-error shrink-0 mt-0.5">phonelink_erase</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary">Handphone &amp; Kamera</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Wajib disimpan di loker penitipan sebelum pintu P2U.</span>
</div>
</div>
<div class="p-3.5 rounded-xl bg-surface-container-lowest shadow-sm flex items-start gap-3">
<span class="material-symbols-outlined text-error shrink-0 mt-0.5">payments</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary">Uang Tunai Berlebih</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Dilarang membawa uang tunai ke dalam aula kunjungan.</span>
</div>
</div>
<div class="p-3.5 rounded-xl bg-surface-container-lowest shadow-sm flex items-start gap-3">
<span class="material-symbols-outlined text-error shrink-0 mt-0.5">block</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary">Narkoba &amp; Obat Terlarang</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Tindakan pidana &amp; langsung diserahkan kepada pihak kepolisian.</span>
</div>
</div>
<div class="p-3.5 rounded-xl bg-surface-container-lowest shadow-sm flex items-start gap-3">
<span class="material-symbols-outlined text-error shrink-0 mt-0.5">crisis_alert</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary">Senjata Tajam &amp; Api</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Pemeriksaan metal detector ketat pada gerbang pemeriksaan.</span>
</div>
</div>
</div>
<!-- Warning Callout Box -->
<div class="p-4 rounded-xl bg-surface-container-lowest flex items-center gap-3">
<span class="material-symbols-outlined text-error text-headline-sm shrink-0">report</span>
<p class="font-body-sm text-body-sm text-on-surface leading-snug">
            Segala bentuk pelanggaran larangan di atas akan berakibat pencabutan hak kunjungan selama 6 bulan berturut-turut bagi Warga Binaan terkait.
          </p>
</div>
</div>
</div>
</section>
<!-- FACILITY SHOWCASE & LOCATION CARD -->
<section class="max-w-7xl mx-auto w-full px-margin mt-16 mb-6">
<div class="bg-surface-container-lowest rounded-2xl shadow-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">
<!-- Media Area -->
<div class="lg:col-span-5 relative min-h-[300px]">
<img class="absolute inset-0 w-full h-full object-cover" alt="<?= e(situs('foto_judul')) ?>" src="<?= e(gambar_situs('lokasi') ?? 'https://lh3.googleusercontent.com/aida-public/AB6AXuDHXDqlkV_X3E-85gGyorGjg6jlVn41dK-N7O3b-BMI02TPFaYAX-Bvcw-26b1qZ2yPHPe6BUICMrV_dw3YnbwIYblUonIwm1v7LYmjzIjt-ftkkQOyTYxlAEI77vXntFxHXQ3kQ_oIaqQqr4UaMcYViaVdAD4-1iD_zibRQUUISojHgOowKoSlCz1D32kKS1afvbcyKKZj_kSZtkMKUD5lpxSbOpx3uMdu5uCB-sU') ?>">
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-transparent to-transparent flex items-end p-6">
<div class="text-white space-y-1">
<span class="px-2 py-0.5 bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold rounded"><?= e(situs('foto_label')) ?></span>
<h4 class="font-title-lg text-title-lg font-bold"><?= e(situs('foto_judul')) ?></h4>
</div>
</div>
</div>
<!-- Info & Direct Access Area -->
<div class="lg:col-span-7 p-6 lg:p-8 flex flex-col justify-between space-y-6">
<div>
<div class="flex items-center gap-2 text-secondary font-label-md text-label-md uppercase font-bold tracking-wider">
<span class="material-symbols-outlined text-label-lg">pin_drop</span>
<span class="">Lokasi Unit Layanan</span>
</div>
<h3 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= e(situs('lokasi_judul')) ?></h3>
<p class="font-body-md text-body-md text-on-surface-variant mt-2 leading-relaxed">
            Beralamat di <strong><?= e(situs('alamat')) ?></strong>. <?= e(situs('lokasi_keterangan')) ?>
          </p>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
<div class="p-3 rounded-xl bg-surface-bright flex items-center gap-3">
<span class="material-symbols-outlined text-primary text-headline-sm">baby_changing_station</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary"><?= e(situs('fasilitas1_judul')) ?></span>
<span class="font-body-sm text-body-sm text-on-surface-variant"><?= e(situs('fasilitas1_ket')) ?></span>
</div>
</div>
<div class="p-3 rounded-xl bg-surface-bright flex items-center gap-3">
<span class="material-symbols-outlined text-primary text-headline-sm">accessible</span>
<div>
<span class="block font-title-sm text-title-md font-bold text-primary"><?= e(situs('fasilitas2_judul')) ?></span>
<span class="font-body-sm text-body-sm text-on-surface-variant"><?= e(situs('fasilitas2_ket')) ?></span>
</div>
</div>
</div>
<div class="flex flex-wrap items-center gap-4 pt-2">
<a class="px-5 py-2.5 rounded-xl bg-primary text-white font-label-md text-label-md font-bold flex items-center gap-2 hover:bg-primary-container transition-colors shadow-sm" href="<?= e(situs('maps_url')) ?>" rel="noopener noreferrer" target="_blank">
<span class="material-symbols-outlined text-title-md">directions</span>
<span class="">Petunjuk Arah Google Maps</span>
</a>
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-label-md text-secondary">call</span>
            Petugas Meja Informasi: <?= e(situs('telepon')) ?>
          </span>
</div>
</div>
</div>
</section>
</div>
</div>
<script>
  function toggleQuotaTab(tab) {
    document.querySelectorAll('[data-kuota-panel]').forEach(function (el) {
      el.classList.toggle('hidden', el.dataset.kuotaPanel !== tab);
    });
    document.querySelectorAll('[data-kuota-tab]').forEach(function (el) {
      var aktif = el.dataset.kuotaTab === tab;
      el.classList.toggle('bg-primary', aktif);
      el.classList.toggle('text-on-primary', aktif);
      el.classList.toggle('text-on-surface-variant', !aktif);
    });
  }
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
