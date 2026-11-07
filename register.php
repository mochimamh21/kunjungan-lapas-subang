<?php
require_once __DIR__ . '/config.php';
$judul_halaman = 'Formulir Pendaftaran Kunjungan';
$halaman_aktif = 'daftar';

$opsi = function (array $pilihan) {
    $html = '<option value="">-- Pilih --</option>';
    foreach ($pilihan as $p) {
        $html .= '<option value="' . e($p) . '">' . e($p) . '</option>';
    }
    return $html;
};
$kelas_input = 'w-full h-11 px-3 rounded-lg border border-outline-variant bg-white text-primary placeholder:text-outline focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10';
$kelas_label = 'block text-label-lg text-primary mb-1.5';
$kartu = 'bg-surface-container-lowest rounded-2xl border border-surface-container-high shadow-[0_1px_3px_rgba(15,37,74,0.04)] p-5 md:p-8';

require __DIR__ . '/includes/header.php';
?>
<div class="max-w-5xl mx-auto px-4 md:px-margin py-space-xl">
  <nav class="text-body-sm text-on-surface-variant flex items-center gap-1 mb-3">
    <a href="index.php" class="hover:text-primary">Beranda</a>
    <span class="material-symbols-outlined text-[16px]">chevron_right</span>
    <span class="text-primary font-semibold">Formulir Pendaftaran Kunjungan</span>
  </nav>
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
    <div>
      <h1 class="text-[28px] leading-9 md:text-headline-xl font-extrabold text-primary tracking-tight">Formulir Pendaftaran Kunjungan</h1>
      <p class="text-body-lg text-on-surface-variant mt-2 max-w-2xl">Isi data rombongan, pilih WBP yang dikunjungi, lalu tentukan jadwal. Kode booking langsung terbit setelah formulir dikirim.</p>
    </div>
    <div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-primary text-white shrink-0">
      <span class="material-symbols-outlined text-secondary-fixed">verified</span>
      <div><span class="block text-label-sm text-on-primary-container uppercase">Integritas Pelayanan</span><span class="font-bold">100% Gratis Tanpa Biaya</span></div>
    </div>
  </div>

  <ol class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8" id="stepper">
    <?php foreach (['Identitas & Rombongan', 'Data WBP', 'Jadwal & Sesi', 'Pernyataan'] as $i => $langkah): ?>
      <li class="min-w-0"><a href="#bagian-<?= $i + 1 ?>" class="flex items-center gap-2 sm:gap-3 p-2.5 sm:p-3 rounded-xl bg-surface-container-lowest border border-surface-container-high hover:border-secondary-fixed-dim">
        <span class="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center font-bold shrink-0"><?= $i + 1 ?></span>
        <span class="min-w-0"><span class="block text-label-sm text-on-surface-variant uppercase">Tahap <?= $i + 1 ?></span><span class="block text-label-lg text-primary break-words"><?= e($langkah) ?></span></span>
      </a></li>
    <?php endforeach; ?>
  </ol>

  <form id="form-daftar" class="space-y-6" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <!-- BAGIAN 1 -->
    <section id="bagian-1" class="<?= $kartu ?> scroll-mt-32">
      <div class="flex items-start gap-3 mb-6">
        <span class="material-symbols-outlined text-primary text-[28px]">badge</span>
        <div>
          <h2 class="text-headline-sm text-primary font-bold">Bagian 1: Data Pengunjung Utama</h2>
          <p class="text-body-sm text-on-surface-variant">Sesuai kartu identitas asli yang wajib ditunjukkan di loket.</p>
        </div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
        <div class="md:col-span-4">
          <label class="<?= $kelas_label ?>" for="nama_ketua">Nama Lengkap Sesuai Identitas *</label>
          <input class="<?= $kelas_input ?>" id="nama_ketua" name="nama_ketua" maxlength="100" placeholder="Nama lengkap tanpa singkatan" required>
        </div>
        <div class="md:col-span-2">
          <label class="<?= $kelas_label ?>" for="hubungan">Hubungan dengan WBP *</label>
          <select class="<?= $kelas_input ?>" id="hubungan" name="hubungan" required><?= $opsi(HUBUNGAN) ?></select>
        </div>
        <div class="md:col-span-2">
          <label class="<?= $kelas_label ?>" for="jenis_identitas">Jenis Identitas *</label>
          <select class="<?= $kelas_input ?>" id="jenis_identitas" name="jenis_identitas" data-nomor="nomor_identitas" required><?= $opsi(JENIS_IDENTITAS) ?></select>
        </div>
        <div class="md:col-span-2">
          <label class="<?= $kelas_label ?>" for="nomor_identitas">Nomor Identitas (NIK untuk KTP) *</label>
          <input class="<?= $kelas_input ?> tabular" id="nomor_identitas" name="nomor_identitas" maxlength="30" placeholder="16 digit NIK" required>
        </div>
        <div class="md:col-span-2">
          <label class="<?= $kelas_label ?>" for="whatsapp">No. WhatsApp Aktif *</label>
          <input class="<?= $kelas_input ?> tabular" id="whatsapp" name="whatsapp" inputmode="tel" maxlength="16" placeholder="081234567890" required>
        </div>
        <div class="md:col-span-6">
          <label class="<?= $kelas_label ?>" for="alamat">Alamat Lengkap Sesuai Identitas *</label>
          <textarea class="<?= $kelas_input ?> h-auto py-2" id="alamat" name="alamat" rows="2" maxlength="255" placeholder="Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kabupaten/Kota" required></textarea>
        </div>

        <div class="md:col-span-3 rounded-xl border border-surface-container-high bg-surface-container-low p-4">
          <span class="block text-label-lg text-primary font-semibold">Foto Kartu Identitas *</span>
          <label class="flex items-start gap-2 my-2 text-label-md text-primary cursor-pointer">
            <input type="checkbox" id="dokumen_asli" name="dokumen_asli" value="1" class="cek-dokumen-asli mt-0.5 w-4 h-4 accent-primary">
            <span>Saya menyatakan dokumen ini <strong>asli, bukan fotokopi</strong>.</span>
          </label>
          <input class="block w-full text-label-md text-on-surface-variant file:mr-3 file:h-9 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-white file:font-semibold file:text-label-md border border-dashed border-outline-variant rounded-lg bg-white p-1 disabled:opacity-50 disabled:cursor-not-allowed" type="file" id="dokumen_ketua" name="dokumen_ketua" accept=".jpg,.jpeg,.png,.pdf" required disabled aria-label="Foto kartu identitas">
          <p class="text-label-sm text-on-surface-variant mt-1.5">Centang dulu untuk membuka unggah. JPG, PNG, atau PDF, maks. 2 MB.</p>
        </div>
        <div class="md:col-span-3 rounded-xl border border-surface-container-high bg-surface-container-low p-4">
          <span class="block text-label-lg text-primary font-semibold">Pas Foto Pengunjung Utama *</span>
          <p class="my-2 text-label-md text-on-surface-variant">Foto wajah jelas menghadap depan, tanpa topi atau kacamata hitam. Foto ini dicetak di bukti pendaftaran.</p>
          <div class="flex items-center gap-3">
            <input class="block flex-1 min-w-0 text-label-md text-on-surface-variant file:mr-3 file:h-9 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-white file:font-semibold file:text-label-md border border-dashed border-outline-variant rounded-lg bg-white p-1" type="file" id="foto_ketua" name="foto_ketua" accept=".jpg,.jpeg,.png" required aria-label="Pas foto pengunjung utama">
            <img id="pratinjau-foto" alt="Pratinjau pas foto" class="hidden w-12 h-16 object-cover object-top rounded border border-outline-variant shrink-0">
          </div>
          <p class="text-label-sm text-on-surface-variant mt-1.5">JPG atau PNG, maks. 2 MB.</p>
        </div>
      </div>
    </section>

    <!-- BAGIAN 2 -->
    <section class="<?= $kartu ?>">
      <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
        <div class="flex items-start gap-3 min-w-0">
          <span class="material-symbols-outlined text-primary text-[28px]">group</span>
          <div>
            <h2 class="text-headline-sm text-primary font-bold">Bagian 2: Anggota Rombongan</h2>
            <p class="text-body-sm text-on-surface-variant">Maksimal <?= MAKS_ROMBONGAN ?> orang per rombongan (termasuk pengunjung utama dan anak). Lebih dari itu wajib mendaftar dua kali.</p>
          </div>
        </div>
        <span id="jumlah-rombongan" class="shrink-0 px-3 py-1 rounded-full bg-primary text-white text-label-md tabular">1 dari <?= MAKS_ROMBONGAN ?> orang</span>
      </div>
      <div id="daftar-pengikut" class="space-y-4"></div>
      <p id="pengikut-kosong" class="text-body-md text-on-surface-variant bg-surface-container-low rounded-xl p-4">Belum ada pengikut. Lewati bagian ini jika Anda berkunjung sendiri.</p>
      <button type="button" id="tambah-pengikut" class="mt-4 inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-primary text-white font-bold hover:bg-primary-container">
        <span class="material-symbols-outlined">person_add</span>Tambah Pengunjung
      </button>
    </section>

    <!-- BAGIAN 3 -->
    <section id="bagian-2" class="<?= $kartu ?> scroll-mt-32">
      <div class="flex items-start gap-3 mb-6">
        <span class="material-symbols-outlined text-primary text-[28px]">person_search</span>
        <div>
          <h2 class="text-headline-sm text-primary font-bold">Bagian 3: Data Warga Binaan (WBP)</h2>
          <p class="text-body-sm text-on-surface-variant">Ketik nama lengkap WBP dan bin/binti-nya, lalu pilih dari daftar yang muncul.</p>
        </div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="relative">
          <label class="<?= $kelas_label ?>" for="cari_nama_wbp">Nama Lengkap WBP *</label>
          <input class="<?= $kelas_input ?>" id="cari_nama_wbp" autocomplete="off" placeholder="Contoh: Ahmad Fauzi">
          <div id="saran-wbp" class="hidden absolute z-20 left-0 right-0 md:right-[-100%] mt-1 bg-white rounded-xl border border-surface-container-high shadow-xl max-h-72 overflow-y-auto"></div>
        </div>
        <div>
          <label class="<?= $kelas_label ?>" for="cari_bin_wbp">Bin / Binti</label>
          <input class="<?= $kelas_input ?>" id="cari_bin_wbp" autocomplete="off" placeholder="Contoh: bin Dedi">
        </div>
      </div>
      <input type="hidden" name="wbp_id" id="wbp_id">
      <div id="kartu-wbp" class="hidden mt-5 rounded-xl border border-secondary-fixed-dim bg-secondary-fixed/20 p-4">
        <div class="flex items-center justify-between gap-3 mb-3">
          <span class="text-label-md text-on-secondary-fixed-variant uppercase flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">verified_user</span>WBP terpilih</span>
          <button type="button" id="ganti-wbp" class="text-label-md text-primary underline">Ganti</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div><span class="block text-label-sm text-on-surface-variant uppercase">Nama Lengkap</span><span id="wbp-nama" class="font-bold text-primary"></span></div>
          <div><span class="block text-label-sm text-on-surface-variant uppercase">Kategori</span><span id="wbp-kategori" class="font-bold text-primary"></span></div>
          <div><span class="block text-label-sm text-on-surface-variant uppercase">Blok / Kamar</span><span id="wbp-blok" class="font-bold text-primary"></span></div>
        </div>
      </div>
    </section>

    <!-- BAGIAN 4 -->
    <section id="bagian-3" class="<?= $kartu ?> scroll-mt-32">
      <div class="flex items-start gap-3 mb-6">
        <span class="material-symbols-outlined text-primary text-[28px]">calendar_month</span>
        <div>
          <h2 class="text-headline-sm text-primary font-bold">Bagian 4: Layanan, Jadwal &amp; Sesi</h2>
          <p class="text-body-sm text-on-surface-variant"><?php $hari_layanan = pengaturan_hari($conn); ?>Narapidana: <?= e(label_hari($hari_layanan['Narapidana'])) ?>. Tahanan: <?= e(label_hari($hari_layanan['Tahanan'])) ?>. Penitipan barang: <?= e(label_hari($hari_layanan['Penitipan Barang'])) ?>. Kuota <?= KUOTA_PER_SESI ?> orang per sesi.</p>
        </div>
      </div>
      <span class="<?= $kelas_label ?>">Jenis Layanan *</span>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
        <?php foreach (['Kunjungan' => ['groups', 'Kunjungan tatap muka dengan WBP'], 'Penitipan Barang' => ['inventory_2', 'Titip barang/makanan tanpa bertemu']] as $nilai => [$ikon, $ket]): ?>
          <label class="flex items-start gap-3 p-4 rounded-xl border-2 border-surface-container-high cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-fixed/30">
            <input type="radio" name="jenis_layanan" value="<?= e($nilai) ?>" class="mt-1 accent-[#00102d]" <?= $nilai === 'Kunjungan' ? 'checked' : '' ?>>
            <span><span class="flex items-center gap-1 font-bold text-primary"><span class="material-symbols-outlined text-[20px]"><?= $ikon ?></span><?= e($nilai) ?></span><span class="text-body-sm text-on-surface-variant"><?= e($ket) ?></span></span>
          </label>
        <?php endforeach; ?>
      </div>
      <input type="hidden" name="tanggal_kunjungan" id="tanggal_kunjungan">
      <input type="hidden" name="sesi" id="sesi">
      <div id="jadwal-placeholder" class="text-body-md text-on-surface-variant bg-surface-container-low rounded-xl p-4 flex items-center gap-2">
        <span class="material-symbols-outlined">info</span>Pilih WBP di Bagian 3 terlebih dahulu untuk melihat jadwal yang tersedia.
      </div>
      <div id="jadwal" class="hidden">
        <span class="<?= $kelas_label ?>">Pilih Tanggal *</span>
        <div class="grid grid-cols-7 gap-1.5 text-center text-label-sm text-on-surface-variant uppercase mb-1.5">
          <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
        </div>
        <div id="kalender" class="grid grid-cols-7 gap-1.5"></div>
        <div id="pilihan-sesi" class="hidden mt-6">
          <span class="<?= $kelas_label ?>">Pilih Sesi Waktu * <span id="label-tanggal" class="font-normal text-on-surface-variant"></span></span>
          <div id="daftar-sesi" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3"></div>
        </div>
      </div>
    </section>

    <!-- BAGIAN 5 -->
    <section id="bagian-4" class="<?= $kartu ?> scroll-mt-32">
      <div class="flex items-start gap-3 mb-5">
        <span class="material-symbols-outlined text-primary text-[28px]">how_to_reg</span>
        <h2 class="text-headline-sm text-primary font-bold">Bagian 5: Pernyataan</h2>
      </div>
      <label class="flex items-start gap-3 p-4 rounded-xl bg-surface-container-low cursor-pointer">
        <input type="checkbox" name="pernyataan" value="1" class="mt-1 w-5 h-5 accent-[#00102d] shrink-0">
        <span class="text-body-md">Saya menyatakan bahwa seluruh data pengunjung dan hubungan keluarga yang diisi adalah <strong>BENAR dan SAH</strong>. Saya bersedia mematuhi tata tertib kunjungan Lapas Kelas IIA Subang, tidak membawa barang terlarang, dan bersedia diproses sesuai hukum apabila memberikan keterangan palsu.</span>
      </label>
      <div id="kotak-kesalahan" class="hidden mt-5 rounded-xl border-l-4 border-error bg-error-container/40 p-4 text-on-error-container" role="alert"></div>
      <div class="mt-6 flex justify-end">
        <button type="submit" id="tombol-kirim" class="inline-flex items-center gap-2 h-12 px-6 rounded-lg bg-primary text-white font-bold hover:bg-primary-container disabled:bg-surface-container-high disabled:text-outline disabled:cursor-not-allowed">
          Kirim Pendaftaran<span class="material-symbols-outlined">send</span>
        </button>
      </div>
    </section>
  </form>
