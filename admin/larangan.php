<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('sanksi');
pastikan_tabel_sanksi($conn);

const LAMA_SANKSI = ['1 week' => '1 minggu', '2 weeks' => '2 minggu', '1 month' => '1 bulan', '3 months' => '3 bulan', '6 months' => '6 bulan', '1 year' => '1 tahun'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM sanksi_wbp WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Sanksi dicabut. WBP tersebut sudah dapat dikunjungi kembali.');
        redirect('larangan.php');
    }

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id = (int)($_POST['id'] ?? 0);
        $wbp_id = (int)($_POST['wbp_id'] ?? 0);
        $alasan = trim($_POST['alasan'] ?? '');
        $mulai = $_POST['tanggal_mulai'] ?? '';
        $selesai = $_POST['tanggal_selesai'] ?? '';

        if ($aksi === 'ubah') {
            $stmt = $conn->prepare('SELECT wbp_id FROM sanksi_wbp WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $wbp_id = (int)($stmt->get_result()->fetch_row()[0] ?? 0);
        }
        $stmt = $conn->prepare('SELECT id, nama_wbp, bin_binti FROM wbp WHERE id = ?');
        $stmt->bind_param('i', $wbp_id);
        $stmt->execute();
        $wbp = $stmt->get_result()->fetch_assoc();

        $galat = null;
        if (!$wbp) $galat = 'Pilih WBP dari hasil pencarian.';
        elseif (mb_strlen($alasan) < 3) $galat = 'Alasan / jenis pelanggaran wajib diisi.';
        elseif (!DateTime::createFromFormat('Y-m-d', $mulai) || !DateTime::createFromFormat('Y-m-d', $selesai)) $galat = 'Isi tanggal mulai dan tanggal selesai.';
        elseif ($selesai < $mulai) $galat = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        if ($galat) {
            flash($galat, 'gagal');
            redirect('larangan.php');
        }

        if ($aksi === 'ubah') {
            $stmt = $conn->prepare('UPDATE sanksi_wbp SET alasan = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id = ?');
            $stmt->bind_param('sssi', $alasan, $mulai, $selesai, $id);
        } else {
            $petugas = $_SESSION['petugas_nama'] ?? '';
            $stmt = $conn->prepare('INSERT INTO sanksi_wbp (wbp_id, alasan, tanggal_mulai, tanggal_selesai, dicatat_oleh) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('issss', $wbp_id, $alasan, $mulai, $selesai, $petugas);
        }
        $stmt->execute();

        $stmt = $conn->prepare('SELECT kode_booking, tanggal_kunjungan, nama_ketua FROM pendaftaran WHERE wbp_id = ? AND tanggal_kunjungan BETWEEN ? AND ? ORDER BY tanggal_kunjungan');
        $stmt->bind_param('iss', $wbp_id, $mulai, $selesai);
        $stmt->execute();
        $bentrok = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $nama = trim($wbp['nama_wbp'] . ' ' . $wbp['bin_binti']);
        $pesan = 'Sanksi a.n ' . $nama . ' disimpan: tidak dapat dikunjungi ' . tanggal_indo($mulai) . ' s.d. ' . tanggal_indo($selesai) . '.';
        if ($bentrok) {
            $pesan .= "\nPerhatian: sudah ada " . count($bentrok) . " pendaftaran kunjungan ke WBP ini dalam masa sanksi:\n"
                . implode("\n", array_map(fn($b) => '• ' . $b['kode_booking'] . ' — ' . $b['nama_ketua'] . ' (' . tanggal_indo($b['tanggal_kunjungan']) . ')', $bentrok))
                . "\nPendaftaran tersebut tidak dibatalkan otomatis. Hubungi pendaftar melalui WhatsApp dari Dashboard.";
        }
        flash($pesan, $bentrok ? 'gagal' : 'sukses');
        redirect('larangan.php');
    }
}

