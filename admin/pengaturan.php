<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('logo');

const TIPE_GAMBAR = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
const GAMBAR_SITUS = [
    'logo' => ['nama' => 'Logo', 'maks' => 1024 * 1024],
    'lokasi' => ['nama' => 'Foto lokasi', 'maks' => 3 * 1024 * 1024],
];
const GRUP_TEKS = [
    'kontak' => ['telepon', 'email', 'jam_layanan', 'alamat', 'deskripsi_footer'],
    'lokasi' => ['lokasi_judul', 'lokasi_keterangan', 'maps_url', 'foto_label', 'foto_judul', 'fasilitas1_judul', 'fasilitas1_ket', 'fasilitas2_judul', 'fasilitas2_ket'],
];

function hapus_gambar($nama) {
    foreach (TIPE_GAMBAR as $ext) {
        if (is_file(LOGO_DIR . "$nama.$ext")) {
            unlink(LOGO_DIR . "$nama.$ext");
        }
    }
}

// Mengembalikan pesan kesalahan, atau null jika berhasil. $dimensi diisi [lebar, tinggi].
function simpan_gambar(array $file, $nama, $maks, &$dimensi) {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return 'Pilih file gambar terlebih dahulu.';
    if ($file['size'] > $maks) return 'Ukuran gambar maksimal ' . ($maks / 1024 / 1024) . ' MB.';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensi = @getimagesize($file['tmp_name']);
    if (!isset(TIPE_GAMBAR[$mime]) || !$dimensi) return 'Gambar harus berformat PNG, JPG, atau WEBP.';
    if (!is_dir(LOGO_DIR)) mkdir(LOGO_DIR, 0755, true);
    $sementara = LOGO_DIR . "$nama-baru.tmp";
    if (!move_uploaded_file($file['tmp_name'], $sementara)) return 'Gagal menyimpan gambar. Periksa izin folder assets/img di File Manager.';
    hapus_gambar($nama);
    rename($sementara, LOGO_DIR . "$nama." . TIPE_GAMBAR[$mime]);
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if (in_array($aksi, ['reset-logo', 'reset-lokasi'], true)) {
        $nama = substr($aksi, 6);
        hapus_gambar($nama);
        catat_aksi($conn, 'logo_ubah', GAMBAR_SITUS[$nama]['nama'] . ' dikembalikan ke bawaan');
        flash(GAMBAR_SITUS[$nama]['nama'] . ' dikembalikan ke gambar bawaan.');
        redirect('pengaturan.php#' . $nama);
    }

    if ($aksi === 'pin_loket') {
        $pin = (string)($_POST['pin'] ?? '');
        if (!preg_match('/^\d{6}$/', $pin)) {
            flash('PIN harus tepat 6 angka.', 'gagal');
        } elseif ($pin !== (string)($_POST['pin2'] ?? '')) {
            flash('Konfirmasi PIN tidak sama.', 'gagal');
        } else {
            simpan_pin_loket($conn, $pin);
            catat_aksi($conn, 'situs_ubah', 'PIN loket diubah');
            flash('PIN loket tersimpan. Berikan PIN ini hanya kepada petugas loket.');
        }
        redirect('pengaturan.php#pin');
    }

    if ($aksi === 'logo') {
        $galat = simpan_gambar($_FILES['gambar'] ?? [], 'logo', GAMBAR_SITUS['logo']['maks'], $dimensi);
        if ($galat) {
            flash($galat, 'gagal');
        } else {
            catat_aksi($conn, 'logo_ubah', "Logo baru diunggah ({$dimensi[0]}x{$dimensi[1]} piksel)");
            $pesan = 'Logo baru tersimpan dan langsung dipakai di header, beranda, bukti A5, dan ikon tab browser.';
            if (abs($dimensi[0] - $dimensi[1]) > min($dimensi[0], $dimensi[1]) * 0.2) {
                $pesan .= "\nCatatan: logo ini tidak persegi ({$dimensi[0]}×{$dimensi[1]} piksel), sehingga ikon tab dan lambang beranda akan tampak kecil.";
            }
            flash($pesan);
        }
        redirect('pengaturan.php#logo');
    }

    if (isset(GRUP_TEKS[$aksi])) {
        $nilai = [];
        $galat = null;
        foreach (GRUP_TEKS[$aksi] as $kunci) {
            $isi = trim(preg_replace('/\s+/', ' ', (string)($_POST[$kunci] ?? '')));
            if (mb_strlen($isi) > 255) {
                $galat = PENGATURAN_SITUS[$kunci][0] . ' maksimal 255 karakter.';
            }
            $nilai[$kunci] = $isi;
        }
        if (isset($nilai['maps_url']) && $nilai['maps_url'] !== '' && !preg_match('#^https://#i', $nilai['maps_url'])) {
            $galat = 'Link Google Maps harus diawali https://';
        }
        if (isset($nilai['email']) && $nilai['email'] !== '' && !filter_var($nilai['email'], FILTER_VALIDATE_EMAIL)) {
            $galat = 'Format email tidak valid.';
        }
        if (!$galat && $aksi === 'lokasi' && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $galat = simpan_gambar($_FILES['gambar'], 'lokasi', GAMBAR_SITUS['lokasi']['maks'], $dimensi);
        }
        if ($galat) {
            flash($galat, 'gagal');
        } else {
            simpan_pengaturan_situs($conn, $nilai);
            catat_aksi($conn, 'situs_ubah', $aksi === 'kontak' ? 'Kontak & footer' : 'Lokasi & fasilitas');
            flash($aksi === 'kontak'
                ? 'Kontak & footer disimpan. Perubahan langsung tampil di bar atas dan footer semua halaman.'
                : 'Bagian lokasi & fasilitas di beranda disimpan.');
        }
        redirect('pengaturan.php#' . $aksi);
    }
}

