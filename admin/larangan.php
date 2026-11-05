<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas();
pastikan_tabel_larangan($conn);

const LAMA_LARANGAN = ['1 week' => '1 minggu', '1 month' => '1 bulan', '3 months' => '3 bulan', '6 months' => '6 bulan', '1 year' => '1 tahun'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM larangan_kunjungan WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Larangan dicabut. Orang tersebut sudah dapat mendaftar kembali.');
        redirect('larangan.php');
    }

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));
        $nomor = strtoupper(preg_replace('/\s+/', '', $_POST['nomor_identitas'] ?? ''));
        $alasan = trim($_POST['alasan'] ?? '');
        $mulai = $_POST['tanggal_mulai'] ?? '';
        $selesai = $_POST['tanggal_selesai'] ?? '';
        $galat = null;
        if (mb_strlen($nama) < 3) $galat = 'Nama lengkap wajib diisi (sesuai identitas).';
        elseif ($nomor !== '' && !preg_match('/^[A-Z0-9\-]{4,30}$/', $nomor)) $galat = 'Nomor identitas tidak valid.';
        elseif (mb_strlen($alasan) < 3) $galat = 'Alasan / jenis pelanggaran wajib diisi.';
        elseif (!DateTime::createFromFormat('Y-m-d', $mulai) || !DateTime::createFromFormat('Y-m-d', $selesai)) $galat = 'Isi tanggal mulai dan tanggal selesai.';
        elseif ($selesai < $mulai) $galat = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';

        if ($galat) {
            flash($galat, 'gagal');
            redirect('larangan.php');
        }

        $petugas = $_SESSION['petugas_nama'] ?? '';
        if ($aksi === 'ubah') {
            $stmt = $conn->prepare('UPDATE larangan_kunjungan SET nama = ?, nomor_identitas = ?, alasan = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $nama, $nomor, $alasan, $mulai, $selesai, $id);
        } else {
            $stmt = $conn->prepare('INSERT INTO larangan_kunjungan (nama, nomor_identitas, alasan, tanggal_mulai, tanggal_selesai, dicatat_oleh) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $nama, $nomor, $alasan, $mulai, $selesai, $petugas);
        }
        $stmt->execute();

        // Pendaftaran yang sudah terlanjur dibuat dalam masa larangan.
        $sql = 'SELECT DISTINCT p.kode_booking, p.tanggal_kunjungan FROM pendaftaran p LEFT JOIN pengikut k ON k.pendaftaran_id = p.id
            WHERE p.tanggal_kunjungan BETWEEN ? AND ? AND ' . ($nomor !== ''
                ? '(p.nomor_identitas = ? OR k.nomor_identitas = ?)'
                : '(LOWER(p.nama_ketua) = LOWER(?) OR LOWER(k.nama) = LOWER(?))');
        $kunci = $nomor !== '' ? $nomor : $nama;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $mulai, $selesai, $kunci, $kunci);
        $stmt->execute();
        $bentrok = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $pesan = 'Larangan berkunjung a.n ' . $nama . ' disimpan (' . tanggal_indo($mulai) . ' s.d. ' . tanggal_indo($selesai) . ').';
        if ($bentrok) {
            $pesan .= "\nPerhatian: orang ini sudah terdaftar pada jadwal dalam masa larangan: "
                . implode(', ', array_map(fn($b) => $b['kode_booking'] . ' (' . tanggal_indo($b['tanggal_kunjungan']) . ')', $bentrok))
                . '. Pendaftaran tersebut tidak dibatalkan otomatis; tolak di loket atau hubungi pendaftar.';
        }
        flash($pesan, $bentrok ? 'gagal' : 'sukses');
        redirect('larangan.php');
    }
}

$hari_ini = date('Y-m-d');
$cari = trim($_GET['q'] ?? '');
$tampil_selesai = isset($_GET['selesai']);
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$sql = 'SELECT * FROM larangan_kunjungan WHERE (nama LIKE ? OR nomor_identitas LIKE ?) AND tanggal_selesai ' . ($tampil_selesai ? '<' : '>=') . ' ?
    ORDER BY ' . ($tampil_selesai ? 'tanggal_selesai DESC LIMIT 100' : 'tanggal_mulai, nama');
