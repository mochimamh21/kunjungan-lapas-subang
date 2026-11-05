<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('user');

$saya = (int)$_SESSION['petugas_id'];

function jumlah_super_admin_aktif($conn) {
    return (int)$conn->query("SELECT COUNT(*) FROM petugas WHERE peran = 'Super Admin' AND aktif = 1")->fetch_row()[0];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));
    $peran = in_array($_POST['peran'] ?? '', PERAN, true) ? $_POST['peran'] : null;

    if ($aksi === 'tambah') {
        $username = strtolower(trim($_POST['username'] ?? ''));
        $galat = null;
        if (mb_strlen($nama) < 3) $galat = 'Nama petugas wajib diisi.';
        elseif (!preg_match('/^[a-z0-9_.]{4,50}$/', $username)) $galat = 'Username 4-50 karakter: huruf kecil, angka, titik, atau garis bawah.';
        elseif (!$peran) $galat = 'Pilih peran.';
        else $galat = validasi_password_baru($_POST['password'] ?? '', $_POST['password2'] ?? '');
        if (!$galat) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO petugas (username, nama, password_hash, peran) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $username, $nama, $hash, $peran);
            try {
                $stmt->execute();
                flash("User $nama ($username) ditambahkan sebagai $peran. Berikan username dan password awal kepada yang bersangkutan, lalu minta ia menggantinya lewat menu Akun Saya.");
            } catch (mysqli_sql_exception $e) {
                $galat = "Username $username sudah dipakai.";
            }
        }
        if ($galat) flash($galat, 'gagal');
        redirect('user.php');
    }

    $stmt = $conn->prepare('SELECT * FROM petugas WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $target = $stmt->get_result()->fetch_assoc();
    if (!$target) {
        flash('User tidak ditemukan.', 'gagal');
        redirect('user.php');
    }

    if ($aksi === 'ubah') {
        $aktif = empty($_POST['aktif']) ? 0 : 1;
        $menurunkan_sa = $target['peran'] === 'Super Admin' && (int)$target['aktif'] === 1 && ($peran !== 'Super Admin' || !$aktif);
        $galat = null;
        if (mb_strlen($nama) < 3) $galat = 'Nama petugas wajib diisi.';
        elseif (!$peran) $galat = 'Pilih peran.';
        elseif ($id === $saya && ($peran !== $target['peran'] || !$aktif)) $galat = 'Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri. Minta Super Admin lain untuk melakukannya.';
        elseif ($menurunkan_sa && jumlah_super_admin_aktif($conn) <= 1) $galat = 'Harus selalu ada minimal satu Super Admin aktif.';
        if ($galat) {
            flash($galat, 'gagal');
        } else {
            $stmt = $conn->prepare('UPDATE petugas SET nama = ?, peran = ?, aktif = ? WHERE id = ?');
            $stmt->bind_param('ssii', $nama, $peran, $aktif, $id);
            $stmt->execute();
            flash("Data user $nama disimpan" . ($aktif ? '.' : ' dan akun dinonaktifkan. Ia langsung keluar dari panel dan tidak bisa login lagi.'));
        }
        redirect('user.php');
    }

    if ($aksi === 'reset') {
        $galat = validasi_password_baru($_POST['password'] ?? '', $_POST['password2'] ?? '');
        if ($galat) {
            flash($galat, 'gagal');
        } else {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE petugas SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            flash('Password ' . $target['nama'] . ' berhasil direset. Berikan password baru kepada yang bersangkutan.');
        }
        redirect('user.php');
    }
}

