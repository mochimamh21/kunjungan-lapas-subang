<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('fonnte');
pastikan_tabel_pengaturan($conn);

const MAKS_PESAN_WA = 1000;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'toggle') {
        $kunci = $_POST['kunci'] ?? '';
        if (!isset(PESAN_WA[$kunci])) {
            json_response(false, 'Jenis pesan tidak dikenal.');
        }
        $aktif = ($_POST['aktif'] ?? '') === '1';
        simpan_wa_aktif($conn, $kunci, $aktif);
        [$siap, $ket] = status_kirim_wa($conn, $kunci);
        json_response(true, 'OK', ['aktif' => $aktif, 'siap' => $siap, 'status' => $ket, 'total' => jumlah_wa_aktif($conn)]);
    }

    if ($aksi === 'kuota') {
        $jumlah = (string)($_POST['jumlah'] ?? '');
        $arah = $_POST['arah'] ?? '';
        $catatan = mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 150);
        if (!ctype_digit($jumlah) || (int)$jumlah < 1 || (int)$jumlah > 1000000) {
            flash('Jumlah harus angka bulat 1 sampai 1.000.000.', 'gagal');
        } elseif (!in_array($arah, ['tambah', 'kurang'], true)) {
            flash('Pilih Tambah atau Kurangi.', 'gagal');
        } else {
            $selisih = $arah === 'tambah' ? (int)$jumlah : -(int)$jumlah;
            [$ok, $pesan, $saldo] = ubah_kuota_wa($conn, $selisih, $catatan !== '' ? $catatan : ($arah === 'tambah' ? 'Penambahan manual' : 'Pengurangan manual'), $_SESSION['petugas_nama'] ?? '');
            flash($ok ? 'Kuota ' . ($arah === 'tambah' ? 'ditambah' : 'dikurangi') . " $jumlah. Sisa sekarang: " . number_format($saldo, 0, ',', '.') . '.' : $pesan, $ok ? 'sukses' : 'gagal');
        }
        redirect('fonnte.php#kuota');
    }

    if ($aksi === 'token') {
        $token = trim($_POST['token'] ?? '');
        if (!preg_match('/^[\x21-\x7E]{8,255}$/', $token)) {
            flash('API key tidak valid: 8-255 karakter tanpa spasi. Salin utuh dari halaman Fonnte.', 'gagal');
        } else {
            simpan_fonnte_token($conn, $token);
            // Hanya dicatat bahwa key diganti - nilainya sendiri tidak pernah masuk jejak audit.
            catat_aksi($conn, 'fonnte_ubah', 'API key Fonnte diganti');
            flash('API key Fonnte tersimpan. Gunakan "Kirim Pesan Uji" di bawah untuk memastikan key dan nomor perangkatnya berfungsi.');
        }
        redirect('fonnte.php#kunci');
    }

    if ($aksi === 'hapus_token') {
        hapus_fonnte_token($conn);
        catat_aksi($conn, 'fonnte_ubah', 'API key Fonnte dihapus');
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
        } elseif (($sisa = kuota_wa($conn)) !== null && $sisa <= 0) {
            flash('Sisa kuota pada hitungan Anda sudah 0, jadi pengiriman uji ditahan agar tidak boros. Tambah kuota dulu di bagian Kuota Pesan.', 'gagal');
        } else {
            $hasil = fonnte_kirim($token, $nomor, '[PESAN UJI] ' . isi_pesan_wa(pesan_wa($kunci), contoh_data_wa()));
            if ($hasil['ok'] && kuota_wa($conn) !== null) {
                ubah_kuota_wa($conn, -1, 'Pesan uji: ' . PESAN_WA[$kunci][0], $_SESSION['petugas_nama'] ?? '');
            }
            flash($hasil['ok'] ? "Pesan uji dikirim ke $nomor. " . $hasil['keterangan'] . ' Periksa WhatsApp di nomor tersebut.' : 'Pesan uji gagal. ' . $hasil['keterangan'], $hasil['ok'] ? 'sukses' : 'gagal');
        }
        redirect('fonnte.php#uji');
    }
}