</div>

<div id="modal-wbp" class="hidden fixed inset-0 z-[60] bg-primary/60 flex items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 border-t-4 border-error shadow-2xl">
    <div class="flex items-center gap-3 mb-3">
      <span class="w-11 h-11 rounded-full bg-error-container text-error flex items-center justify-center"><span class="material-symbols-outlined">warning</span></span>
      <h3 class="text-title-lg font-bold text-error">Kunjungan Tidak Dapat Dilakukan</h3>
    </div>
    <p id="modal-wbp-pesan" class="text-body-lg text-on-surface break-words"></p>
    <div class="mt-6 flex flex-wrap gap-3">
      <span id="modal-wbp-dokumen" class="contents"></span>
      <button type="button" id="modal-wbp-tutup" class="flex-1 min-w-[120px] h-11 rounded-lg bg-primary text-white font-bold">Mengerti</button>
    </div>
  </div>
</div>

<div id="modal-ketentuan" class="hidden fixed inset-0 z-[70] bg-primary/70 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-ketentuan">
  <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
    <div class="bg-primary text-white px-6 py-4">
      <p class="text-label-md text-secondary-fixed flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span>Pendaftaran berhasil</p>
      <h3 id="judul-ketentuan" class="text-title-lg font-bold mt-1">Ketentuan Barang Bawaan Saat Kunjungan dan Penitipan Barang</h3>
    </div>
    <div class="overflow-y-auto px-6 py-5 space-y-5 text-body-md text-on-surface">
      <section>
        <h4 class="font-bold text-error flex items-center gap-2 mb-2"><span class="material-symbols-outlined">cancel</span>Barang bawaan kunjungan yang DILARANG</h4>
        <ul class="list-disc pl-6 space-y-1">
          <li>Senjata api dan senjata tajam.</li>
          <li>Narkoba (Sabu, Ganja, Obat-obatan terlarang, dan yang lainnya).</li>
          <li>Handphone dan alat komunikasi lainnya.</li>
          <li>Makanan/Minuman berbahaya dan yang mengandung alkohol.</li>
          <li>Makanan cemilan <em>(snack)</em> dalam bentuk apapun.</li>
          <li>Minuman kemasan berwarna <em>(soft drink)</em> dalam bentuk apapun.</li>
          <li>Air mineral kemasan.</li>
          <li>Rokok, vape, pods, dan sejenisnya.</li>
          <li>Sendok garpu dan sejenisnya yang terbuat dari logam.</li>
        </ul>
      </section>
      <section>
        <h4 class="font-bold text-green-700 flex items-center gap-2 mb-2"><span class="material-symbols-outlined">check_circle</span>Barang bawaan kunjungan yang DIPERKENANKAN</h4>
        <ul class="list-disc pl-6 space-y-1">
          <li>Makanan olahan dari rumah (Nasi, Lauk Pauk, dan Sayur) dengan porsi sesuai jumlah pengunjung ditambah 1 orang yang dikunjungi.</li>
          <li>Buah-buahan sebanyak maksimal 500 gram dengan syarat sudah dikupas.</li>
          <li>Obat-obatan yang diperlukan oleh warga binaan dengan catatan ada persetujuan dari Klinik Pratama Lapas Subang sebelum diserahkan kepada warga binaan hanya pada saat waktu kunjungan, tidak berlaku pada penitipan barang.</li>
          <li>Pakaian yang diperbolehkan masuk hanya baju dalam (singlet) maksimal 2 (dua) lembar, celana dalam maksimal 2 (dua) lembar, dan baju koko maksimal 1 (lembar).</li>
        </ul>
      </section>
      <section class="rounded-xl bg-secondary-fixed/40 border border-secondary-fixed p-4">
        <h4 class="font-bold text-primary flex items-center gap-2 mb-2"><span class="material-symbols-outlined">priority_high</span>Perhatian</h4>
        <ul class="list-disc pl-6 space-y-1 font-semibold">
          <li>Semua barang dan makanan yang masuk wajib dilakukan pemeriksaan secara manual.</li>
          <li>Jika ditemukan barang terlarang (Narkoba, Handphone atau alat komunikasi lainnya, Senjata api, dan Senjata tajam) akan ditindaklanjuti sesuai dengan ketentuan yang berlaku.</li>
          <li>Barang yang tidak diperbolehkan masuk agar dibawa pulang kembali dan tidak dititipkan di tempat pendaftaran kunjungan.</li>
        </ul>
      </section>
    </div>
    <div class="border-t border-surface-container-high px-6 py-4 space-y-3">
      <label class="flex items-start gap-3 cursor-pointer">
        <input type="checkbox" id="setuju-ketentuan" class="mt-1 w-5 h-5 accent-primary">
        <span class="text-body-md font-semibold">Saya sudah membaca dan setuju dengan ketentuan di atas.</span>
      </label>
      <button type="button" id="lanjut-bukti" disabled class="w-full h-12 rounded-lg bg-primary text-white font-bold inline-flex items-center justify-center gap-2 hover:bg-primary-container disabled:bg-surface-container-high disabled:text-outline disabled:cursor-not-allowed">Lanjut ke Bukti<span class="material-symbols-outlined">arrow_forward</span></button>
    </div>
  </div>