$daftar = $conn->query("SELECT id, username, nama, peran, aktif, created_at FROM petugas
    ORDER BY aktif DESC, FIELD(peran, 'Super Admin', 'Admin', 'Petugas Loket'), nama")->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Kelola User';
$menu_aktif = 'user';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$opsi_peran = function ($terpilih) {
    $html = '';
    foreach (PERAN as $p) {
        $html .= '<option' . ($p === $terpilih ? ' selected' : '') . '>' . e($p) . '</option>';
    }
    return $html;
};
$warna_peran = ['Super Admin' => 'bg-primary text-white', 'Admin' => 'bg-secondary-fixed text-on-secondary-fixed', 'Petugas Loket' => 'bg-surface-container-high text-primary'];
$ket_peran = [
    'Super Admin' => 'Semua menu, termasuk Kelola User, hari layanan, dan logo.',
    'Admin' => 'Dashboard, Data WBP, Sanksi WBP, dan Tutup Jadwal.',
    'Petugas Loket' => 'Hanya Dashboard: melihat pendaftaran dan mencetak bukti.',
];
?>
<div class="grid lg:grid-cols-[380px_1fr] gap-4 items-start">
  <div class="space-y-4">
    <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="tambah">
      <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">person_add</span>Tambah User</h2>
      <label class="block text-label-md">Nama Petugas *<input name="nama" required maxlength="100" class="<?= $input ?>"></label>
      <label class="block text-label-md">Username *<input name="username" required maxlength="50" autocomplete="off" placeholder="mis. loket2" class="<?= $input ?>"></label>
      <label class="block text-label-md">Peran *<select name="peran" class="<?= $input ?>"><?= $opsi_peran('Petugas Loket') ?></select></label>
      <label class="block text-label-md">Password Awal (min. 10 karakter) *<input type="password" name="password" required autocomplete="new-password" class="<?= $input ?>"></label>
      <label class="block text-label-md">Ulangi Password *<input type="password" name="password2" required autocomplete="new-password" class="<?= $input ?>"></label>
      <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Tambah User</button>
    </form>
    <div class="bg-white rounded-2xl border border-surface-container-high p-5">
      <h3 class="text-title-md font-bold text-primary mb-2">Hak Akses Peran</h3>
      <ul class="space-y-2 text-body-sm">
        <?php foreach ($ket_peran as $p => $k): ?>
          <li><span class="inline-block px-2 py-0.5 rounded-md text-label-sm <?= $warna_peran[$p] ?>"><?= e($p) ?></span> <span class="text-on-surface-variant"><?= e($k) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <h2 class="p-4 border-b border-surface-container text-title-md font-bold text-primary"><?= count($daftar) ?> User</h2>
    <div class="divide-y divide-surface-container">
      <?php foreach ($daftar as $u): $diri = (int)$u['id'] === $saya; ?>
        <details class="group <?= $u['aktif'] ? '' : 'opacity-60' ?>">
          <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[1fr_auto] md:grid-cols-[1fr_130px_90px_24px] gap-3 items-center hover:bg-surface-bright">
            <span>
              <span class="font-semibold text-primary"><?= e($u['nama']) ?></span><?= $diri ? ' <span class="text-label-sm text-secondary">(Anda)</span>' : '' ?>
              <span class="block text-body-sm text-on-surface-variant"><?= e($u['username']) ?></span>
            </span>
            <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $warna_peran[$u['peran']] ?>"><?= e($u['peran']) ?></span>
            <span class="hidden md:block text-label-sm text-center <?= $u['aktif'] ? 'text-[#065F46]' : 'text-error' ?>"><?= $u['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
            <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
          </summary>
          <div class="px-4 pb-4 bg-surface-bright grid md:grid-cols-2 gap-4">
            <form method="post" class="space-y-2">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="ubah">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <span class="block text-label-md text-primary">Ubah data</span>
              <label class="block text-label-md">Nama<input name="nama" value="<?= e($u['nama']) ?>" required class="<?= $input ?>"></label>
              <label class="block text-label-md">Peran<select name="peran" class="<?= $input ?>" <?= $diri ? 'disabled' : '' ?>><?= $opsi_peran($u['peran']) ?></select></label>
              <?php if ($diri): ?><input type="hidden" name="peran" value="<?= e($u['peran']) ?>"><input type="hidden" name="aktif" value="1"><?php else: ?>
                <label class="flex items-center gap-2 text-label-md"><input type="checkbox" name="aktif" value="1" class="w-4 h-4 accent-[#00102d]" <?= $u['aktif'] ? 'checked' : '' ?>>Akun aktif (bisa login)</label>
              <?php endif; ?>
              <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan</button>
            </form>
            <form method="post" class="space-y-2">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="reset">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <span class="block text-label-md text-primary">Reset password (jika lupa)</span>
              <label class="block text-label-md">Password baru<input type="password" name="password" required autocomplete="new-password" class="<?= $input ?>"></label>
              <label class="block text-label-md">Ulangi password<input type="password" name="password2" required autocomplete="new-password" class="<?= $input ?>"></label>
              <button class="h-10 px-4 rounded-lg bg-surface-container-high text-primary font-bold">Reset Password</button>
            </form>
            <p class="md:col-span-2 text-body-sm text-outline">Dibuat <?= e(date('d/m/Y H:i', strtotime($u['created_at']))) ?></p>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
