<?php
// Variabel: $judul_halaman, $halaman_aktif ('beranda' | 'daftar' | 'cek'), $base (prefix path, mis. '../')
$base = $base ?? '';
$halaman_aktif = $halaman_aktif ?? '';
$nav = [
    'beranda' => ['Beranda', 'index.php'],
    'daftar' => ['Pendaftaran Kunjungan', 'register.php'],
    'kuota' => ['Jadwal &amp; Kuota', 'index.php#kuota'],
    'cek' => ['Cek &amp; Cetak Bukti', 'cek.php'],
];
?>
<?php require __DIR__ . '/head.php'; ?>
<body class="bg-background font-sans text-body-md text-on-surface antialiased">
<header class="no-print fixed top-0 left-0 right-0 z-50 shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
  <div class="bg-primary text-on-primary text-label-sm py-1.5 px-4 md:px-margin">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-space-sm min-w-0">
        <span class="material-symbols-outlined text-secondary-fixed text-[16px]">assured_workload</span>
        <span class="truncate">KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA | LAPAS KELAS IIA SUBANG</span>
      </div>
      <div class="hidden md:flex items-center gap-space-lg shrink-0">
        <span class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[14px] text-secondary-fixed">phone_in_talk</span><?= e(situs('telepon')) ?></span>
        <span class="text-outline-variant">|</span>
        <span class="flex items-center gap-space-xs text-primary-fixed"><span class="material-symbols-outlined text-[14px]">schedule</span>Layanan <?= e(situs('jam_layanan')) ?></span>
      </div>
    </div>
  </div>
  <div class="h-20 bg-surface-container-lowest/95 backdrop-blur-xl px-4 md:px-margin flex items-center border-b border-surface-container-high">
    <div class="max-w-7xl mx-auto w-full flex items-center justify-between gap-space-md">
      <a href="<?= $base ?>index.php" class="flex items-center gap-space-md min-w-0">
        <img alt="Logo Lapas Subang" class="h-9 w-auto object-contain" src="<?= e(LOGO_URL) ?>">
        <div class="flex flex-col min-w-0">
          <span class="text-title-md text-primary tracking-tight leading-tight font-bold">LAPAS KELAS IIA SUBANG</span>
          <span class="text-label-sm text-on-surface-variant font-medium tracking-wide uppercase truncate">SILAPAS • Layanan Kunjungan Online</span>
        </div>
      </a>
      <nav class="hidden lg:flex items-center gap-space-xs bg-surface-container-low p-1 rounded-xl">
        <?php foreach ($nav as $kunci => [$label, $href]): ?>
          <a href="<?= $base . $href ?>" class="px-space-md py-space-sm text-label-md rounded-lg transition-colors <?= $kunci === $halaman_aktif ? 'bg-primary-container text-on-primary font-bold' : 'text-on-surface-variant hover:text-on-surface' ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </nav>
      <button type="button" class="lg:hidden p-2 rounded-lg bg-surface-container-low text-primary" aria-label="Buka menu" onclick="document.getElementById('menu-mobile').classList.toggle('hidden')">
        <span class="material-symbols-outlined">menu</span>
      </button>
    </div>
  </div>
  <nav id="menu-mobile" class="hidden lg:hidden bg-surface-container-lowest border-b border-surface-container-high px-4 py-2 flex flex-col">
    <?php foreach ($nav as $kunci => [$label, $href]): ?>
      <a href="<?= $base . $href ?>" class="py-3 text-label-lg <?= $kunci === $halaman_aktif ? 'text-primary font-bold' : 'text-on-surface-variant' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main class="w-full pt-28 bg-surface min-h-[60vh]">
