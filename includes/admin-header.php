<?php
// Variabel: $judul_halaman, $menu_aktif (kunci dari $menu di bawah, atau 'akun')
$menu = [
    'dashboard' => ['Dashboard', 'index.php', 'dashboard', 'dashboard'],
    'antrian' => ['Antrian Check-in', 'antrian.php', 'confirmation_number', 'antrian'],
    'wbp' => ['Data WBP', 'wbp.php', 'person_search', 'wbp'],
    'pindah_blok' => ['Pindah Blok', 'pindah-blok.php', 'swap_horiz', 'pindah_blok'],
    'jadwal' => ['Pengaturan Jadwal', 'jadwal.php', 'calendar_month', 'tutup_jadwal'],
    'larangan' => ['Sanksi WBP', 'larangan.php', 'gavel', 'sanksi'],
    'blokir' => ['Blokir Pengunjung', 'blokir.php', 'person_off', 'blokir'],
    'pengaturan' => ['Pengaturan Situs', 'pengaturan.php', 'tune', 'logo'],
    'user' => ['Kelola User', 'user.php', 'manage_accounts', 'user'],
];
$menu = array_filter($menu, fn($m) => boleh_akses($m[3]));
$flash = flash();
require __DIR__ . '/head.php';
?>
<body class="bg-background font-sans text-body-md text-on-surface antialiased">
<header class="bg-primary text-white">
  <div class="max-w-7xl mx-auto px-4 md:px-margin h-16 flex items-center justify-between gap-4">
    <a href="index.php" class="flex items-center gap-3 min-w-0">
      <img src="<?= e(LOGO_URL) ?>" alt="" class="h-8 w-auto">
      <span class="min-w-0">
        <span class="block font-bold leading-tight truncate">Panel Petugas</span>
        <span class="block text-label-sm text-secondary-fixed uppercase truncate">Lapas Kelas IIA Subang</span>
      </span>
    </a>
    <div class="flex items-center gap-2 shrink-0">
      <a href="akun.php" class="hidden sm:flex flex-col items-end leading-tight px-2 py-1 rounded-lg hover:bg-white/10 <?= ($menu_aktif ?? '') === 'akun' ? 'bg-white/10' : '' ?>" title="Akun Saya / ganti password">
        <span class="text-body-sm font-semibold"><?= e($_SESSION['petugas_nama'] ?? '') ?></span>
        <span class="text-label-sm text-secondary-fixed"><?= e($_SESSION['petugas_peran'] ?? '') ?></span>
      </a>
      <a href="akun.php" class="sm:hidden inline-flex items-center h-9 px-2 rounded-lg bg-white/10" aria-label="Akun Saya"><span class="material-symbols-outlined text-[18px]">account_circle</span></a>
      <a href="../index.php" target="_blank" class="hidden sm:inline-flex items-center gap-1 h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-label-md"><span class="material-symbols-outlined text-[18px]">open_in_new</span>Situs</a>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="inline-flex items-center gap-1 h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-label-md"><span class="material-symbols-outlined text-[18px]">logout</span>Keluar</button>
      </form>
    </div>
  </div>
  <nav class="max-w-7xl mx-auto px-4 md:px-margin flex gap-1 overflow-x-auto">
    <?php foreach ($menu as $kunci => [$label, $href, $ikon, $fitur]): ?>
      <a href="<?= $href ?>" class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2.5 rounded-t-lg text-label-lg <?= $kunci === ($menu_aktif ?? '') ? 'bg-background text-primary font-bold' : 'text-on-primary-container hover:text-white' ?>">
        <span class="material-symbols-outlined text-[18px]"><?= $ikon ?></span><?= $label ?>
      </a>
    <?php endforeach; ?>
  </nav>
</header>
<main class="max-w-7xl mx-auto px-4 md:px-margin py-6">
<?php if ($flash): ?>
  <div class="mb-5 rounded-xl p-4 border-l-4 <?= $flash[0] === 'sukses' ? 'bg-[#ECFDF5] border-[#10B981] text-[#065F46]' : 'bg-error-container/40 border-error text-on-error-container' ?>" role="status"><?= nl2br(e($flash[1])) ?></div>
<?php endif; ?>
