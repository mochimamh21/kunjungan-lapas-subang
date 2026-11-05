</main>
<footer class="no-print w-full bg-primary text-on-primary pt-space-xl pb-space-lg mt-space-xl">
  <div class="max-w-7xl mx-auto px-4 md:px-margin">
    <div class="flex flex-col md:flex-row md:justify-between gap-space-xl pb-space-lg border-b border-primary-container">
      <div class="space-y-space-sm md:max-w-sm">
        <div class="flex items-center gap-space-sm">
          <span class="material-symbols-outlined text-secondary-fixed">security</span>
          <span class="text-title-md text-white font-bold">Lapas Kelas IIA Subang</span>
        </div>
        <p class="text-body-sm text-on-primary-container leading-relaxed"><?= e(situs('deskripsi_footer')) ?></p>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-container text-secondary-fixed text-label-sm"><span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed"></span>Zona Integritas WBK / WBBM</span>
      </div>
      <div class="space-y-space-sm md:max-w-xs">
        <h4 class="text-title-md text-secondary-fixed font-bold">Alamat &amp; Layanan</h4>
        <p class="text-body-sm text-on-primary-container flex items-start gap-space-xs"><span class="material-symbols-outlined text-[16px] mt-0.5">location_on</span><?= e(situs('alamat')) ?></p>
        <p class="text-body-sm text-on-primary-container flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px]">schedule</span>Layanan kunjungan <?= e(situs('jam_layanan')) ?></p>
      </div>
      <div class="space-y-space-sm">
        <h4 class="text-title-md text-secondary-fixed font-bold">Kontak &amp; Pengaduan</h4>
        <ul class="space-y-2 text-body-sm text-on-primary-container">
          <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">call</span>Meja Informasi: <?= e(situs('telepon')) ?></li>
          <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">mail</span><?= e(situs('email')) ?></li>
          <li><a class="hover:text-white transition-colors flex items-center gap-1.5" href="https://kemenimipas.go.id" rel="noopener noreferrer" target="_blank"><span class="material-symbols-outlined text-[16px]">open_in_new</span>kemenimipas.go.id</a></li>
        </ul>
      </div>
    </div>
    <div class="pt-space-md flex flex-col sm:flex-row sm:justify-between gap-1 text-body-sm text-on-primary-container">
      <p>© <?= date('Y') ?> Lapas Kelas IIA Subang - Kementerian Imigrasi dan Pemasyarakatan RI.</p>
      <p class="text-secondary-fixed">Layanan pendaftaran 100% gratis</p>
    </div>
  </div>
</footer>
</body>
</html>
