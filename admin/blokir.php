<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('blokir');
pastikan_tabel_blokir($conn);

const LAMA_BLOKIR = ['1 month' => '1 bulan', '3 months' => '3 bulan', '6 months' => '6 bulan', '1 year' => '1 tahun', '2 years' => '2 tahun'];

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template-blokir-pengunjung.csv"');
    echo "\xEF\xBB\xBFnomor_identitas;nama;alasan;tanggal_mulai;tanggal_selesai\n";
    echo "3213015506900003;Contoh Pelanggar;Memalsukan NIK saat mendaftar;2026-11-10;2027-05-10\n";
    echo "3213015506900004;Contoh Permanen;Berulang kali memalsukan identitas;10/11/2026;\n";
    exit;
}

// Pendaftaran yang sudah ada dan memuat nomor identitas tersebut (sebagai ketua atau pengikut) dalam rentang blokir.
function pendaftaran_terdampak($conn, $nomor, $mulai, $selesai) {
    $akhir = $selesai ?: '9999-12-31';
    $stmt = $conn->prepare('SELECT kode_booking, nama_ketua, tanggal_kunjungan FROM pendaftaran
        WHERE tanggal_kunjungan BETWEEN ? AND ? AND (nomor_identitas = ? OR id IN (SELECT pendaftaran_id FROM pengikut WHERE nomor_identitas = ?))
        ORDER BY tanggal_kunjungan');
    $stmt->bind_param('ssss', $mulai, $akhir, $nomor, $nomor);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function ringkas_terdampak(array $daftar) {
    if (!$daftar) return '';
    return "\nPerhatian: sudah ada " . count($daftar) . " pendaftaran yang memuat nomor identitas ini dalam masa blokir:\n"
        . implode("\n", array_map(fn($b) => '• ' . $b['kode_booking'] . ' — ' . $b['nama_ketua'] . ' (' . tanggal_indo($b['tanggal_kunjungan']) . ')', array_slice($daftar, 0, 10)))
        . "\nPendaftaran tersebut tidak dibatalkan otomatis. Periksa saat check-in atau hubungi pendaftar.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $petugas = $_SESSION['petugas_nama'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        // Identitas sasaran dibaca sebelum dihapus, agar jejak audit tetap menyebut siapa yang dicabut blokirnya.
        $cari = $conn->prepare('SELECT nama, nomor_identitas FROM blokir_pengunjung WHERE id = ?');
        $cari->bind_param('i', $id);
        $cari->execute();
        $sasaran = $cari->get_result()->fetch_assoc();
        $stmt = $conn->prepare('DELETE FROM blokir_pengunjung WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($sasaran) {
            catat_aksi($conn, 'blokir_hapus', $sasaran['nama'] . ' (' . samarkan_nomor($sasaran['nomor_identitas']) . ')');
        }
        flash('Blokir dicabut. Nomor identitas tersebut dapat mendaftar kembali.');
        redirect('blokir.php');
    }

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id = (int)($_POST['id'] ?? 0);
        $nomor = normalisasi_nomor_identitas($_POST['nomor_identitas'] ?? '');
        $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));
        $alasan = trim($_POST['alasan'] ?? '');
        $mulai = $_POST['tanggal_mulai'] ?? '';
        $permanen = !empty($_POST['permanen']);
        $selesai = $permanen ? null : ($_POST['tanggal_selesai'] ?? '');

        $galat = null;
        if (!preg_match('/^[A-Z0-9\-]{4,30}$/', $nomor)) $galat = 'Nomor identitas 4-30 karakter (huruf/angka).';
        elseif (mb_strlen($nama) < 3) $galat = 'Nama pelanggar wajib diisi (untuk catatan petugas).';
        elseif (mb_strlen($alasan) < 3) $galat = 'Alasan / jenis pelanggaran wajib diisi.';
        elseif (!DateTime::createFromFormat('Y-m-d', $mulai)) $galat = 'Isi tanggal mulai.';
        elseif (!$permanen && !DateTime::createFromFormat('Y-m-d', (string)$selesai)) $galat = 'Isi tanggal selesai, atau centang "Tanpa batas waktu".';
        elseif (!$permanen && $selesai < $mulai) $galat = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        if ($galat) {
            flash($galat, 'gagal');
            redirect('blokir.php');
        }
        $alasan = mb_substr($alasan, 0, 255);

        if ($aksi === 'ubah') {
            $stmt = $conn->prepare('UPDATE blokir_pengunjung SET nomor_identitas = ?, nama = ?, alasan = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $nomor, $nama, $alasan, $mulai, $selesai, $id);
        } else {
            $stmt = $conn->prepare('INSERT INTO blokir_pengunjung (nomor_identitas, nama, alasan, tanggal_mulai, tanggal_selesai, dicatat_oleh) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $nomor, $nama, $alasan, $mulai, $selesai, $petugas);
        }
        $stmt->execute();
        // Nomor identitas disamarkan di jejak audit: tabel blokir sudah menyimpan yang asli, jadi NIK utuh
        // tidak perlu digandakan ke tabel lain.
        catat_aksi($conn, 'blokir_tambah', ($aksi === 'ubah' ? 'Ubah blokir ' : 'Blokir ') . $nama . ' (' . samarkan_nomor($nomor) . ') - ' . $alasan);
        $pesan = "Blokir $nama (" . samarkan_nomor($nomor) . ') disimpan: ' . ($permanen ? 'sejak ' . tanggal_indo($mulai) . ' tanpa batas waktu' : tanggal_indo($mulai) . ' s.d. ' . tanggal_indo($selesai)) . '.';
        $terdampak = pendaftaran_terdampak($conn, $nomor, $mulai, $selesai);
        flash($pesan . ringkas_terdampak($terdampak), $terdampak ? 'gagal' : 'sukses');
        redirect('blokir.php');
    }

    if ($aksi === 'csv') {
        $data = baca_csv_unggahan(['nomor_identitas', 'alasan', 'tanggal_mulai'], 'blokir.php');
        $ada = $conn->prepare('SELECT id FROM blokir_pengunjung WHERE nomor_identitas = ? AND alasan = ? AND tanggal_mulai = ? AND tanggal_selesai <=> ?');
        $tambah = $conn->prepare('INSERT INTO blokir_pengunjung (nomor_identitas, nama, alasan, tanggal_mulai, tanggal_selesai, dicatat_oleh) VALUES (?, ?, ?, ?, ?, ?)');
        $disimpan = $kembar = $terdampak = 0;
        $salah = [];
        $conn->begin_transaction();
        foreach ($data as $no => $r) {
            $nomor = normalisasi_nomor_identitas($r['nomor_identitas']);
            $nama = preg_replace('/\s+/', ' ', trim($r['nama'] ?? ''));
            $alasan = mb_substr(trim($r['alasan']), 0, 255);
            $mulai = tanggal_csv($r['tanggal_mulai']);
            $teks_selesai = trim((string)($r['tanggal_selesai'] ?? ''));
            $selesai = $teks_selesai === '' || strcasecmp($teks_selesai, 'permanen') === 0 ? null : tanggal_csv($teks_selesai);
            if (!preg_match('/^[A-Z0-9\-]{4,30}$/', $nomor)) $galat = 'nomor identitas tidak valid';
            elseif (mb_strlen($alasan) < 3) $galat = 'alasan kosong';
            elseif (!$mulai) $galat = 'tanggal mulai tidak valid (pakai 2026-11-30 atau 30/11/2026)';
            elseif ($teks_selesai !== '' && strcasecmp($teks_selesai, 'permanen') !== 0 && !$selesai) $galat = 'tanggal selesai tidak valid';
            elseif ($selesai !== null && $selesai < $mulai) $galat = 'tanggal selesai sebelum tanggal mulai';
            else $galat = null;
            if ($galat) {
                $salah[] = "Baris $no: $galat";
                continue;
            }
            $ada->bind_param('ssss', $nomor, $alasan, $mulai, $selesai);
            $ada->execute();
            if ($ada->get_result()->num_rows) {
                $kembar++;
                continue;
            }
            $tambah->bind_param('ssssss', $nomor, $nama, $alasan, $mulai, $selesai, $petugas);
            $tambah->execute();
            $disimpan++;
            $terdampak += count(pendaftaran_terdampak($conn, $nomor, $mulai, $selesai));
        }
        $conn->commit();
        $pesan = "Import blokir selesai: $disimpan ditambahkan" . ($kembar ? ", $kembar dilewati karena sudah tercatat" : '') . '.';
        if ($salah) $pesan .= "\n" . count($salah) . " baris dilewati:\n" . implode("\n", array_slice($salah, 0, 10)) . (count($salah) > 10 ? "\n..." : '');
        if ($terdampak) $pesan .= "\nPerhatian: $terdampak pendaftaran yang sudah ada memuat nomor identitas yang baru diblokir. Periksa saat check-in.";
        flash($pesan, ($salah || $terdampak) ? 'gagal' : 'sukses');
        redirect('blokir.php');
    }
}

