<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('fonnte');
pastikan_tabel_pengaturan($conn);

const MAKS_PESAN_WA = 1000;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'token') {
        $token = trim($_POST['token'] ?? '');
        if (!preg_match('/^[\x21-\x7E]{8,255}$/', $token)) {
            flash('API key tidak valid: 8-255 karakter tanpa spasi. Salin utuh dari halaman Fonnte.', 'gagal');
        } else {
            simpan_fonnte_token($conn, $token);
            flash('API key Fonnte tersimpan. Gunakan "Kirim Pesan Uji" di bawah untuk memastikan key dan nomor perangkatnya berfungsi.');
        }
        redirect('fonnte.php#kunci');
    }

    if ($aksi === 'hapus_token') {
        hapus_fonnte_token($conn);
        flash('API key Fonnte dihapus.');
        redirect('fonnte.php#kunci');
    }

    if ($aksi === 'pesan') {
        $galat = null;
        $baru = [];
        foreach (array_keys(PESAN_WA) as $kunci) {
            $teks = str_replace("\r\n", "\n", trim((string)($_POST['pesan'][$kunci] ?? '')));
            if (mb_strlen($teks) > MAKS_PESAN_WA) {
                $galat = 'Pesan "' . PESAN_WA[$kunci][0] . '" maksimal ' . MAKS_PESAN_WA . ' karakter.';
                break;
            }
            $baru[$kunci] = $teks;
        }
        if ($galat) {
            flash($galat, 'gagal');
        } else {
            foreach ($baru as $kunci => $teks) {
                // Dikosongkan atau sama dengan bawaan = kembali memakai bawaan.
                $teks === '' || $teks === PESAN_WA[$kunci][1] ? reset_pesan_wa($conn, $kunci) : simpan_pesan_wa($conn, $kunci, $teks);
            }
            flash('Isi pesan tersimpan.');
        }
        redirect('fonnte.php#pesan');
    }

    if ($aksi === 'reset_pesan') {
        $kunci = $_POST['kunci'] ?? '';
        if (isset(PESAN_WA[$kunci])) {
            reset_pesan_wa($conn, $kunci);
            flash('Pesan "' . PESAN_WA[$kunci][0] . '" dikembalikan ke teks bawaan.');
        }
        redirect('fonnte.php#pesan');
    }

    if ($aksi === 'uji') {
        $nomor = normalisasi_whatsapp((string)($_POST['nomor'] ?? ''));
        $kunci = $_POST['kunci'] ?? '';
        $token = fonnte_token($conn);
        if ($token === '') {
            flash('API key belum diatur.', 'gagal');
        } elseif ($nomor === null) {
            flash('Nomor WhatsApp tujuan tidak valid (contoh: 081234567890).', 'gagal');
        } elseif (!isset(PESAN_WA[$kunci])) {
            flash('Pilih jenis pesan.', 'gagal');
        } else {
            $hasil = fonnte_kirim($token, $nomor, '[PESAN UJI] ' . isi_pesan_wa(pesan_wa($kunci), contoh_data_wa()));
            flash($hasil['ok'] ? "Pesan uji dikirim ke $nomor. " . $hasil['keterangan'] . ' Periksa WhatsApp di nomor tersebut.' : 'Pesan uji gagal. ' . $hasil['keterangan'], $hasil['ok'] ? 'sukses' : 'gagal');
        }
        redirect('fonnte.php#uji');
    }
}

