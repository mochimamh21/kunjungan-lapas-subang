<?php
// Hanya berfungsi selama tabel petugas masih kosong.
require_once __DIR__ . '/../config.php';

$sudah_ada = (int)$conn->query('SELECT COUNT(*) FROM petugas')->fetch_row()[0] > 0;
if ($sudah_ada) {
    redirect('login.php');
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $username = strtolower(trim($_POST['username'] ?? ''));
    $nama = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!preg_match('/^[a-z0-9_.]{4,50}$/', $username)) {
        $pesan = 'Username 4-50 karakter: huruf kecil, angka, titik, atau garis bawah.';
    } elseif (mb_strlen($nama) < 3) {
        $pesan = 'Nama petugas wajib diisi.';
    } elseif (strlen($password) < 10) {
        $pesan = 'Password minimal 10 karakter.';
    } elseif ($password !== ($_POST['password2'] ?? '')) {
        $pesan = 'Konfirmasi password tidak sama.';
    } else {
        pastikan_kolom_petugas($conn);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO petugas (username, nama, password_hash, peran) VALUES (?, ?, ?, 'Super Admin')");
        $stmt->bind_param('sss', $username, $nama, $hash);
        $stmt->execute();
        flash('Akun petugas pertama berhasil dibuat. Silakan login.');
        redirect('login.php');
    }
}

$judul_halaman = 'Buat Akun Petugas Pertama';
require __DIR__ . '/../includes/head.php';
$input = 'w-full h-11 px-3 rounded-lg border border-outline-variant focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10';
?>
<body class="bg-primary font-sans text-body-md min-h-screen flex items-center justify-center p-4">
<form method="post" class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4 border-t-4 border-secondary-fixed-dim">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <h1 class="text-headline-sm font-bold text-primary">Buat Akun Petugas Pertama</h1>
  <p class="text-body-sm text-on-surface-variant">Halaman ini otomatis terkunci setelah akun pertama dibuat.</p>
  <?php if ($pesan): ?><div class="rounded-lg bg-error-container/50 text-on-error-container p-3"><?= e($pesan) ?></div><?php endif; ?>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Nama Petugas</span><input name="nama" required class="<?= $input ?>" value="<?= e($_POST['nama'] ?? '') ?>"></label>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Username</span><input name="username" required autocomplete="username" class="<?= $input ?>" value="<?= e($_POST['username'] ?? '') ?>"></label>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Password (min. 10 karakter)</span><input type="password" name="password" required autocomplete="new-password" class="<?= $input ?>"></label>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Ulangi Password</span><input type="password" name="password2" required autocomplete="new-password" class="<?= $input ?>"></label>
  <button class="w-full h-12 rounded-lg bg-primary text-white font-bold">Buat Akun</button>
</form>
</body>
</html>
