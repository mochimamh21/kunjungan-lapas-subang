<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();

$id = (int)$_SESSION['petugas_id'];
$stmt = $conn->prepare('SELECT username, nama, peran, password_hash FROM petugas WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    if (!password_verify($_POST['password_lama'] ?? '', $akun['password_hash'])) {
        flash('Password saat ini salah.', 'gagal');
    } elseif ($galat = validasi_password_baru($_POST['password'] ?? '', $_POST['password2'] ?? '')) {
        flash($galat, 'gagal');
    } else {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE petugas SET password_hash = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        flash('Password berhasil diganti. Gunakan password baru saat login berikutnya.');
    }
    redirect('akun.php');
}

$judul_halaman = 'Akun Saya';
$menu_aktif = 'akun';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-4xl">
  <div class="bg-white rounded-2xl border border-surface-container-high p-5">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2 mb-3"><span class="material-symbols-outlined">account_circle</span>Akun Saya</h2>
    <dl class="space-y-2 text-body-md">
      <div><dt class="text-label-sm text-on-surface-variant uppercase">Nama</dt><dd class="font-semibold text-primary"><?= e($akun['nama']) ?></dd></div>
      <div><dt class="text-label-sm text-on-surface-variant uppercase">Username</dt><dd class="font-semibold text-primary"><?= e($akun['username']) ?></dd></div>
      <div><dt class="text-label-sm text-on-surface-variant uppercase">Peran</dt><dd class="font-semibold text-primary"><?= e($akun['peran']) ?></dd></div>
    </dl>
  </div>
  <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">password</span>Ganti Password</h2>
    <label class="block text-label-md">Password saat ini<input type="password" name="password_lama" required autocomplete="current-password" class="<?= $input ?>"></label>
    <label class="block text-label-md">Password baru (min. 10 karakter)<input type="password" name="password" required autocomplete="new-password" class="<?= $input ?>"></label>
    <label class="block text-label-md">Ulangi password baru<input type="password" name="password2" required autocomplete="new-password" class="<?= $input ?>"></label>
    <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Ganti Password</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
