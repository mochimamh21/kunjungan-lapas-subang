<?php
require_once __DIR__ . '/config.php';
$judul_halaman = 'Check-in Kunjungan';
$halaman_aktif = 'checkin';
$batas_menit = CHECKIN_BATAS_MENIT;
require __DIR__ . '/includes/header.php';
$tombol_besar = 'w-full h-14 rounded-xl text-title-md font-bold inline-flex items-center justify-center gap-2';
?>
<div class="max-w-3xl mx-auto px-4 py-space-xl">
  <div class="text-center mb-6">
    <span class="inline-flex w-16 h-16 rounded-full bg-primary text-secondary-fixed items-center justify-center mb-3"><span class="material-symbols-outlined text-[36px]">confirmation_number</span></span>
    <h1 class="text-[28px] leading-9 md:text-headline-xl font-extrabold text-primary tracking-tight">Check-in Kunjungan</h1>
    <p class="text-body-lg text-on-surface-variant mt-2">Sudah tiba di Lapas? Masukkan kode booking untuk mendapatkan nomor antrian.</p>
  </div>

  <div id="bar-loket" class="hidden mb-4 rounded-xl bg-primary text-white px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
    <span class="flex items-center gap-2"><span class="material-symbols-outlined text-secondary-fixed">verified_user</span><strong>Mode Petugas aktif</strong><span id="sisa-loket" class="text-label-md text-on-primary-container"></span></span>
    <button type="button" id="keluar-loket" class="h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-label-md">Keluar mode petugas</button>
  </div>

  <div class="bg-surface-container-lowest rounded-3xl border border-surface-container-high shadow-[0_1px_3px_rgba(15,37,74,0.04)] p-6 md:p-8">
    <div id="kotak-galat" class="hidden mb-4 rounded-xl p-4 border-l-4 bg-error-container/40 border-error text-on-error-container font-semibold" role="alert"></div>

    <section id="bagian-input">
      <form id="form-checkin" autocomplete="off" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="kode" class="block text-label-lg text-primary mb-2">Kode Booking</label>
        <input id="kode" name="kode" maxlength="20" autofocus placeholder="LAP-<?= date('Ymd') ?>-00001" class="w-full h-16 px-4 rounded-xl border-2 border-outline-variant bg-white text-primary text-[24px] font-bold tracking-wider text-center uppercase tabular placeholder:text-outline placeholder:font-normal focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10">
        <p class="text-body-sm text-on-surface-variant mt-2">Kode ada di bukti pendaftaran. Cukup ketik <strong>5 angka terakhir</strong> (contoh: 00001).</p>
        <button id="tombol-checkin" class="mt-5 <?= $tombol_besar ?> bg-primary text-white hover:bg-primary-container disabled:bg-surface-container-high disabled:text-outline">Check-in</button>
      </form>
      <ul class="mt-6 space-y-1.5 text-body-sm text-on-surface-variant">
        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px] text-primary">schedule</span>Check-in ditutup <?= $batas_menit ?> menit sebelum sesi berakhir. Jika terlambat, silakan mendaftar manual kepada petugas.</li>
        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px] text-primary">badge</span>Siapkan kartu identitas asli seluruh rombongan. Petugas akan memeriksanya sebelum nomor antrian diberikan.</li>
      </ul>
      <div id="panel-menunggu" class="hidden mt-6 pt-5 border-t border-surface-container-high">
        <h2 class="text-title-md font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">hourglass_top</span>Menunggu pemeriksaan <span id="jumlah-menunggu" class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md tabular">0</span></h2>
        <div id="daftar-menunggu" class="mt-3 space-y-2"></div>
      </div>
    </section>

    <section id="bagian-menunggu" class="hidden text-center">
      <span class="inline-flex w-14 h-14 rounded-full border-4 border-secondary-fixed-dim border-t-primary animate-spin mb-4"></span>
      <h2 class="text-headline-sm font-bold text-primary">Menunggu persetujuan petugas</h2>
      <p class="mt-2 text-body-lg text-on-surface-variant">A.n <strong class="js-nama text-primary"></strong> • <span class="js-sesi"></span></p>
      <p class="mt-4 text-body-md text-on-surface-variant">Mohon tunjukkan kartu identitas asli seluruh rombongan kepada petugas. Layar ini akan menampilkan nomor antrian setelah disetujui.</p>
    </section>

    <section id="bagian-periksa" class="hidden">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
          <span class="text-label-sm uppercase text-on-surface-variant">Periksa dokumen pengunjung</span>
          <h2 id="p-nama" class="text-headline-sm font-bold text-primary break-words"></h2>
          <p id="p-sub" class="text-body-sm text-on-surface-variant"></p>
        </div>
        <span id="p-sesi" class="px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md"></span>
      </div>
      <div id="p-peringatan" class="mt-3 space-y-1.5"></div>

      <div class="mt-4 grid grid-cols-1 sm:grid-cols-[150px_minmax(0,1fr)] gap-4">
        <figure>
          <div id="p-foto-kosong" class="hidden w-[150px] h-[200px] rounded-lg bg-surface-container flex items-center justify-center text-label-sm text-on-surface-variant text-center px-2">Pas foto tidak tersedia</div>
          <a id="p-foto-tautan" target="_blank" rel="noopener"><img id="p-foto" alt="Pas foto pengunjung" class="hidden w-[150px] h-[200px] object-cover object-top rounded-lg border border-outline-variant"></a>
          <figcaption class="mt-1 text-label-sm text-on-surface-variant">Pas foto</figcaption>
        </figure>
        <figure class="min-w-0">
          <div id="p-ktp-kosong" class="hidden h-[200px] rounded-lg bg-surface-container flex items-center justify-center text-label-sm text-on-surface-variant text-center px-2">Foto kartu identitas tidak tersedia</div>
          <a id="p-ktp-tautan" target="_blank" rel="noopener" class="block"><img id="p-ktp" alt="Foto kartu identitas" class="hidden w-full max-h-[200px] object-contain rounded-lg border border-outline-variant bg-surface-container-low"></a>
          <a id="p-ktp-pdf" target="_blank" rel="noopener" class="hidden h-[200px] rounded-lg bg-surface-container flex items-center justify-center text-primary underline">Buka berkas identitas (PDF)</a>
          <figcaption class="mt-1 text-label-sm text-on-surface-variant">Foto kartu identitas (ketuk untuk memperbesar)</figcaption>
        </figure>
      </div>

      <dl id="p-data" class="mt-4 grid grid-cols-[110px_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-body-sm"></dl>
      <div id="p-pengikut-wrap" class="hidden mt-3">
        <span class="text-label-md text-primary font-semibold">Pengikut</span>
        <ul id="p-pengikut" class="mt-1 space-y-1 text-body-sm"></ul>
      </div>

      <div class="mt-6 grid grid-cols-2 gap-3">
        <button type="button" id="p-setujui" class="<?= $tombol_besar ?> bg-[#059669] text-white disabled:opacity-60"><span class="material-symbols-outlined">check</span>Setujui</button>
        <button type="button" id="p-tolak-buka" class="<?= $tombol_besar ?> border-2 border-error text-error bg-white"><span class="material-symbols-outlined">close</span>Tolak</button>
      </div>
      <div id="p-tolak-form" class="hidden mt-3 rounded-xl border border-error/40 bg-error-container/20 p-3 space-y-2">
        <select id="p-alasan-baku" class="w-full h-11 px-2 rounded-lg border border-outline-variant bg-white"></select>
        <input id="p-alasan-teks" maxlength="200" placeholder="Keterangan tambahan (opsional)" class="w-full h-11 px-3 rounded-lg border border-outline-variant bg-white">
        <button type="button" id="p-tolak-kirim" class="w-full h-11 rounded-lg bg-error text-white font-bold">Tolak check-in</button>
      </div>
      <button type="button" id="p-batal" class="mt-4 text-label-md text-on-surface-variant underline">Kembali tanpa memutuskan</button>
    </section>

    <section id="bagian-setuju" class="hidden text-center">
      <span class="material-symbols-outlined text-[#10B981] text-[48px]">check_circle</span>
      <h2 class="text-headline-sm font-bold text-primary">Check-in disetujui</h2>
      <p class="mt-1 text-body-lg text-on-surface-variant">A.n <strong class="js-nama text-primary"></strong> • <span class="js-sesi"></span></p>
      <div class="mt-5 rounded-2xl border-2 border-secondary-fixed-dim bg-surface-bright py-5">
        <span class="inline-block px-3 py-0.5 rounded-full bg-secondary-fixed/40 text-on-secondary-fixed text-label-sm uppercase">Nomor Antrian Anda</span>
        <div id="nomor-antrian" class="text-[96px] leading-[104px] font-extrabold text-primary tabular"></div>
      </div>
      <a id="tombol-cetak" href="#" class="mt-5 <?= $tombol_besar ?> bg-primary text-white"><span class="material-symbols-outlined">print</span>Cetak Bukti Check-in</a>
      <p class="mt-3 text-body-sm text-on-surface-variant">Tunggu hingga nomor Anda dipanggil petugas.</p>
    </section>

    <section id="bagian-tolak" class="hidden text-center">
      <span class="material-symbols-outlined text-error text-[48px]">cancel</span>
      <h2 class="text-headline-sm font-bold text-error">Check-in belum dapat diproses</h2>
      <p class="mt-2 text-body-lg text-on-surface">Alasan: <strong id="alasan-tolak"></strong></p>
      <p id="catatan-tolak" class="mt-2 text-body-md text-on-surface-variant">Silakan menuju petugas loket untuk bantuan.</p>
      <button type="button" id="buka-kembali" class="hidden mt-4 h-11 px-5 rounded-lg bg-surface-container-high text-primary font-bold">Periksa ulang</button>
    </section>

    <button type="button" id="tombol-selesai" class="hidden mt-5 w-full h-12 rounded-xl bg-surface-container-high text-primary font-bold">Selesai / Check-in kode lain</button>
  </div>

  <div id="area-pin" class="mt-4 text-center">
    <button type="button" id="tombol-buka-pin" class="inline-flex items-center gap-1 text-label-md text-on-surface-variant underline"><span class="material-symbols-outlined text-[16px]">lock</span>Mode Petugas</button>
    <form id="form-pin" class="hidden mt-3 mx-auto max-w-xs" autocomplete="off">
      <div class="flex gap-2">
        <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" placeholder="PIN loket" autocomplete="off" class="flex-1 h-11 px-3 rounded-lg border border-outline-variant bg-white text-center tracking-[0.4em] tabular">
        <button class="h-11 px-4 rounded-lg bg-primary text-white font-bold">Masuk</button>
      </div>
      <p id="galat-pin" class="hidden mt-2 text-body-sm text-error font-semibold"></p>
    </form>
  </div>
</div>
<script src="assets/js/checkin.js?v=<?= filemtime(__DIR__ . '/assets/js/checkin.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
