<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('logo');

const TIPE_LOGO = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
const MAKS_UKURAN_LOGO = 1024 * 1024;

function hapus_logo_lama() {
    foreach (LOGO_EKSTENSI as $ext) {
        if (is_file(LOGO_DIR . "logo.$ext")) {
            unlink(LOGO_DIR . "logo.$ext");
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    if (($_POST['aksi'] ?? '') === 'reset-logo') {
        hapus_logo_lama();
        flash('Logo dikembalikan ke logo bawaan.');
        redirect('pengaturan.php');
    }

    $file = $_FILES['logo'] ?? [];
    $galat = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $galat = 'Pilih file gambar logo terlebih dahulu.';
    } elseif ($file['size'] > MAKS_UKURAN_LOGO) {
        $galat = 'Ukuran logo maksimal 1 MB.';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $dimensi = @getimagesize($file['tmp_name']);
        if (!isset(TIPE_LOGO[$mime]) || !$dimensi) {
            $galat = 'Logo harus berupa gambar PNG, JPG, atau WEBP.';
        }
    }
    if ($galat) {
        flash($galat, 'gagal');
        redirect('pengaturan.php');
    }

    if (!is_dir(LOGO_DIR)) {
        mkdir(LOGO_DIR, 0755, true);
    }
    $sementara = LOGO_DIR . 'logo-baru.tmp';
    if (!move_uploaded_file($file['tmp_name'], $sementara)) {
        flash('Gagal menyimpan logo. Periksa izin folder assets/img di File Manager.', 'gagal');
        redirect('pengaturan.php');
    }
    hapus_logo_lama();
    rename($sementara, LOGO_DIR . 'logo.' . TIPE_LOGO[$mime]);

    $pesan = 'Logo baru tersimpan dan langsung dipakai di header, bukti A5, dan ikon tab browser.';
    if (abs($dimensi[0] - $dimensi[1]) > min($dimensi[0], $dimensi[1]) * 0.2) {
        $pesan .= "\nCatatan: logo ini tidak persegi ({$dimensi[0]}×{$dimensi[1]} piksel), sehingga ikon tab browser akan tampak kecil.";
    }
    flash($pesan);
    redirect('pengaturan.php');
}

$judul_halaman = 'Pengaturan';
$menu_aktif = 'pengaturan';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="bg-white rounded-2xl border border-surface-container-high p-5 max-w-3xl">
  <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">image</span>Logo Situs</h2>
  <p class="text-body-sm text-on-surface-variant mt-1 mb-5">Satu logo dipakai untuk header situs, panel petugas, bukti pendaftaran A5, dan ikon di tab browser.</p>

  <div class="grid sm:grid-cols-[auto_1fr] gap-6 items-center">
    <div class="flex items-center gap-4">
      <div class="w-28 h-28 rounded-2xl bg-primary flex items-center justify-center p-3"><img src="<?= e(LOGO_URL) ?>" alt="Logo saat ini" class="max-w-full max-h-full object-contain"></div>
      <div class="w-28 h-28 rounded-2xl bg-surface-container-low border border-surface-container-high flex flex-col items-center justify-center gap-2">
        <span class="flex items-center gap-1.5 px-2 py-1 rounded-md bg-white shadow-sm text-label-sm"><img src="<?= e(LOGO_URL) ?>" alt="" class="w-4 h-4 object-contain">Tab</span>
        <span class="text-label-sm text-on-surface-variant">Ikon tab</span>
      </div>
    </div>
    <div class="text-body-sm text-on-surface-variant space-y-1">
      <p><strong class="text-primary">Logo saat ini:</strong> <?= LOGO_KUSTOM ? 'logo unggahan petugas' : 'logo bawaan desain' ?></p>
      <p>Disarankan PNG berlatar transparan, berbentuk persegi, sekitar 200×200 piksel. Maks. 1 MB.</p>
    </div>
  </div>

  <form method="post" enctype="multipart/form-data" class="mt-6 flex flex-col sm:flex-row gap-2">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="logo">
    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required class="flex-1 text-body-sm file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-surface-container-high file:text-primary file:font-semibold border-2 border-dashed border-outline-variant rounded-lg p-1">
    <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">upload</span>Upload Logo</button>
  </form>
  <?php if (LOGO_KUSTOM): ?>
    <form method="post" class="mt-3" onsubmit="return confirm('Kembalikan ke logo bawaan?')">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="reset-logo">
      <button class="text-label-md text-on-surface-variant underline">Kembalikan ke logo bawaan</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