$stmt = $conn->prepare($sql);
$stmt->bind_param('sss', $pola, $pola, $hari_ini);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Larangan Berkunjung';
$menu_aktif = 'larangan';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$pilihan_lama = function () {
    $html = '<option value="">Atur manual</option>';
    foreach (LAMA_LARANGAN as $nilai => $label) {
        $html .= '<option value="' . e($nilai) . '">' . e($label) . '</option>';
    }
    return $html;
};
?>
<div class="grid lg:grid-cols-[400px_1fr] gap-4 items-start">
  <form method="post" class="form-larangan bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="tambah">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">person_off</span>Tambah Larangan Berkunjung</h2>
    <p class="text-body-sm text-on-surface-variant">Selama masa larangan, orang ini tidak bisa mendaftar, baik sebagai pengunjung utama maupun pengikut rombongan.</p>
    <label class="block text-label-md">Nama Lengkap (sesuai identitas) *<input name="nama" required maxlength="100" class="<?= $input ?>"></label>
    <label class="block text-label-md">NIK / Nomor Identitas
      <input name="nomor_identitas" maxlength="30" class="<?= $input ?> tabular" placeholder="Disarankan diisi">
      <span class="block font-normal text-body-sm text-on-surface-variant mt-1">Jika diisi, pengecekan memakai nomor ini. Jika kosong, pengecekan memakai nama lengkap yang sama persis.</span>
    </label>
    <label class="block text-label-md">Alasan / Jenis Pelanggaran *<input name="alasan" required maxlength="255" placeholder="mis. membawa HP ke ruang kunjungan" class="<?= $input ?>"></label>
    <div class="grid grid-cols-2 gap-2">
      <label class="block text-label-md">Mulai *<input type="date" name="tanggal_mulai" value="<?= $hari_ini ?>" required class="<?= $input ?>"></label>
      <label class="block text-label-md">Lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
    </div>
    <label class="block text-label-md">Sampai dengan (tanggal terakhir larangan) *<input type="date" name="tanggal_selesai" required class="<?= $input ?>"></label>
    <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Simpan Larangan</button>
  </form>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <form method="get" class="p-4 flex flex-wrap items-center gap-2 border-b border-surface-container">
      <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama / NIK" class="h-10 px-3 rounded-lg border border-outline-variant w-56">
      <?php if ($tampil_selesai): ?><input type="hidden" name="selesai" value="1"><?php endif; ?>
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Cari</button>
      <div class="ml-auto inline-flex p-1 bg-surface-container-low rounded-lg text-label-md">
        <a href="larangan.php" class="px-3 py-1.5 rounded-md <?= !$tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Aktif &amp; mendatang</a>
        <a href="larangan.php?selesai=1" class="px-3 py-1.5 rounded-md <?= $tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Sudah berakhir</a>
      </div>
    </form>
    <?php if (!$daftar): ?>
      <p class="p-6 text-center text-on-surface-variant"><?= $tampil_selesai ? 'Belum ada larangan yang berakhir.' : 'Tidak ada larangan berkunjung yang aktif.' ?></p>
    <?php endif; ?>
    <div class="divide-y divide-surface-container">
      <?php foreach ($daftar as $l):
          $status = $l['tanggal_selesai'] < $hari_ini ? ['Berakhir', 'bg-surface-container-high text-on-surface-variant']
              : ($l['tanggal_mulai'] > $hari_ini ? ['Mendatang', 'bg-[#FFFBEB] text-[#92400E]'] : ['Aktif', 'bg-[#FEF2F2] text-[#991B1B]']);
      ?>
        <details class="group">
          <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[1fr_auto] md:grid-cols-[1fr_230px_90px_24px] gap-3 items-center hover:bg-surface-bright">
            <span>
              <span class="font-semibold text-primary"><?= e($l['nama']) ?></span>
              <?php if ($l['nomor_identitas']): ?><span class="text-body-sm text-on-surface-variant tabular"> • <?= e($l['nomor_identitas']) ?></span><?php endif; ?>
              <span class="block text-body-sm text-on-surface-variant"><?= e($l['alasan']) ?></span>
            </span>
            <span class="hidden md:block text-body-sm"><?= e(tanggal_indo($l['tanggal_mulai'])) ?><br>s.d. <?= e(tanggal_indo($l['tanggal_selesai'])) ?></span>
            <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $status[1] ?>"><?= $status[0] ?></span>
            <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
          </summary>
          <div class="px-4 pb-4 bg-surface-bright">
            <form method="post" class="form-larangan grid sm:grid-cols-2 lg:grid-cols-3 gap-2 items-end">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="ubah">
              <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <label class="text-label-md">Nama<input name="nama" value="<?= e($l['nama']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">NIK / Nomor Identitas<input name="nomor_identitas" value="<?= e($l['nomor_identitas']) ?>" class="<?= $input ?> tabular"></label>
              <label class="text-label-md">Alasan<input name="alasan" value="<?= e($l['alasan']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Mulai<input type="date" name="tanggal_mulai" value="<?= e($l['tanggal_mulai']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Perpanjang / ubah lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
              <label class="text-label-md">Sampai dengan<input type="date" name="tanggal_selesai" value="<?= e($l['tanggal_selesai']) ?>" required class="<?= $input ?>"></label>
              <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan Perubahan</button>
            </form>
            <form method="post" class="mt-2" onsubmit="return confirm('Cabut larangan untuk <?= e(addslashes($l['nama'])) ?>?')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">lock_open</span>Cabut larangan</button>
            </form>
            <p class="mt-2 text-body-sm text-outline">Dicatat <?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?><?= $l['dicatat_oleh'] ? ' oleh ' . e($l['dicatat_oleh']) : '' ?></p>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
  // Isi "Sampai dengan" otomatis dari tanggal mulai + lama yang dipilih.
  document.querySelectorAll('.form-larangan').forEach(function (form) {
    var mulai = form.querySelector('[name="tanggal_mulai"]');
    var lama = form.querySelector('.pilih-lama');
    var selesai = form.querySelector('[name="tanggal_selesai"]');
    function hitung() {
      if (!lama.value || !mulai.value) return;
      var p = lama.value.split(' ');
      var n = parseInt(p[0], 10);
      var d = new Date(mulai.value + 'T00:00:00');
      if (p[1].indexOf('week') === 0) d.setDate(d.getDate() + 7 * n);
      else if (p[1].indexOf('month') === 0) d.setMonth(d.getMonth() + n);
      else d.setFullYear(d.getFullYear() + n);
      d.setDate(d.getDate() - 1);
      selesai.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    lama.addEventListener('change', hitung);
    mulai.addEventListener('change', hitung);
  });
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