$token = fonnte_token($conn);
$contoh = contoh_data_wa();
$judul_halaman = 'WhatsApp (Fonnte)';
$menu_aktif = 'fonnte';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$kartu = 'bg-white rounded-2xl border border-surface-container-high p-5 scroll-mt-6';
?>
<div class="max-w-4xl space-y-4">
  <div class="rounded-xl bg-[#FFFBEB] border border-[#F59E0B]/40 p-4 text-body-sm text-[#92400E]">
    <strong>Persiapan:</strong> halaman ini menyimpan API key dan isi pesan. Pengiriman otomatis (bukti pendaftaran, pengingat, dan seterusnya) <strong>belum disambungkan</strong> ke alur pendaftaran, jadi mengisi halaman ini belum mengirim pesan apa pun kecuali lewat tombol "Kirim Pesan Uji".
  </div>

  <section id="kunci" class="<?= $kartu ?> space-y-3">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">key</span>API Key Fonnte</h2>
    <p class="text-body-sm text-on-surface-variant">Ambil token perangkat di akun Fonnte (menu Device). Disarankan memakai nomor WhatsApp khusus Lapas, bukan nomor pribadi petugas. API key bersifat rahasia dan hanya bisa dilihat 4 karakter terakhirnya di sini.</p>
    <p class="text-body-sm">
      <?php if ($token !== ''): ?>
        <strong class="text-[#065F46]">API key tersimpan:</strong> <span class="tabular font-mono"><?= e(samarkan_token($token)) ?></span>
      <?php else: ?>
        <strong class="text-error">API key belum diatur.</strong>
      <?php endif; ?>
    </p>
    <form method="post" class="flex flex-col sm:flex-row gap-2" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="token">
      <input name="token" type="password" required minlength="8" maxlength="255" autocomplete="new-password" placeholder="<?= $token !== '' ? 'Tempel API key baru untuk mengganti' : 'Tempel API key Fonnte' ?>" class="flex-1 min-w-0 <?= $input ?> mt-0">
      <button class="h-10 px-5 rounded-lg bg-primary text-white font-bold shrink-0"><?= $token !== '' ? 'Ganti API Key' : 'Simpan API Key' ?></button>
    </form>
    <?php if ($token !== ''): ?>
      <form method="post" onsubmit="return confirm('Hapus API key Fonnte?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="hapus_token">
        <button class="text-label-md text-on-surface-variant underline">Hapus API key</button>
      </form>
    <?php endif; ?>
  </section>

  <form id="pesan" method="post" class="<?= $kartu ?> space-y-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="pesan">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">chat</span>Isi Pesan</h2>
    <div>
      <p class="text-body-sm text-on-surface-variant mb-2">Ketuk kode di bawah untuk menyisipkannya ke pesan yang sedang diedit. Kode diganti otomatis dengan data pengunjung saat pesan dikirim.</p>
      <div class="flex flex-wrap gap-1.5" id="daftar-kode">
        <?php foreach (PLACEHOLDER_WA as $kode => $arti): ?>
          <button type="button" data-kode="<?= e($kode) ?>" title="<?= e($arti) ?>" class="px-2.5 py-1 rounded-lg bg-surface-container-high text-primary text-label-md font-mono hover:bg-secondary-fixed/50"><?= e($kode) ?></button>
        <?php endforeach; ?>
      </div>
      <p class="text-label-sm text-on-surface-variant mt-2"><?= implode(' • ', array_map(fn($k, $a) => e($k) . ' = ' . e($a), array_keys(PLACEHOLDER_WA), PLACEHOLDER_WA)) ?></p>
    </div>

    <?php foreach (PESAN_WA as $kunci => [$label, $bawaan]): $isi = pesan_wa($kunci); ?>
      <div class="rounded-xl border border-surface-container-high p-4 space-y-2 blok-pesan">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-title-md font-bold text-primary"><?= e($label) ?></h3>
          <span class="text-label-sm <?= $isi === $bawaan ? 'text-on-surface-variant' : 'text-[#92400E]' ?>"><?= $isi === $bawaan ? 'teks bawaan' : 'sudah diubah' ?></span>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
          <div>
            <textarea name="pesan[<?= e($kunci) ?>]" rows="8" maxlength="<?= MAKS_PESAN_WA ?>" class="isi-pesan w-full px-3 py-2 rounded-lg border border-outline-variant bg-white text-body-sm"><?= e($isi) ?></textarea>
            <div class="flex items-center justify-between mt-1 text-label-sm text-on-surface-variant">
              <span><span class="jumlah-huruf tabular">0</span>/<?= MAKS_PESAN_WA ?> karakter</span>
              <button type="submit" form="reset-<?= e($kunci) ?>" class="underline">Kembalikan bawaan</button>
            </div>
          </div>
          <div>
            <span class="block text-label-sm text-on-surface-variant mb-1">Pratinjau (data contoh)</span>
            <div class="pratinjau rounded-xl rounded-tl-sm bg-[#DCF8C6] text-[#111B21] p-3 text-body-sm whitespace-pre-wrap break-words min-h-[8rem]"></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold">Simpan Semua Pesan</button>
  </form>
  <?php foreach (array_keys(PESAN_WA) as $kunci): ?>
    <form id="reset-<?= e($kunci) ?>" method="post" class="hidden" onsubmit="return confirm('Kembalikan pesan ini ke teks bawaan? Perubahan Anda pada pesan ini akan hilang.')">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="reset_pesan">
      <input type="hidden" name="kunci" value="<?= e($kunci) ?>">
    </form>
  <?php endforeach; ?>

  <form id="uji" method="post" class="<?= $kartu ?> space-y-3">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aksi" value="uji">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">send</span>Kirim Pesan Uji</h2>
    <p class="text-body-sm text-on-surface-variant">Mengirim satu pesan contoh (berawalan [PESAN UJI]) memakai isi pesan yang <strong>tersimpan</strong>. Simpan dulu jika baru mengedit. Pesan dikirim lewat kuota Fonnte Anda.</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <label class="block text-label-md">Jenis pesan
        <select name="kunci" class="<?= $input ?>"><?php foreach (PESAN_WA as $kunci => [$label]): ?><option value="<?= e($kunci) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
      </label>
      <label class="block text-label-md">Nomor WhatsApp tujuan<input name="nomor" inputmode="tel" maxlength="16" required placeholder="081234567890" class="<?= $input ?> tabular"></label>
    </div>
    <button class="h-11 px-5 rounded-lg bg-primary text-white font-bold disabled:bg-surface-container-high disabled:text-outline" <?= $token === '' ? 'disabled' : '' ?>>Kirim Pesan Uji</button>
    <?php if ($token === ''): ?><p class="text-body-sm text-error">Atur API key dulu.</p><?php endif; ?>
  </form>
</div>
<script>
  (function () {
    var CONTOH = <?= json_encode($contoh, JSON_UNESCAPED_UNICODE) ?>;
    var aktif = null;
    function isi(teks) {
      return teks.replace(/\{[a-z_]+\}/g, function (k) { return Object.prototype.hasOwnProperty.call(CONTOH, k) ? CONTOH[k] : k; });
    }
    document.querySelectorAll('.blok-pesan').forEach(function (blok) {
      var area = blok.querySelector('.isi-pesan');
      var tampil = blok.querySelector('.pratinjau');
      var hitung = blok.querySelector('.jumlah-huruf');
      function segarkan() {
        tampil.textContent = isi(area.value);
        hitung.textContent = area.value.length;
      }
      area.addEventListener('input', segarkan);
      area.addEventListener('focus', function () { aktif = area; });
      segarkan();
    });
    document.getElementById('daftar-kode').addEventListener('click', function (ev) {
      var tombol = ev.target.closest('[data-kode]');
      if (!tombol) return;
      var area = aktif || document.querySelector('.isi-pesan');
      var awal = area.selectionStart, akhir = area.selectionEnd;
      area.setRangeText(tombol.dataset.kode, awal, akhir, 'end');
      area.focus();
      area.dispatchEvent(new Event('input'));
    });
  })();
</script>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
