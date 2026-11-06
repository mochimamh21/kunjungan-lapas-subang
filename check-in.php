<?php
require_once __DIR__ . '/config.php';
$judul_halaman = 'Check-in Kunjungan';
$halaman_aktif = 'checkin';
$batas_menit = CHECKIN_BATAS_MENIT;
require __DIR__ . '/includes/header.php';
?>
<div class="max-w-2xl mx-auto px-4 py-space-xl">
  <div class="text-center mb-6">
    <span class="inline-flex w-16 h-16 rounded-full bg-primary text-secondary-fixed items-center justify-center mb-3"><span class="material-symbols-outlined text-[36px]">confirmation_number</span></span>
    <h1 class="text-[28px] leading-9 md:text-headline-xl font-extrabold text-primary tracking-tight">Check-in Kunjungan</h1>
    <p class="text-body-lg text-on-surface-variant mt-2">Sudah tiba di Lapas? Masukkan kode booking untuk mendapatkan nomor antrian.</p>
  </div>

  <div class="bg-surface-container-lowest rounded-3xl border border-surface-container-high shadow-[0_1px_3px_rgba(15,37,74,0.04)] p-6 md:p-8">
    <div id="kotak-galat" class="hidden mb-4 rounded-xl p-4 border-l-4 bg-error-container/40 border-error text-on-error-container font-semibold" role="alert"></div>

    <section id="bagian-input">
      <form id="form-checkin" autocomplete="off" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="kode" class="block text-label-lg text-primary mb-2">Kode Booking</label>
        <input id="kode" name="kode" maxlength="20" autofocus placeholder="LAP-<?= date('Ymd') ?>-00001" class="w-full h-16 px-4 rounded-xl border-2 border-outline-variant bg-white text-primary text-[24px] font-bold tracking-wider text-center uppercase tabular placeholder:text-outline placeholder:font-normal focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10">
        <p class="text-body-sm text-on-surface-variant mt-2">Kode ada di bukti pendaftaran. Cukup ketik <strong>5 angka terakhir</strong> (contoh: 00001).</p>
        <button id="tombol-checkin" class="mt-5 w-full h-14 rounded-xl bg-primary text-white text-title-md font-bold hover:bg-primary-container disabled:bg-surface-container-high disabled:text-outline">Check-in</button>
      </form>
      <ul class="mt-6 space-y-1.5 text-body-sm text-on-surface-variant">
        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px] text-primary">schedule</span>Check-in ditutup <?= $batas_menit ?> menit sebelum sesi berakhir. Jika terlambat, silakan mendaftar manual kepada petugas.</li>
        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px] text-primary">badge</span>Siapkan kartu identitas asli seluruh rombongan. Petugas akan memeriksanya sebelum nomor antrian diberikan.</li>
      </ul>
    </section>

    <section id="bagian-menunggu" class="hidden text-center">
      <span class="inline-flex w-14 h-14 rounded-full border-4 border-secondary-fixed-dim border-t-primary animate-spin mb-4"></span>
      <h2 class="text-headline-sm font-bold text-primary">Menunggu persetujuan petugas</h2>
      <p class="mt-2 text-body-lg text-on-surface-variant">A.n <strong class="js-nama text-primary"></strong> • <span class="js-sesi"></span></p>
      <p class="mt-4 text-body-md text-on-surface-variant">Mohon tunjukkan kartu identitas asli seluruh rombongan kepada petugas. Layar ini akan menampilkan nomor antrian setelah disetujui.</p>
    </section>

    <section id="bagian-setuju" class="hidden text-center">
      <span class="material-symbols-outlined text-[#10B981] text-[48px]">check_circle</span>
      <h2 class="text-headline-sm font-bold text-primary">Check-in disetujui</h2>
      <p class="mt-1 text-body-lg text-on-surface-variant">A.n <strong class="js-nama text-primary"></strong> • <span class="js-sesi"></span></p>
      <div class="mt-5 rounded-2xl border-2 border-secondary-fixed-dim bg-surface-bright py-5">
        <span class="inline-block px-3 py-0.5 rounded-full bg-secondary-fixed/40 text-on-secondary-fixed text-label-sm uppercase">Nomor Antrian Anda</span>
        <div id="nomor-antrian" class="text-[96px] leading-[104px] font-extrabold text-primary tabular"></div>
      </div>
      <a id="tombol-cetak" href="#" class="mt-5 w-full h-14 rounded-xl bg-primary text-white text-title-md font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span>Cetak Bukti Check-in</a>
      <p class="mt-3 text-body-sm text-on-surface-variant">Tunggu hingga nomor Anda dipanggil petugas.</p>
    </section>

    <section id="bagian-tolak" class="hidden text-center">
      <span class="material-symbols-outlined text-error text-[48px]">cancel</span>
      <h2 class="text-headline-sm font-bold text-error">Check-in belum dapat diproses</h2>
      <p class="mt-2 text-body-lg text-on-surface">Alasan: <strong id="alasan-tolak"></strong></p>
      <p class="mt-2 text-body-md text-on-surface-variant">Silakan menuju petugas loket untuk bantuan.</p>
    </section>

    <button type="button" id="tombol-selesai" class="hidden mt-5 w-full h-12 rounded-xl bg-surface-container-high text-primary font-bold">Selesai / Check-in kode lain</button>
  </div>
</div>
<script src="assets/js/checkin.js?v=<?= filemtime(__DIR__ . '/assets/js/checkin.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