</div>

<template id="template-pengikut">
  <div class="pengikut rounded-xl border border-surface-container-high bg-surface-container-low p-4">
    <div class="flex items-center justify-between mb-4">
      <span class="font-bold text-primary flex items-center gap-2"><span class="nomor-pengikut w-8 h-8 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center tabular"></span>Pengunjung</span>
      <button type="button" class="hapus-pengikut inline-flex items-center gap-1 text-label-md text-error"><span class="material-symbols-outlined text-[18px]">delete</span>Hapus</button>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="md:col-span-2">
        <label class="<?= $kelas_label ?>">Nama Lengkap Sesuai Identitas *</label>
        <input class="<?= $kelas_input ?>" name="pengikut_nama[]" maxlength="100" required>
      </div>
      <div>
        <label class="<?= $kelas_label ?>">Jenis Identitas *</label>
        <select class="<?= $kelas_input ?>" name="pengikut_jenis_identitas[]" required><?= $opsi(JENIS_IDENTITAS) ?></select>
      </div>
      <div>
        <label class="<?= $kelas_label ?>">Nomor Identitas *</label>
        <input class="<?= $kelas_input ?> tabular" name="pengikut_nomor_identitas[]" maxlength="30" required>
      </div>
      <div class="md:col-span-2">
        <label class="<?= $kelas_label ?>">Unggah Foto Identitas *</label>
        <label class="flex items-start gap-2 mb-2 text-body-sm text-primary cursor-pointer">
          <input type="hidden" name="pengikut_asli[]" value="0">
          <input type="checkbox" class="cek-dokumen-asli mt-0.5 w-4 h-4 accent-primary">
          <span>Saya menyatakan dokumen yang diunggah adalah <strong>dokumen asli, bukan fotokopi</strong>.</span>
        </label>
        <input class="block w-full text-body-sm text-on-surface-variant file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-primary file:text-white file:font-semibold border-2 border-dashed border-outline-variant rounded-lg bg-white p-1 disabled:opacity-50 disabled:cursor-not-allowed" type="file" name="pengikut_dokumen[]" accept=".jpg,.jpeg,.png,.pdf" required disabled>
      </div>
    </div>
  </div>
</template>

<script>window.MAKS_ROMBONGAN = <?= MAKS_ROMBONGAN ?>;</script>
<script src="assets/js/daftar.js?v=<?= filemtime(__DIR__ . '/assets/js/daftar.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
