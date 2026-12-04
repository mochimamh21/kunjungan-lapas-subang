<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('pindah_blok');
pastikan_tabel_riwayat_blok($conn);
pastikan_tabel_sanksi($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $blok_baru = trim($_POST['blok_baru'] ?? '');
    $blok_asal = trim($_POST['blok_asal'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $catatan = mb_substr(trim($_POST['catatan'] ?? ''), 0, 255);
    $ids = array_map('intval', (array)($_POST['wbp_id'] ?? []));

    if ($blok_asal !== '') {
        $stmt = $conn->prepare('SELECT id FROM wbp WHERE blok = ?');
        $stmt->bind_param('s', $blok_asal);
        $stmt->execute();
        $ids = array_merge($ids, array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id')));
    }
    $ids = array_values(array_unique(array_filter($ids)));

    if ($blok_baru === '' || mb_strlen($blok_baru) > 50) {
        flash('Isi blok / kamar tujuan (maksimal 50 karakter).', 'gagal');
    } elseif (!DateTime::createFromFormat('Y-m-d', $tanggal)) {
        flash('Isi tanggal pindah.', 'gagal');
    } elseif (!$ids) {
        flash('Pilih WBP yang dipindahkan, atau isi blok asal untuk memindahkan seluruh penghuninya.', 'gagal');
    } else {
        $hasil = pindah_blok($conn, $ids, $blok_baru, $tanggal, $_SESSION['petugas_nama'] ?? '', $catatan, !empty($_POST['adaptasi']));
        catat_aksi($conn, 'blok_pindah', $hasil['dipindah'] . " WBP ke blok $blok_baru (" . $tanggal . ')');
        $pesan = $hasil['dipindah'] . " WBP dipindahkan ke blok $blok_baru.";
        if ($hasil['sama']) $pesan .= ' ' . $hasil['sama'] . ' WBP sudah berada di blok tersebut (dilewati).';
        if ($hasil['adaptasi']) {
            $pesan .= "\n" . $hasil['adaptasi'] . ' WBP otomatis tidak dapat dikunjungi ' . MASA_ADAPTASI_HARI . ' hari sejak ' . tanggal_indo($tanggal) . ' (masa penyesuaian ' . BLOK_ADAPTASI . '). Bisa dicabut di menu Sanksi WBP.';
        }
        flash($pesan);
    }
    redirect('pindah-blok.php');
}

$cari = trim($_GET['q'] ?? '');
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$stmt = $conn->prepare('SELECT r.*, w.nama_wbp, w.bin_binti FROM riwayat_blok r JOIN wbp w ON w.id = r.wbp_id
    WHERE w.nama_wbp LIKE ? OR w.bin_binti LIKE ? OR r.blok_lama LIKE ? OR r.blok_baru LIKE ?
    ORDER BY r.tanggal DESC, r.id DESC LIMIT 100');
$stmt->bind_param('ssss', $pola, $pola, $pola, $pola);
$stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$daftar_blok = array_column($conn->query("SELECT DISTINCT blok FROM wbp WHERE blok <> '' ORDER BY blok LIMIT 1000")->fetch_all(MYSQLI_ASSOC), 'blok');

$judul_halaman = 'Pindah Blok';
$menu_aktif = 'pindah_blok';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
?>
<datalist id="daftar-blok"><?php foreach ($daftar_blok as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?></datalist>
<div class="grid grid-cols-1 lg:grid-cols-[420px_minmax(0,1fr)] gap-4 items-start">
  <form method="post" id="form-pindah" class="bg-white rounded-2xl border border-surface-container-high p-5 space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">swap_horiz</span>Pindahkan WBP</h2>

    <div class="relative">
      <label class="block text-label-md" for="cari_wbp">Cari WBP yang dipindahkan</label>
      <input id="cari_wbp" autocomplete="off" placeholder="Ketik minimal 3 huruf nama WBP" class="<?= $input ?>">
      <div id="saran-wbp" class="hidden absolute z-20 left-0 right-0 mt-1 bg-white rounded-xl border border-surface-container-high shadow-xl max-h-64 overflow-y-auto"></div>
      <ul id="terpilih" class="mt-2 flex flex-wrap gap-2"></ul>
    </div>

    <label class="block text-label-md">Atau pindahkan seluruh penghuni blok / kamar
      <input name="blok_asal" list="daftar-blok" maxlength="50" placeholder="mis. F.2.4 (kosongkan jika memilih per orang)" class="<?= $input ?>">
    </label>

    <div class="grid grid-cols-2 gap-2">
      <label class="block text-label-md">Blok / kamar tujuan *<input name="blok_baru" id="blok_baru" list="daftar-blok" required maxlength="50" placeholder="mis. Mapenaling" class="<?= $input ?>"></label>
      <label class="block text-label-md">Tanggal pindah *<input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="<?= $input ?>"></label>
    </div>
    <label class="block text-label-md">Catatan<input name="catatan" maxlength="255" placeholder="mis. pindahan dari Lapas Kelas I Cirebon" class="<?= $input ?>"></label>

    <label id="kotak-adaptasi" class="hidden items-start gap-2 rounded-xl bg-[#FFFBEB] border border-[#F59E0B]/40 p-3 text-body-sm text-[#92400E]">
      <input type="checkbox" name="adaptasi" value="1" checked class="mt-0.5 w-4 h-4 accent-[#00102d]">
      <span><strong>Masa penyesuaian <?= e(BLOK_ADAPTASI) ?>:</strong> WBP baru pindahan tidak dapat dikunjungi selama <?= MASA_ADAPTASI_HARI ?> hari sejak tanggal pindah. Hilangkan centang jika WBP ini bukan pindahan baru.</span>
    </label>
    <button class="w-full h-11 rounded-lg bg-primary text-white font-bold">Pindahkan</button>
  </form>

  <div class="bg-white rounded-2xl border border-surface-container-high">
    <form method="get" class="p-4 flex flex-wrap items-center gap-2 border-b border-surface-container">
      <h2 class="text-title-lg font-bold text-primary mr-auto">Riwayat Pindah Blok</h2>
      <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Nama WBP / blok" class="h-10 px-3 rounded-lg border border-outline-variant w-52">
      <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Cari</button>
    </form>
    <?php if (!$riwayat): ?><p class="p-6 text-center text-on-surface-variant">Belum ada riwayat pindah blok.</p><?php endif; ?>
    <div class="divide-y divide-surface-container">
      <?php foreach ($riwayat as $r): ?>
        <div class="px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] gap-3">
          <span class="min-w-0 break-words">
            <span class="font-semibold text-primary"><?= e(trim($r['nama_wbp'] . ' ' . $r['bin_binti'])) ?></span>
            <span class="block text-body-sm"><?= $r['blok_lama'] === '' ? '<span class="text-on-surface-variant">WBP baru</span>' : e($r['blok_lama']) ?> <span class="material-symbols-outlined text-[14px] align-middle">arrow_forward</span> <strong><?= e($r['blok_baru'] ?: '-') ?></strong>
              <?php if (blok_adaptasi($r['blok_baru'])): ?><span class="ml-1 px-2 py-0.5 rounded-md bg-[#FFFBEB] text-[#92400E] text-label-sm">Masa penyesuaian</span><?php endif; ?></span>
            <?php if ($r['catatan']): ?><span class="block text-body-sm text-on-surface-variant break-words"><?= e($r['catatan']) ?></span><?php endif; ?>
          </span>
          <span class="max-w-[9rem] break-words text-right text-body-sm text-on-surface-variant"><?= e(tanggal_indo($r['tanggal'])) ?><br><span class="text-label-sm"><?= e($r['dicatat_oleh']) ?></span></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
  (function () {
    var input = document.getElementById('cari_wbp');
    var saran = document.getElementById('saran-wbp');
    var daftar = document.getElementById('terpilih');
    var form = document.getElementById('form-pindah');
    var blokBaru = document.getElementById('blok_baru');
    var kotakAdaptasi = document.getElementById('kotak-adaptasi');
    var timer;

    function tambah(w) {
      if (form.querySelector('input[name="wbp_id[]"][value="' + w.id + '"]')) return;
      var li = document.createElement('li');
      li.className = 'inline-flex items-center gap-1 pl-3 pr-1 py-1 rounded-full bg-secondary-fixed/40 text-primary text-label-md';
      li.appendChild(document.createTextNode(w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '') + ' (' + (w.blok || '-') + ')'));
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = 'wbp_id[]'; h.value = w.id;
      var x = document.createElement('button');
      x.type = 'button'; x.setAttribute('aria-label', 'Hapus'); x.className = 'w-6 h-6 rounded-full hover:bg-white/60 leading-none';
      x.textContent = '×';
      x.addEventListener('click', function () { li.remove(); });
      li.append(h, x);
      daftar.appendChild(li);
    }

    input.addEventListener('input', function () {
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
          b.addEventListener('click', function () { tambah(w); input.value = ''; saran.classList.add('hidden'); input.focus(); });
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

    blokBaru.addEventListener('input', function () {
      var adaptasi = blokBaru.value.trim().toLowerCase().indexOf('<?= strtolower(BLOK_ADAPTASI) ?>') === 0;
      kotakAdaptasi.classList.toggle('hidden', !adaptasi);
      kotakAdaptasi.classList.toggle('flex', adaptasi);
    });

    form.addEventListener('submit', function (ev) {
      var n = daftar.children.length;
      var asal = form.elements.blok_asal.value.trim();
      if (!n && !asal) { ev.preventDefault(); alert('Pilih WBP dari hasil pencarian, atau isi blok asal.'); return; }
      var rincian = (n ? n + ' WBP terpilih' : '') + (n && asal ? ' + ' : '') + (asal ? 'seluruh penghuni blok ' + asal : '');
      if (!confirm('Pindahkan ' + rincian + ' ke blok ' + blokBaru.value.trim() + '?')) ev.preventDefault();
    });
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