$hari_ini = date('Y-m-d');
$cari = trim($_GET['q'] ?? '');
$tampil_selesai = isset($_GET['selesai']);
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$sql = 'SELECT s.*, w.nama_wbp, w.bin_binti, w.kategori, w.blok FROM sanksi_wbp s JOIN wbp w ON w.id = s.wbp_id
    WHERE (w.nama_wbp LIKE ? OR w.bin_binti LIKE ? OR s.alasan LIKE ?) AND s.tanggal_selesai ' . ($tampil_selesai ? '<' : '>=') . ' ?
    ORDER BY ' . ($tampil_selesai ? 's.tanggal_selesai DESC LIMIT 100' : 's.tanggal_mulai, w.nama_wbp');
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $pola, $pola, $pola, $hari_ini);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Sanksi WBP';
$menu_aktif = 'larangan';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$pilihan_lama = function () {
    $html = '<option value="">Atur manual</option>';
    foreach (LAMA_SANKSI as $nilai => $label) {
        $html .= '<option value="' . e($nilai) . '">' . e($label) . '</option>';
    }
    return $html;
};
?>
<div class="grid lg:grid-cols-[400px_1fr] gap-4 items-start">
  <form method="post" class="form-sanksi bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="tambah">
    <input type="hidden" name="wbp_id" id="wbp_id">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">gavel</span>Tambah Sanksi WBP</h2>
    <p class="text-body-sm text-on-surface-variant">Selama masa sanksi, WBP ini tidak dapat dikunjungi. Pengunjung yang memilihnya akan melihat pemberitahuan dan tanggal dalam masa sanksi tidak bisa dipilih.</p>
    <div class="relative">
      <label class="block text-label-md" for="cari_wbp">WBP yang melanggar *</label>
      <input id="cari_wbp" autocomplete="off" placeholder="Ketik minimal 3 huruf nama WBP" class="<?= $input ?>">
      <div id="saran-wbp" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white rounded-xl border border-surface-container-high shadow-xl max-h-64 overflow-y-auto"></div>
      <p id="wbp-terpilih" class="hidden mt-2 rounded-lg bg-secondary-fixed/30 px-3 py-2 text-body-sm text-primary font-semibold"></p>
    </div>
    <label class="block text-label-md">Alasan / Jenis Pelanggaran *<input name="alasan" required maxlength="255" placeholder="mis. kedapatan menyimpan HP (register F)" class="<?= $input ?>"></label>
    <div class="grid grid-cols-2 gap-2">
      <label class="block text-label-md">Mulai *<input type="date" name="tanggal_mulai" value="<?= $hari_ini ?>" required class="<?= $input ?>"></label>
      <label class="block text-label-md">Lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
    </div>
    <label class="block text-label-md">Sampai dengan (hari terakhir sanksi) *<input type="date" name="tanggal_selesai" required class="<?= $input ?>"></label>
    <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Simpan Sanksi</button>
  </form>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <form method="get" class="p-4 flex flex-wrap items-center gap-2 border-b border-surface-container">
      <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama WBP / alasan" class="h-10 px-3 rounded-lg border border-outline-variant w-56">
      <?php if ($tampil_selesai): ?><input type="hidden" name="selesai" value="1"><?php endif; ?>
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Cari</button>
      <div class="ml-auto inline-flex p-1 bg-surface-container-low rounded-lg text-label-md">
        <a href="larangan.php" class="px-3 py-1.5 rounded-md <?= !$tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Aktif &amp; mendatang</a>
        <a href="larangan.php?selesai=1" class="px-3 py-1.5 rounded-md <?= $tampil_selesai ? 'bg-primary text-white' : 'text-on-surface-variant' ?>">Sudah berakhir</a>
      </div>
    </form>
    <?php if (!$daftar): ?>
      <p class="p-6 text-center text-on-surface-variant"><?= $tampil_selesai ? 'Belum ada sanksi yang berakhir.' : 'Tidak ada WBP yang sedang menjalani sanksi.' ?></p>
    <?php endif; ?>
    <div class="divide-y divide-surface-container">
      <?php foreach ($daftar as $s):
          $status = $s['tanggal_selesai'] < $hari_ini ? ['Berakhir', 'bg-surface-container-high text-on-surface-variant']
              : ($s['tanggal_mulai'] > $hari_ini ? ['Mendatang', 'bg-[#FFFBEB] text-[#92400E]'] : ['Aktif', 'bg-[#FEF2F2] text-[#991B1B]']);
          $nama = trim($s['nama_wbp'] . ' ' . $s['bin_binti']);
      ?>
        <details class="group">
          <summary class="cursor-pointer list-none px-4 py-3 grid grid-cols-[1fr_auto] md:grid-cols-[1fr_230px_90px_24px] gap-3 items-center hover:bg-surface-bright">
            <span>
              <span class="font-semibold text-primary"><?= e($nama) ?></span>
              <span class="text-body-sm text-on-surface-variant"> • <?= e($s['kategori']) ?> • Blok <?= e($s['blok'] ?: '-') ?></span>
              <span class="block text-body-sm text-on-surface-variant"><?= e($s['alasan']) ?></span>
            </span>
            <span class="hidden md:block text-body-sm"><?= e(tanggal_indo($s['tanggal_mulai'])) ?><br>s.d. <?= e(tanggal_indo($s['tanggal_selesai'])) ?></span>
            <span class="px-2.5 py-1 rounded-full text-label-sm text-center <?= $status[1] ?>"><?= $status[0] ?></span>
            <span class="hidden md:block material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform">expand_more</span>
          </summary>
          <div class="px-4 pb-4 bg-surface-bright">
            <form method="post" class="form-sanksi grid sm:grid-cols-2 lg:grid-cols-4 gap-2 items-end">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="ubah">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <label class="text-label-md sm:col-span-2 lg:col-span-4">Alasan<input name="alasan" value="<?= e($s['alasan']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Mulai<input type="date" name="tanggal_mulai" value="<?= e($s['tanggal_mulai']) ?>" required class="<?= $input ?>"></label>
              <label class="text-label-md">Ubah lama<select class="pilih-lama <?= $input ?>"><?= $pilihan_lama() ?></select></label>
              <label class="text-label-md">Sampai dengan<input type="date" name="tanggal_selesai" value="<?= e($s['tanggal_selesai']) ?>" required class="<?= $input ?>"></label>
              <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Simpan Perubahan</button>
            </form>
            <form method="post" class="mt-2" onsubmit="return confirm('Cabut sanksi WBP ini? WBP akan dapat dikunjungi kembali.')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="h-9 px-3 rounded-lg bg-surface-container-high text-error text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">lock_open</span>Cabut sanksi</button>
            </form>
            <p class="mt-2 text-body-sm text-outline">Dicatat <?= e(date('d/m/Y H:i', strtotime($s['created_at']))) ?><?= $s['dicatat_oleh'] ? ' oleh ' . e($s['dicatat_oleh']) : '' ?></p>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
  // Isi "Sampai dengan" otomatis dari tanggal mulai + lama yang dipilih.
  document.querySelectorAll('.form-sanksi').forEach(function (form) {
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

  // Pencarian WBP untuk formulir tambah sanksi.
  (function () {
    var input = document.getElementById('cari_wbp');
    var saran = document.getElementById('saran-wbp');
    var terpilih = document.getElementById('wbp-terpilih');
    var idWbp = document.getElementById('wbp_id');
    var timer;
    input.addEventListener('input', function () {
      idWbp.value = '';
      terpilih.classList.add('hidden');
      clearTimeout(timer);
      timer = setTimeout(async function () {
        if (input.value.trim().length < 3) { saran.classList.add('hidden'); return; }
        var res = await (await fetch('../api/search-wbp.php?q=' + encodeURIComponent(input.value.trim()))).json();
        saran.replaceChildren();
        (res.data || []).forEach(function (w) {
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'w-full text-left px-3 py-2 border-b border-surface-container last:border-0 hover:bg-surface-container-low';
          b.textContent = w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '') + ' — ' + w.kategori + ', Blok ' + (w.blok || '-');
          b.addEventListener('click', function () {
            idWbp.value = w.id;
            input.value = w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '');
            terpilih.textContent = 'Dipilih: ' + b.textContent;
            terpilih.classList.remove('hidden');
            saran.classList.add('hidden');
          });
          saran.appendChild(b);
        });
        if (!res.data || !res.data.length) {
          var p = document.createElement('p');
          p.className = 'px-3 py-2 text-body-sm text-on-surface-variant';
          p.textContent = res.message;
          saran.appendChild(p);
        }
        saran.classList.remove('hidden');
      }, 300);
    });
    document.querySelector('.form-sanksi').addEventListener('submit', function (ev) {
      if (!idWbp.value) { ev.preventDefault(); alert('Pilih WBP dari daftar hasil pencarian.'); input.focus(); }
    });
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
