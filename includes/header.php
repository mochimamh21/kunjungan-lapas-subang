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
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul_halaman ?? 'Layanan Kunjungan') ?> - Lapas Kelas IIA Subang</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { "on-tertiary": "#ffffff", "on-surface-variant": "#44474e", "surface-container": "#eceef1", "surface-container-highest": "#e0e3e6", "secondary-container": "#fed65b", "surface-container-low": "#f2f4f7", "primary": "#00102d", "on-primary-fixed-variant": "#33466d", "on-tertiary-container": "#7e8ea6", "surface-tint": "#4b5e86", "secondary-fixed-dim": "#e9c349", "surface-bright": "#f7f9fc", "error": "#ba1a1a", "on-tertiary-fixed-variant": "#38485d", "surface-container-high": "#e6e8eb", "surface-variant": "#e0e3e6", "on-secondary": "#ffffff", "on-surface": "#191c1e", "tertiary": "#011225", "on-secondary-container": "#745c00", "on-secondary-fixed-variant": "#574500", "outline": "#75777f", "tertiary-container": "#17273b", "inverse-primary": "#b3c6f4", "tertiary-fixed": "#d3e4fe", "surface-dim": "#d8dadd", "on-error": "#ffffff", "on-primary": "#ffffff", "primary-fixed": "#d8e2ff", "on-error-container": "#93000a", "inverse-on-surface": "#eff1f4", "on-secondary-fixed": "#241a00", "outline-variant": "#c5c6cf", "secondary": "#735c00", "background": "#f7f9fc", "surface": "#f7f9fc", "error-container": "#ffdad6", "on-tertiary-fixed": "#0b1c30", "tertiary-fixed-dim": "#b7c8e1", "on-background": "#191c1e", "on-primary-container": "#7a8db8", "inverse-surface": "#2d3133", "on-primary-fixed": "#021a3f", "surface-container-lowest": "#ffffff", "primary-container": "#0f254a", "primary-fixed-dim": "#b3c6f4", "secondary-fixed": "#ffe088" },
  spacing: { "space-xl": "2.5rem", "gutter-mobile": "1rem", "gutter": "1.5rem", "space-md": "1rem", "margin-mobile": "1rem", "space-sm": "0.5rem", "space-xs": "0.25rem", "space-lg": "1.5rem", "margin": "2rem" },
  fontFamily: { sans: ["Plus Jakarta Sans", "sans-serif"] },
  fontSize: { "label-lg": ["14px", { lineHeight: "20px", letterSpacing: "0.01em", fontWeight: "600" }], "label-md": ["12px", { lineHeight: "16px", letterSpacing: "0.02em", fontWeight: "600" }], "label-sm": ["10px", { lineHeight: "14px", letterSpacing: "0.05em", fontWeight: "700" }], "headline-xl": ["40px", { lineHeight: "48px", letterSpacing: "-0.02em", fontWeight: "800" }], "headline-lg": ["32px", { lineHeight: "40px", letterSpacing: "-0.015em", fontWeight: "700" }], "headline-md": ["24px", { lineHeight: "32px", letterSpacing: "-0.01em", fontWeight: "700" }], "headline-sm": ["20px", { lineHeight: "28px", fontWeight: "600" }], "title-lg": ["18px", { lineHeight: "26px", fontWeight: "600" }], "title-md": ["16px", { lineHeight: "24px", fontWeight: "600" }], "body-lg": ["16px", { lineHeight: "26px", fontWeight: "400" }], "body-md": ["14px", { lineHeight: "22px", fontWeight: "400" }], "body-sm": ["12px", { lineHeight: "18px", fontWeight: "400" }] }
} } };
</script>
<style>
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
  .tabular { font-variant-numeric: tabular-nums; }
</style>
</head>
<body class="bg-background font-sans text-body-md text-on-surface antialiased">
<header class="no-print fixed top-0 left-0 right-0 z-50 shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
  <div class="bg-primary text-on-primary text-label-sm py-1.5 px-4 md:px-margin">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-space-sm min-w-0">
        <span class="material-symbols-outlined text-secondary-fixed text-[16px]">assured_workload</span>
        <span class="truncate">KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA | LAPAS KELAS IIA SUBANG</span>
      </div>
      <div class="hidden md:flex items-center gap-space-lg shrink-0">
        <span class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[14px] text-secondary-fixed">phone_in_talk</span>(0260) 411033</span>
        <span class="text-outline-variant">|</span>
        <span class="flex items-center gap-space-xs text-primary-fixed"><span class="material-symbols-outlined text-[14px]">schedule</span>Layanan 08.00 - 12.00 WIB</span>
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
