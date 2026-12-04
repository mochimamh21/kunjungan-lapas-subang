<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('user');

$saya = (int)$_SESSION['petugas_id'];

// Super Admin selalu memegang semua akses (NULL); selainnya daftar fitur yang dicentang.
function fitur_dari_post($peran) {
    if ($peran === 'Super Admin') return null;
    $dipilih = array_values(array_intersect(array_keys(FITUR_AKSES), array_map('strval', (array)($_POST['fitur'] ?? []))));
    if (in_array('hari_layanan', $dipilih, true) && !in_array('tutup_jadwal', $dipilih, true)) {
        $dipilih[] = 'tutup_jadwal';
    }
    return implode(',', $dipilih);
}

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
            $fitur = fitur_dari_post($peran);
            $stmt = $conn->prepare('INSERT INTO petugas (username, nama, password_hash, peran, fitur) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $username, $nama, $hash, $peran, $fitur);
            try {
                $stmt->execute();
                catat_aksi($conn, 'petugas_tambah', "$nama ($username) sebagai $peran");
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
            $fitur = fitur_dari_post($peran);
            $stmt = $conn->prepare('UPDATE petugas SET nama = ?, peran = ?, aktif = ?, fitur = ? WHERE id = ?');
            $stmt->bind_param('ssisi', $nama, $peran, $aktif, $fitur, $id);
            $stmt->execute();
            // Peran lama ikut dicatat: kenaikan hak akses adalah hal yang paling perlu bisa ditelusuri belakangan.
            $ubahan = $target['peran'] === $peran ? $peran : $target['peran'] . ' -> ' . $peran;
            catat_aksi($conn, 'petugas_ubah', "$nama ({$target['username']}): $ubahan, " . ($aktif ? 'aktif' : 'dinonaktifkan'));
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
            catat_aksi($conn, 'sandi_ubah', 'Reset password akun ' . $target['nama'] . ' (' . $target['username'] . ')');
            flash('Password ' . $target['nama'] . ' berhasil direset. Berikan password baru kepada yang bersangkutan.');
        }
        redirect('user.php');
    }
}