$hari_ini = date('Y-m-d');
$cari = trim($_GET['q'] ?? '');
$tampil_selesai = isset($_GET['selesai']);
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$sql = 'SELECT * FROM blokir_pengunjung WHERE (nomor_identitas LIKE ? OR nama LIKE ? OR alasan LIKE ?) AND '
    . ($tampil_selesai ? 'tanggal_selesai IS NOT NULL AND tanggal_selesai < ?' : '(tanggal_selesai IS NULL OR tanggal_selesai >= ?)')
    . ' ORDER BY ' . ($tampil_selesai ? 'tanggal_selesai DESC LIMIT 100' : 'tanggal_mulai, nama');
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $pola, $pola, $pola, $hari_ini);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Blokir Pengunjung';
$menu_aktif = 'blokir';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$pilihan_lama = function () {
    $html = '<option value="">Atur manual</option>';
    foreach (LAMA_BLOKIR as $nilai => $label) {
        $html .= '<option value="' . e($nilai) . '">' . e($label) . '</option>';
    }
    return $html;
};
?>
<div class="grid grid-cols-1 lg:grid-cols-[400px_minmax(0,1fr)] gap-4 items-start">
  <div class="space-y-4">
    <form method="post" class="form-blokir bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="tambah">
      <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">person_off</span>Blokir Pengunjung</h2>
      <p class="text-body-sm text-on-surface-variant">Untuk pengunjung yang melanggar, misalnya memalsukan NIK. Nomor identitas ini ditolak saat mendaftar sebagai pengunjung utama <strong>maupun sebagai pengikut rombongan orang lain</strong>.</p>
      <label class="block text-label-md">Nomor identitas / NIK *<input name="nomor_identitas" required maxlength="30" inputmode="numeric" autocomplete="off" placeholder="16 digit NIK" class="<?= $input ?> tabular"></label>
      <label class="block text-label-md">Nama pelanggar * <span class="text-on-surface-variant">(catatan petugas, tidak ditampilkan ke pengunjung)</span><input name="nama" required maxlength="100" class="<?= $input ?>"></label>
      <label class="block text-label-md">Alasan / Jenis Pelanggaran *<input name="alasan" required maxlength="255" placeholder="mis. memalsukan NIK saat mendaftar" class="<?= $input ?>"></label>
      <div class="grid grid-cols-2 gap-2">
        <label class="block text-label-md">Mulai *<input type="date" name="tanggal_mulai" value="<?= $hari_ini ?>" required class="<?= $input ?>"></label>
        <label class="block text-label-md">Lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
      </div>
      <label class="block text-label-md">Sampai dengan (hari terakhir blokir)<input type="date" name="tanggal_selesai" class="<?= $input ?>"></label>
      <label class="flex items-center gap-2 text-label-md"><input type="checkbox" name="permanen" value="1" class="cek-permanen w-4 h-4 accent-[#00102d]">Tanpa batas waktu (permanen)</label>
      <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Simpan Blokir</button>
    </form>

    <form method="post" enctype="multipart/form-data" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="csv">
      <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">upload_file</span>Blokir Banyak via CSV</h2>
      <p class="text-body-sm text-on-surface-variant">Kolom: <code>nomor_identitas, nama, alasan, tanggal_mulai, tanggal_selesai</code>. Kosongkan tanggal_selesai (atau tulis <code>permanen</code>) untuk tanpa batas waktu. Data yang sama persis dilewati. <a href="?template=1" class="text-primary underline">Unduh template</a></p>
      <input type="file" name="csv" accept=".csv,text/csv" required class="w-full text-body-sm file:mr-3 file:h-10 file:px-4 file:rounded-lg file:border-0 file:bg-surface-container-high file:text-primary file:font-semibold">
      <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Import Blokir</button>
    </form>
  </div>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <form method="get" class="p-4 flex flex-wrap items-center gap-2 border-b border-surface-container">
      <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari NIK / nama / alasan" class="h-10 px-3 rounded-lg border border-outline-variant w-56">
      <?php if ($tampil_selesai): ?><input type="hidden" name="selesai" value="1"><?php endif; ?>
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Cari</button>
      <div class="ml-auto inline-flex p-1 bg-surface-container-low rounded-lg text-label-md">
        <a href="blokir.php" class="px-3 py-1.5 rounded-md <?= !$tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Aktif &amp; mendatang</a>
        <a href="blokir.php?selesai=1" class="px-3 py-1.5 rounded-md <?= $tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Sudah berakhir</a>
      </div>
    </form>
    <?php if (!$daftar): ?>
      <p class="p-6 text-center text-on-surface-variant"><?= $tampil_selesai ? 'Belum ada blokir yang berakhir.' : 'Tidak ada pengunjung yang sedang diblokir.' ?></p>
    <?php endif; ?>
    <div class="divide-y divide-surface-container">
      <?php foreach ($daftar as $b):
          $status = $b['tanggal_selesai'] !== null && $b['tanggal_selesai'] < $hari_ini ? ['Berakhir', 'bg-surface-container-high text-on-surface-variant']
              : ($b['tanggal_mulai'] > $hari_ini ? ['Mendatang', 'bg-[#FFFBEB] text-[#92400E]'] : [$b['tanggal_selesai'] === null ? 'Permanen' : 'Aktif', 'bg-[#FEF2F2] text-[#991B1B]']);
      ?>
        <details class="group">
          <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_230px_90px_24px] gap-3 items-center hover:bg-surface-bright">
            <span class="min-w-0 break-words">
              <span class="font-semibold text-primary"><?= e($b['nama'] ?: '(tanpa nama)') ?></span>
              <span class="text-body-sm text-on-surface-variant tabular"> • <?= e($b['nomor_identitas']) ?></span>
              <span class="block text-body-sm text-on-surface-variant"><?= e($b['alasan']) ?></span>
            </span>
            <span class="hidden md:block text-body-sm"><?= e(tanggal_indo($b['tanggal_mulai'])) ?><br><?= $b['tanggal_selesai'] === null ? 'tanpa batas waktu' : 's.d. ' . e(tanggal_indo($b['tanggal_selesai'])) ?></span>
            <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $status[1] ?>"><?= $status[0] ?></span>
            <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
          </summary>
          <div class="px-4 pb-4 bg-surface-bright">
            <form method="post" class="form-blokir grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 items-end">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="ubah">
              <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <label class="text-label-md sm:col-span-2">Nomor identitas<input name="nomor_identitas" value="<?= e($b['nomor_identitas']) ?>" required class="<?= $input ?> tabular"></label>
              <label class="text-label-md sm:col-span-2">Nama<input name="nama" value="<?= e($b['nama']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md sm:col-span-2 lg:col-span-4">Alasan<input name="alasan" value="<?= e($b['alasan']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Mulai<input type="date" name="tanggal_mulai" value="<?= e($b['tanggal_mulai']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Ubah lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
              <label class="text-label-md">Sampai dengan<input type="date" name="tanggal_selesai" value="<?= e($b['tanggal_selesai'] ?? '') ?>" class="<?= $input ?>"></label>
              <label class="flex items-center gap-2 text-label-md h-10"><input type="checkbox" name="permanen" value="1" <?= $b['tanggal_selesai'] === null ? 'checked' : '' ?> class="cek-permanen w-4 h-4 accent-[#00102d]">Tanpa batas waktu</label>
              <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan Perubahan</button>
            </form>
            <form method="post" class="mt-2" onsubmit="return confirm('Cabut blokir ini? Nomor identitas tersebut dapat mendaftar kembali.')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">lock_open</span>Cabut blokir</button>
            </form>
            <p class="mt-2 text-body-sm text-outline">Dicatat <?= e(date('d/m/Y H:i', strtotime($b['created_at']))) ?><?= $b['dicatat_oleh'] ? ' oleh ' . e($b['dicatat_oleh']) : '' ?></p>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
  // "Sampai dengan" terisi otomatis dari tanggal mulai + lama; centang "Tanpa batas waktu" mengosongkannya.
  document.querySelectorAll('.form-blokir').forEach(function (form) {
    var mulai = form.querySelector('[name="tanggal_mulai"]');
    var lama = form.querySelector('.pilih-lama');
    var selesai = form.querySelector('[name="tanggal_selesai"]');
    var permanen = form.querySelector('.cek-permanen');
    function atur() {
      selesai.disabled = permanen.checked;
      selesai.classList.toggle('opacity-50', permanen.checked);
    }
    function hitung() {
      if (!lama.value || !mulai.value) return;
      var p = lama.value.split(' ');
      var n = parseInt(p[0], 10);
      var d = new Date(mulai.value + 'T00:00:00');
      if (p[1].indexOf('month') === 0) d.setMonth(d.getMonth() + n);
      else d.setFullYear(d.getFullYear() + n);
      d.setDate(d.getDate() - 1);
      selesai.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
      permanen.checked = false;
      atur();
    }
    lama.addEventListener('change', hitung);
    mulai.addEventListener('change', hitung);
    permanen.addEventListener('change', atur);
    atur();
  });
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