$token = fonnte_token($conn);
$contoh = contoh_data_wa();
$kuota = kuota_wa($conn);
$jumlah_aktif = jumlah_wa_aktif($conn);
$riwayat_kuota = $conn->query('SELECT * FROM wa_kuota_log ORDER BY id DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);
$judul_halaman = 'WhatsApp (Fonnte)';
$menu_aktif = 'fonnte';
require __DIR__ . '/../includes/admin-header.php';
$input = 'h-10 px-3 rounded-lg border border-outline-variant bg-white w-full mt-1';
$kartu = 'bg-white rounded-2xl border border-surface-container-high p-5 scroll-mt-6';
?>
<div class="max-w-4xl space-y-4">
  <div class="rounded-xl bg-[#FFFBEB] border border-[#F59E0B]/40 p-4 text-body-sm text-[#92400E]">
    <strong>Persiapan:</strong> halaman ini menyimpan API key, isi pesan, saklar, dan hitungan kuota. Pengiriman otomatis (bukti pendaftaran, pengingat, dan seterusnya) <strong>belum disambungkan</strong> ke alur pendaftaran, jadi saklar dan kuota di bawah baru berlaku setelah penyambungan. Saat ini tidak ada pesan terkirim kecuali lewat tombol "Kirim Pesan Uji".
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div class="rounded-2xl bg-white border border-surface-container-high p-4">
      <span class="block text-label-sm text-on-surface-variant uppercase">Pesan otomatis aktif</span>
      <span class="text-headline-sm font-extrabold text-primary tabular"><span id="ringkas-aktif"><?= $jumlah_aktif ?></span> dari <?= count(PESAN_WA) ?></span>
    </div>
    <a href="#kuota" class="rounded-2xl bg-white border border-surface-container-high p-4 block hover:border-secondary-fixed-dim">
      <span class="block text-label-sm text-on-surface-variant uppercase">Sisa kuota pesan (hitungan manual)</span>
      <span class="text-headline-sm font-extrabold tabular <?= $kuota !== null && $kuota <= 20 ? 'text-error' : 'text-primary' ?>"><?= $kuota === null ? 'belum dilacak' : number_format($kuota, 0, ',', '.') ?></span>
    </a>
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

  <section id="kuota" class="<?= $kartu ?> space-y-3">
    <h2 class="text-title-lg font-bold text-primary flex items-center gap-2"><span class="material-symbols-outlined">toll</span>Kuota Pesan</h2>
    <p class="text-body-sm text-on-surface-variant">Fonnte memotong kuota dari akun Anda sendiri. Angka di sini adalah <strong>hitungan manual</strong> supaya pemakaian terpantau dan tidak boros: tambah saat isi ulang paket, kurangi untuk koreksi. Pesan uji yang berhasil otomatis mengurangi 1. Jika sisa 0, pengiriman uji ditahan.</p>
    <p class="text-body-sm">
      <?php if ($kuota === null): ?>
        <strong class="text-on-surface-variant">Belum dilacak.</strong> Pelacakan dimulai saat Anda menambah kuota pertama kali.
      <?php else: ?>
        <strong class="<?= $kuota <= 20 ? 'text-error' : 'text-[#065F46]' ?>">Sisa kuota: <?= number_format($kuota, 0, ',', '.') ?></strong><?= $kuota <= 20 ? ' (hampir habis)' : '' ?>
      <?php endif; ?>
    </p>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-[140px_minmax(0,1fr)] gap-3 items-end">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="kuota">
      <label class="block text-label-md">Jumlah pesan<input name="jumlah" type="number" min="1" max="1000000" step="1" required inputmode="numeric" class="<?= $input ?> tabular"></label>
      <label class="block text-label-md">Catatan (opsional)<input name="catatan" maxlength="150" placeholder="mis. isi ulang paket 1000 pesan" class="<?= $input ?>"></label>
      <div class="sm:col-span-2 flex flex-wrap gap-2">
        <button name="arah" value="tambah" class="h-11 px-5 rounded-lg bg-[#059669] text-white font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[20px]">add</span>Tambah</button>
        <button name="arah" value="kurang" class="h-11 px-5 rounded-lg bg-error text-white font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[20px]">remove</span>Kurangi</button>
      </div>
    </form>
    <?php if ($riwayat_kuota): ?>
      <div>
        <span class="block text-label-md text-primary font-semibold mb-1">Riwayat terakhir</span>
        <ul class="divide-y divide-surface-container text-body-sm">
          <?php foreach ($riwayat_kuota as $r): ?>
            <li class="py-1.5 flex flex-wrap items-baseline gap-x-3">
              <span class="tabular font-bold min-w-[3.5rem] <?= $r['perubahan'] > 0 ? 'text-[#065F46]' : 'text-error' ?>"><?= $r['perubahan'] > 0 ? '+' : '' ?><?= (int)$r['perubahan'] ?></span>
              <span class="min-w-0 break-words flex-1"><?= e($r['catatan']) ?></span>
              <span class="text-on-surface-variant tabular">sisa <?= (int)$r['saldo_akhir'] ?></span>
              <span class="text-label-sm text-outline"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?><?= $r['oleh'] !== '' ? ' • ' . e($r['oleh']) : '' ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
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

    <?php foreach (PESAN_WA as $kunci => [$label, $bawaan]): $isi = pesan_wa($kunci); $pesan_aktif = wa_aktif($kunci); [$siap, $ket_siap] = status_kirim_wa($conn, $kunci); ?>
      <div class="rounded-xl border border-surface-container-high p-4 space-y-2 blok-pesan">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
          <div class="min-w-0">
            <h3 class="text-title-md font-bold text-primary"><?= e($label) ?></h3>
            <span class="text-label-sm <?= $isi === $bawaan ? 'text-on-surface-variant' : 'text-[#92400E]' ?>"><?= $isi === $bawaan ? 'teks bawaan' : 'sudah diubah' ?></span>
          </div>
          <label class="inline-flex items-center gap-3 cursor-pointer select-none">
            <span class="text-right leading-tight">
              <span class="block text-label-md font-semibold <?= $pesan_aktif ? 'text-[#065F46]' : 'text-on-surface-variant' ?> teks-saklar"><?= $pesan_aktif ? 'Kirim otomatis: AKTIF' : 'Kirim otomatis: mati' ?></span>
              <span class="block text-label-sm <?= $siap ? 'text-[#065F46]' : ($pesan_aktif ? 'text-error' : 'text-outline') ?> status-saklar"><?= e($ket_siap) ?></span>
            </span>
            <input type="checkbox" role="switch" class="saklar-wa sr-only peer" data-kunci="<?= e($kunci) ?>" aria-label="Kirim otomatis: <?= e($label) ?>" <?= $pesan_aktif ? 'checked' : '' ?>>
            <span class="relative shrink-0 w-12 h-7 rounded-full bg-outline-variant peer-checked:bg-[#059669] transition-colors peer-focus-visible:ring-4 peer-focus-visible:ring-primary/30 after:content-[''] after:absolute after:top-1 after:left-1 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5"></span>
          </label>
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
    var csrf = document.querySelector('#kunci input[name="csrf"]').value;
    document.querySelectorAll('.saklar-wa').forEach(function (saklar) {
      saklar.addEventListener('change', async function () {
        var blok = saklar.closest('.blok-pesan');
        var data = new FormData();
        data.append('csrf', csrf);
        data.append('aksi', 'toggle');
        data.append('kunci', saklar.dataset.kunci);
        data.append('aktif', saklar.checked ? '1' : '0');
        saklar.disabled = true;
        try {
          var res = await (await fetch(location.pathname, { method: 'POST', body: data })).json();
          if (!res.success) throw new Error(res.message);
          var teks = blok.querySelector('.teks-saklar');
          var status = blok.querySelector('.status-saklar');
          teks.textContent = res.data.aktif ? 'Kirim otomatis: AKTIF' : 'Kirim otomatis: mati';
          teks.className = 'block text-label-md font-semibold teks-saklar ' + (res.data.aktif ? 'text-[#065F46]' : 'text-on-surface-variant');
          status.textContent = res.data.status;
          status.className = 'block text-label-sm status-saklar ' + (res.data.siap ? 'text-[#065F46]' : (res.data.aktif ? 'text-error' : 'text-outline'));
          document.getElementById('ringkas-aktif').textContent = res.data.total;
        } catch (e) {
          saklar.checked = !saklar.checked;
          alert('Saklar gagal disimpan. Muat ulang halaman lalu coba lagi.');
        }
        saklar.disabled = false;
      });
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