$daftar = $conn->query("SELECT id, username, nama, peran, aktif, fitur, created_at FROM petugas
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
$ket_peran = ['Super Admin' => 'Semua menu, termasuk Kelola User.'];
foreach (['Admin', 'Petugas Loket'] as $p) {
    $ket_peran[$p] = 'Dashboard' . implode('', array_map(fn($k) => ', ' . FITUR_AKSES[$k], fitur_bawaan($p))) . '.';
}
$kotak_fitur = function (array $terpilih, $peran_sa) {
    $html = '<div class="kotak-fitur' . ($peran_sa ? ' hidden' : '') . '"><span class="block text-label-md text-primary">Fitur yang boleh diakses</span>'
        . '<p class="text-body-sm text-on-surface-variant mb-2">Dashboard selalu tersedia. Centang menu lain yang boleh dibuka user ini.</p><div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">';
    foreach (FITUR_AKSES as $kunci => $label) {
        $html .= '<label class="flex items-start gap-2 text-body-sm"><input type="checkbox" name="fitur[]" value="' . e($kunci) . '" class="mt-0.5 w-4 h-4 accent-[#00102d]"'
            . (in_array($kunci, $terpilih, true) ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    }
    return $html . '</div></div><p class="catatan-sa text-body-sm text-on-surface-variant' . ($peran_sa ? '' : ' hidden') . '">Super Admin otomatis memiliki semua akses, termasuk Kelola User.</p>';
};
$bawaan_per_peran = ['Super Admin' => array_keys(FITUR_AKSES), 'Admin' => fitur_bawaan('Admin'), 'Petugas Loket' => fitur_bawaan('Petugas Loket')];
?>
<div class="grid grid-cols-1 lg:grid-cols-[380px_minmax(0,1fr)] gap-4 items-start">
  <div class="space-y-4">
    <form method="post" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="tambah">
      <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">person_add</span>Tambah User</h2>
      <label class="block text-label-md">Nama Petugas *<input name="nama" required maxlength="100" class="<?= $input ?>"></label>
      <label class="block text-label-md">Username *<input name="username" required maxlength="50" autocomplete="off" placeholder="mis. loket2" class="<?= $input ?>"></label>
      <label class="block text-label-md">Peran *<select name="peran" class="<?= $input ?>"><?= $opsi_peran('Petugas Loket') ?></select></label>
      <?= $kotak_fitur(fitur_bawaan('Petugas Loket'), false) ?>
      <label class="block text-label-md">Password Awal (min. 10 karakter) *<input type="password" name="password" required autocomplete="new-password" class="<?= $input ?>"></label>
      <label class="block text-label-md">Ulangi Password *<input type="password" name="password2" required autocomplete="new-password" class="<?= $input ?>"></label>
      <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Tambah User</button>
    </form>
    <div class="bg-white rounded-2xl border border-surface-container-high p-5">
      <h3 class="text-title-md font-bold text-primary mb-1">Paket Bawaan Peran</h3>
      <p class="text-body-sm text-on-surface-variant mb-2">Saat peran dipilih, centang fitur terisi otomatis sesuai paket ini. Anda bebas menambah atau mengurangi per user.</p>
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
          <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_130px_90px_24px] gap-3 items-center hover:bg-surface-bright">
            <span class="min-w-0 break-words">
              <span class="font-semibold text-primary"><?= e($u['nama']) ?></span><?= $diri ? ' <span class="text-label-sm text-secondary">(Anda)</span>' : '' ?>
              <span class="block text-body-sm text-on-surface-variant"><?= e($u['username']) ?>
                <?php if ($u['peran'] !== 'Super Admin' && ($fitur_u = baca_fitur($u['fitur'])) !== null && array_merge(array_diff($fitur_u, fitur_bawaan($u['peran'])), array_diff(fitur_bawaan($u['peran']), $fitur_u))): ?>
                  <span class="ml-1 px-1.5 py-0.5 rounded-md bg-[#FFFBEB] text-[#92400E] text-label-sm">Akses disesuaikan</span>
                <?php endif; ?>
              </span>
            </span>
            <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $warna_peran[$u['peran']] ?>"><?= e($u['peran']) ?></span>
            <span class="hidden md:block text-label-sm text-center <?= $u['aktif'] ? 'text-[#065F46]' : 'text-error' ?>"><?= $u['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
            <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
          </summary>
          <div class="px-4 pb-4 bg-surface-bright grid grid-cols-1 md:grid-cols-2 gap-4">
            <form method="post" class="space-y-2">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="ubah">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <span class="block text-label-md text-primary">Ubah data</span>
              <label class="block text-label-md">Nama<input name="nama" value="<?= e($u['nama']) ?>" required class="<?= $input ?>"></label>
              <label class="block text-label-md">Peran<select name="peran" class="<?= $input ?>" <?= $diri ? 'disabled' : '' ?>><?= $opsi_peran($u['peran']) ?></select></label>
              <?= $kotak_fitur(baca_fitur($u['fitur']) ?? fitur_bawaan($u['peran']), $u['peran'] === 'Super Admin') ?>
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
<script>
  (function () {
    var BAWAAN = <?= json_encode($bawaan_per_peran) ?>;
    document.querySelectorAll('form').forEach(function (form) {
      var kotak = form.querySelector('.kotak-fitur');
      var pilih = form.querySelector('select[name="peran"]');
      if (!kotak || !pilih) return;
      var catatan = form.querySelector('.catatan-sa');
      var cek = kotak.querySelectorAll('input[type="checkbox"]');
      pilih.addEventListener('change', function () {
        var sa = pilih.value === 'Super Admin';
        kotak.classList.toggle('hidden', sa);
        catatan.classList.toggle('hidden', !sa);
        if (!sa) cek.forEach(function (c) { c.checked = BAWAAN[pilih.value].indexOf(c.value) !== -1; });
      });
      kotak.addEventListener('change', function (ev) {
        var t = ev.target;
        cek.forEach(function (c) {
          if (t.value === 'hari_layanan' && t.checked && c.value === 'tutup_jadwal') c.checked = true;
          if (t.value === 'tutup_jadwal' && !t.checked && c.value === 'hari_layanan') c.checked = false;
        });
      });
    });
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
