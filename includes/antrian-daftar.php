<?php
// Dipakai admin/antrian.php. Variabel: $menunggu, $disetujui, $ditolak, $tanggal, $dapat_putuskan
if (!isset($menunggu, $disetujui, $ditolak, $tanggal, $ringkas)) exit;
$dok = fn($f) => 'dokumen.php?f=' . urlencode($f);
$alasan_baku = ['Dokumen identitas tidak sesuai / tidak asli', 'Foto tidak sesuai dengan orangnya', 'Kartu identitas tidak dibawa', 'WBP tidak dapat dikunjungi', 'Barang bawaan tidak sesuai ketentuan'];
?>
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
  <?php foreach ($ringkas as [$label, $nilai]): ?>
    <div class="rounded-2xl bg-white border border-surface-container-high p-3"><span class="block text-label-sm text-on-surface-variant uppercase"><?= e($label) ?></span><span class="text-title-md font-bold text-primary"><?= e($nilai) ?></span></div>
  <?php endforeach; ?>
</div>
<section class="mb-6">
  <h2 class="text-title-lg font-bold text-primary flex items-center gap-2 mb-3"><span class="material-symbols-outlined">hourglass_top</span>Menunggu Persetujuan <span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md tabular"><?= count($menunggu) ?></span></h2>
  <?php if (!$menunggu): ?>
    <p class="rounded-2xl border border-dashed border-outline-variant bg-white p-6 text-center text-on-surface-variant">Belum ada pengunjung yang menunggu. Halaman ini diperbarui otomatis.</p>
  <?php endif; ?>
  <div class="space-y-3">
    <?php foreach ($menunggu as $m): ?>
      <article class="rounded-2xl border-2 border-secondary-fixed-dim bg-white p-4 grid grid-cols-1 md:grid-cols-[96px_minmax(0,1fr)_260px] gap-4">
        <div>
          <?php $berkas_foto = $m['foto_file'] !== '' ? $m['foto_file'] : $m['dokumen_file']; ?>
          <?php if (preg_match('/\.(jpg|png)$/', $berkas_foto)): ?>
            <a href="<?= e($dok($berkas_foto)) ?>" target="_blank"><img src="<?= e($dok($berkas_foto)) ?>" alt="Foto <?= e($m['nama_ketua']) ?>" class="w-24 h-32 object-cover object-top rounded-lg border border-surface-container-high"></a>
          <?php elseif ($berkas_foto !== ''): ?>
            <a href="<?= e($dok($berkas_foto)) ?>" target="_blank" class="w-24 h-32 rounded-lg bg-surface-container flex items-center justify-center text-label-sm text-primary underline text-center">Buka berkas PDF</a>
          <?php else: ?>
            <div class="w-24 h-32 rounded-lg bg-surface-container flex items-center justify-center text-label-sm text-on-surface-variant text-center px-1">Berkas sudah dihapus</div>
          <?php endif; ?>
          <?php if ($m['foto_file'] !== '' && $m['dokumen_file'] !== ''): ?>
            <a href="<?= e($dok($m['dokumen_file'])) ?>" target="_blank" class="mt-1 block text-center text-label-sm text-primary underline">Lihat KTP</a>
          <?php endif; ?>
        </div>
        <div class="min-w-0 text-body-sm space-y-0.5">
          <p class="text-title-md font-bold text-primary"><?= e($m['nama_ketua']) ?> <span class="text-body-sm font-normal text-on-surface-variant">• <?= e($m['hubungan']) ?> • <?= (int)$m['jumlah_pengunjung'] ?> orang</span></p>
          <p><span class="text-on-surface-variant"><?= e($m['jenis_identitas']) ?>:</span> <span class="tabular font-semibold"><?= e($m['nomor_identitas']) ?></span></p>
          <p><span class="text-on-surface-variant">Alamat:</span> <?= e($m['alamat']) ?></p>
          <?php if ($m['pengikut']): ?>
            <p><span class="text-on-surface-variant">Pengikut:</span>
              <?php foreach ($m['pengikut'] as $i => $p): ?><?= $i ? ', ' : '' ?><?= e($p['nama']) ?><?php if ($p['dokumen_file'] !== ''): ?> (<a class="text-primary underline" target="_blank" href="<?= e($dok($p['dokumen_file'])) ?>">berkas</a>)<?php endif; ?><?php endforeach; ?></p>
          <?php endif; ?>
          <p><span class="text-on-surface-variant">WBP:</span> <strong><?= e(trim($m['nama_wbp'] . ' ' . $m['bin_binti'])) ?></strong> • Blok <?= e($m['blok'] ?: '-') ?> • <?= e($m['jenis_layanan']) ?></p>
          <p class="text-on-surface-variant">Sesi <?= (int)$m['sesi'] ?> (<?= e(SESI_KUNJUNGAN[(int)$m['sesi']]['label']) ?>) • <span class="tabular"><?= e($m['kode_booking']) ?></span> • check-in <?= e(date('H.i', strtotime($m['waktu_checkin']))) ?></p>
          <?php foreach ($m['peringatan'] as $teks): ?>
            <p class="mt-1 rounded-lg bg-[#FEF2F2] text-[#991B1B] px-3 py-1.5 font-semibold flex gap-1.5"><span class="material-symbols-outlined text-[18px] shrink-0">warning</span><span class="min-w-0 break-words"><?= e($teks) ?></span></p>
          <?php endforeach; ?>
        </div>
        <div class="space-y-2">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="setujui">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
            <button class="w-full h-12 rounded-xl bg-[#059669] text-white font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">check</span>Setujui &amp; beri nomor</button>
          </form>
          <details class="rounded-xl border border-outline-variant">
            <summary class="cursor-pointer list-none h-10 px-3 inline-flex w-full items-center justify-center gap-2 text-error font-bold"><span class="material-symbols-outlined text-[18px]">close</span>Tolak</summary>
            <form method="post" class="p-3 space-y-2 border-t border-surface-container">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="aksi" value="tolak">
              <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
              <select name="alasan_baku" class="w-full h-10 px-2 rounded-lg border border-outline-variant bg-white">
                <?php foreach ($alasan_baku as $a): ?><option><?= e($a) ?></option><?php endforeach; ?>
                <option value="">Lainnya (tulis di bawah)</option>
              </select>
              <input name="alasan_teks" maxlength="200" placeholder="Keterangan tambahan (opsional)" class="w-full h-10 px-3 rounded-lg border border-outline-variant">
              <button class="w-full h-10 rounded-lg bg-error text-white font-bold">Tolak check-in</button>
            </form>
          </details>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="mb-6">
  <h2 class="text-title-lg font-bold text-primary flex items-center gap-2 mb-3"><span class="material-symbols-outlined">format_list_numbered</span>Daftar Antrian <span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md tabular"><?= count($disetujui) ?></span></h2>
  <div class="bg-white rounded-2xl border border-surface-container-high divide-y divide-surface-container">
    <?php if (!$disetujui): ?><p class="p-5 text-center text-on-surface-variant">Belum ada nomor antrian pada tanggal ini.</p><?php endif; ?>
    <?php foreach ($disetujui as $a): ?>
      <div class="px-4 py-3 grid grid-cols-[56px_minmax(0,1fr)_auto] gap-3 items-center">
        <span class="w-12 h-12 rounded-xl bg-primary text-white text-title-lg font-extrabold flex items-center justify-center tabular"><?= (int)$a['nomor_antrian'] ?></span>
        <span class="min-w-0">
          <span class="font-semibold text-primary break-words"><?= e($a['nama_ketua']) ?></span> <span class="text-body-sm text-on-surface-variant">• <?= (int)$a['jumlah_pengunjung'] ?> orang • Sesi <?= (int)$a['sesi'] ?></span>
          <span class="block text-body-sm text-on-surface-variant truncate"><?= e(trim($a['nama_wbp'] . ' ' . $a['bin_binti'])) ?> • Blok <?= e($a['blok'] ?: '-') ?></span>
        </span>
        <span class="max-w-[8rem] break-words text-right text-body-sm text-on-surface-variant"><?= e(date('H.i', strtotime($a['waktu_putusan']))) ?><br><span class="text-label-sm"><?= e($a['petugas_checkin']) ?></span>
          <a class="block text-primary underline" target="_blank" href="../print.php?kode=<?= urlencode($a['kode_booking']) ?>&amp;antrian=1">Bukti</a></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($ditolak): ?>
<section class="mb-6">
  <h2 class="text-title-lg font-bold text-error flex items-center gap-2 mb-3"><span class="material-symbols-outlined">cancel</span>Ditolak <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-label-md tabular"><?= count($ditolak) ?></span></h2>
  <div class="bg-white rounded-2xl border border-surface-container-high divide-y divide-surface-container">
    <?php foreach ($ditolak as $t): ?>
      <div class="px-4 py-3 flex flex-wrap items-center gap-3 justify-between">
        <span class="min-w-0 break-words"><span class="font-semibold text-primary"><?= e($t['nama_ketua']) ?></span> <span class="text-body-sm text-on-surface-variant">• <span class="tabular"><?= e($t['kode_booking']) ?></span> • Sesi <?= (int)$t['sesi'] ?></span>
          <span class="block text-body-sm text-error">Alasan: <?= e($t['alasan_tolak']) ?> <span class="text-on-surface-variant">(<?= e($t['petugas_checkin']) ?>)</span></span></span>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="buka_kembali">
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
          <button class="h-9 px-3 rounded-lg bg-surface-container-high text-primary text-label-md">Kembalikan ke menunggu</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