$judul_halaman = 'Pengaturan Situs';
$menu_aktif = 'pengaturan';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$kartu = 'bg-white rounded-2xl border border-surface-container-high p-5 scroll-mt-6';
$kolom_file = 'flex-1 text-body-sm file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-surface-container-high file:text-primary file:font-semibold border-2 border-dashed border-outline-variant rounded-lg p-1';
$isian = function ($kunci, $lebar = '') use ($input) {
    [$label, $bawaan] = PENGATURAN_SITUS[$kunci];
    $panjang = in_array($kunci, ['alamat', 'deskripsi_footer', 'lokasi_keterangan'], true);
    $nilai = situs($kunci);
    $html = '<label class="block text-label-md ' . $lebar . '">' . e($label);
    $html .= $panjang
        ? '<textarea name="' . $kunci . '" rows="2" maxlength="255" class="' . str_replace('h-10', 'py-2', $input) . '">' . e($nilai) . '</textarea>'
        : '<input name="' . $kunci . '" maxlength="255" value="' . e($nilai) . '" class="' . $input . '">';
    return $html . '</label>';
};
$foto_lokasi = gambar_situs('lokasi');
$pin_diatur = pin_loket_diatur($conn);
?>
<p class="text-body-sm text-on-surface-variant mb-4 max-w-3xl">Kolom yang dikosongkan akan kembali memakai teks bawaan.</p>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
  <section id="logo" class="<?= $kartu ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">image</span>Logo</h2>
    <p class="text-body-sm text-on-surface-variant mt-1 mb-4">Dipakai di header, lambang beranda, panel petugas, bukti A5, dan ikon tab browser.</p>
    <div class="flex items-center gap-4 mb-4">
      <div class="w-24 h-24 rounded-2xl bg-primary flex items-center justify-center p-3"><img src="<?= e(LOGO_URL) ?>" alt="Logo saat ini" class="max-w-full max-h-full object-contain"></div>
      <div class="text-body-sm text-on-surface-variant space-y-1">
        <p><strong class="text-primary">Saat ini:</strong> <?= LOGO_KUSTOM ? 'logo unggahan' : 'logo bawaan desain' ?></p>
        <p>Disarankan PNG berlatar transparan, persegi, ±200×200 piksel, maks. 1 MB.</p>
      </div>
    </div>
    <form method="post" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-2">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="logo">
      <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" required class="<?= $kolom_file ?>">
      <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold">Upload Logo</button>
    </form>
    <?php if (LOGO_KUSTOM): ?>
      <form method="post" class="mt-2" onsubmit="return confirm('Kembalikan ke logo bawaan?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="reset-logo">
        <button class="text-label-md text-on-surface-variant underline">Kembalikan ke logo bawaan</button>
      </form>
    <?php endif; ?>
  </section>

  <form id="pin" method="post" class="<?= $kartu ?> space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="pin_loket">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">pin</span>PIN Loket (Check-in Kiosk)</h2>
    <p class="text-body-sm text-on-surface-variant">Petugas membuka <strong>Mode Petugas</strong> di halaman check-in dengan PIN ini, lalu memeriksa dokumen dan menekan Setujui atau Tolak langsung di layar itu, tanpa login panel admin. Tanpa PIN, pengunjung tidak bisa menyetujui dirinya sendiri.</p>
    <p class="text-body-sm"><strong class="<?= $pin_diatur ? 'text-[#065F46]' : 'text-error' ?>"><?= $pin_diatur ? 'PIN sudah diatur.' : 'PIN belum diatur.' ?></strong> Mode Petugas menutup sendiri setelah <?= LOKET_IDLE_DETIK / 60 ?> menit tanpa aktivitas.</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <label class="block text-label-md"><?= $pin_diatur ? 'PIN baru' : 'PIN' ?> (6 angka)<input name="pin" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="new-password" class="<?= $input ?>"></label>
      <label class="block text-label-md">Ulangi PIN<input name="pin2" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="new-password" class="<?= $input ?>"></label>
    </div>
    <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold"><?= $pin_diatur ? 'Ganti PIN' : 'Simpan PIN' ?></button>
  </form>

  <form id="kontak" method="post" class="<?= $kartu ?> space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="kontak">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">contact_phone</span>Kontak &amp; Footer</h2>
    <p class="text-body-sm text-on-surface-variant">Tampil di bar atas, footer semua halaman, dan bagian lokasi di beranda.</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <?= $isian('telepon') ?>
      <?= $isian('jam_layanan') ?>
      <?= $isian('email', 'sm:col-span-2') ?>
      <?= $isian('alamat', 'sm:col-span-2') ?>
      <?= $isian('deskripsi_footer', 'sm:col-span-2') ?>
    </div>
    <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold">Simpan Kontak &amp; Footer</button>
  </form>

  <form id="lokasi" method="post" enctype="multipart/form-data" class="<?= $kartu ?> space-y-3 xl:col-span-2">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="lokasi">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">pin_drop</span>Lokasi &amp; Fasilitas (Beranda)</h2>
    <div class="grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-5">
      <div class="space-y-2">
        <div class="relative rounded-xl overflow-hidden aspect-[4/3] bg-surface-container">
          <img src="<?= e($foto_lokasi ?? 'https://lh3.googleusercontent.com/aida-public/AB6AXuDHXDqlkV_X3E-85gGyorGjg6jlVn41dK-N7O3b-BMI02TPFaYAX-Bvcw-26b1qZ2yPHPe6BUICMrV_dw3YnbwIYblUonIwm1v7LYmjzIjt-ftkkQOyTYxlAEI77vXntFxHXQ3kQ_oIaqQqr4UaMcYViaVdAD4-1iD_zibRQUUISojHgOowKoSlCz1D32kKS1afvbcyKKZj_kSZtkMKUD5lpxSbOpx3uMdu5uCB-sU') ?>" alt="Foto lokasi saat ini" class="absolute inset-0 w-full h-full object-cover">
          <div class="absolute inset-0 bg-gradient-to-t from-primary/80 to-transparent flex items-end p-3">
            <div class="text-white"><span class="px-1.5 py-0.5 bg-secondary-fixed text-on-secondary-fixed text-label-sm rounded"><?= e(situs('foto_label')) ?></span><p class="font-bold mt-1 leading-tight"><?= e(situs('foto_judul')) ?></p></div>
          </div>
        </div>
        <p class="text-body-sm text-on-surface-variant"><?= $foto_lokasi ? 'Foto unggahan.' : 'Masih foto contoh dari desain.' ?> Disarankan foto mendatar (landscape), JPG, maks. 3 MB.</p>
        <label class="block text-label-md">Ganti foto (opsional)<input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="<?= $kolom_file ?> mt-1 w-full"></label>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 content-start">
        <?= $isian('foto_label') ?>
        <?= $isian('foto_judul') ?>
        <?= $isian('lokasi_judul', 'sm:col-span-2') ?>
        <?= $isian('lokasi_keterangan', 'sm:col-span-2') ?>
        <?= $isian('maps_url', 'sm:col-span-2') ?>
        <?= $isian('fasilitas1_judul') ?>
        <?= $isian('fasilitas1_ket') ?>
        <?= $isian('fasilitas2_judul') ?>
        <?= $isian('fasilitas2_ket') ?>
      </div>
    </div>
    <p class="text-body-sm text-on-surface-variant">Alamat di bagian lokasi memakai isian <strong>Alamat lengkap</strong> pada Kontak &amp; Footer.</p>
    <div class="flex flex-wrap items-center gap-3">
      <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold">Simpan Lokasi &amp; Fasilitas</button>
      <?php if ($foto_lokasi): ?>
        <button form="reset-lokasi" class="text-label-md text-on-surface-variant underline">Kembalikan ke foto contoh</button>
      <?php endif; ?>
    </div>
  </form>
  <form id="reset-lokasi" method="post" class="hidden" onsubmit="return confirm('Hapus foto lokasi dan kembali ke foto contoh?')">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="reset-lokasi">
  </form>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
