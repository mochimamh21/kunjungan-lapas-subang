<?php
require_once __DIR__ . '/../config.php';

const MAKS_GAGAL = 5;
const JENDELA_GAGAL_MENIT = 15;

if (petugas_login()) {
    redirect('index.php');
}
if ((int)$conn->query('SELECT COUNT(*) FROM petugas')->fetch_row()[0] === 0) {
    redirect('setup-admin.php');
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $stmt = $conn->prepare('SELECT COUNT(*) FROM login_gagal WHERE ip = ? AND waktu > NOW() - INTERVAL ' . JENDELA_GAGAL_MENIT . ' MINUTE');
    $stmt->bind_param('s', $ip);
    $stmt->execute();
    if ((int)$stmt->get_result()->fetch_row()[0] >= MAKS_GAGAL) {
        $pesan = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . JENDELA_GAGAL_MENIT . ' menit.';
    } else {
        $username = strtolower(trim($_POST['username'] ?? ''));
        $stmt = $conn->prepare('SELECT id, nama, password_hash FROM petugas WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $petugas = $stmt->get_result()->fetch_assoc();
        if ($petugas && password_verify($_POST['password'] ?? '', $petugas['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['petugas_id'] = (int)$petugas['id'];
            $_SESSION['petugas_nama'] = $petugas['nama'];
            $_SESSION['petugas_aktif'] = time();
            $stmt = $conn->prepare('DELETE FROM login_gagal WHERE ip = ?');
            $stmt->bind_param('s', $ip);
            $stmt->execute();
            redirect('index.php');
        }
        $stmt = $conn->prepare('INSERT INTO login_gagal (ip) VALUES (?)');
        $stmt->bind_param('s', $ip);
        $stmt->execute();
        $pesan = 'Username atau password salah.';
    }
}

$flash = flash();
$judul_halaman = 'Login Petugas';
require __DIR__ . '/../includes/head.php';
$input = 'w-full h-11 px-3 rounded-lg border border-outline-variant focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10';
?>
<body class="bg-primary font-sans text-body-md min-h-screen flex items-center justify-center p-4">
<form method="post" class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 space-y-4 border-t-4 border-secondary-fixed-dim">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="flex items-center gap-3">
    <img src="<?= e(LOGO_URL) ?>" alt="" class="h-10 w-auto">
    <div>
      <h1 class="text-title-lg font-bold text-primary leading-tight">Login Petugas</h1>
      <span class="text-label-sm text-on-surface-variant uppercase">Lapas Kelas IIA Subang</span>
    </div>
  </div>
  <?php if ($flash): ?><div class="rounded-lg bg-[#ECFDF5] text-[#065F46] p-3"><?= e($flash[1]) ?></div><?php endif; ?>
  <?php if ($pesan): ?><div class="rounded-lg bg-error-container/50 text-on-error-container p-3" role="alert"><?= e($pesan) ?></div><?php endif; ?>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Username</span><input name="username" required autocomplete="username" autofocus class="<?= $input ?>"></label>
  <label class="block"><span class="block text-label-lg text-primary mb-1">Password</span><input type="password" name="password" required autocomplete="current-password" class="<?= $input ?>"></label>
  <button class="w-full h-12 rounded-lg bg-primary text-white font-bold">Masuk</button>
  <a href="../index.php" class="block text-center text-label-md text-on-surface-variant hover:text-primary">← Kembali ke situs</a>
</form>
</body>
</html>
