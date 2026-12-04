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
    'fonnte' => ['WhatsApp (Fonnte)', 'fonnte.php', 'chat', 'fonnte'],
    'pengaturan' => ['Pengaturan Situs', 'pengaturan.php', 'tune', 'logo'],
    'user' => ['Kelola User', 'user.php', 'manage_accounts', 'user'],
    'log' => ['Jejak Audit', 'log.php', 'history', 'log'],
];
$menu = array_filter($menu, fn($m) => boleh_akses($m[3]));
$flash = flash();
$aktif_menu = $menu_aktif ?? '';
$kelas_tautan = 'flex items-center gap-3 px-3 min-h-11 py-2 rounded-lg text-label-lg transition-colors';
require __DIR__ . '/head.php';
?>
<body class="bg-background font-sans text-body-md text-on-surface antialiased">
<div class="xl:flex min-h-screen">
  <div id="tirai-menu" class="hidden fixed inset-0 z-30 bg-primary/50 xl:hidden"></div>

  <aside id="menu-samping" aria-label="Menu panel petugas" class="fixed inset-y-0 left-0 z-40 w-64 max-w-[85vw] -translate-x-full xl:translate-x-0 xl:sticky xl:top-0 xl:h-screen xl:shrink-0 transition-transform duration-200 bg-primary text-white flex flex-col">
    <a href="index.php" class="flex items-center gap-3 px-4 h-16 shrink-0 border-b border-white/10">
      <img src="<?= e(LOGO_URL) ?>" alt="" class="h-9 w-auto shrink-0">
      <span class="min-w-0">
        <span class="block font-bold leading-tight truncate">Panel Petugas</span>
        <span class="block text-label-sm text-secondary-fixed uppercase truncate">Lapas Kelas IIA Subang</span>
      </span>
    </a>
    <nav class="flex-1 overflow-y-auto py-3 px-3 space-y-1">
      <?php foreach ($menu as $kunci => [$label, $href, $ikon, $fitur]): ?>
        <a href="<?= $href ?>" class="<?= $kelas_tautan ?> <?= $kunci === $aktif_menu ? 'bg-white/15 text-secondary-fixed font-bold' : 'text-on-primary-container hover:bg-white/10 hover:text-white' ?>" <?= $kunci === $aktif_menu ? 'aria-current="page"' : '' ?>>
          <span class="material-symbols-outlined text-[22px] shrink-0"><?= $ikon ?></span><span class="min-w-0"><?= $label ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="shrink-0 border-t border-white/10 p-3 space-y-1">
      <a href="akun.php" title="Akun Saya / ganti password" class="<?= $kelas_tautan ?> <?= $aktif_menu === 'akun' ? 'bg-white/15' : 'hover:bg-white/10' ?>">
        <span class="material-symbols-outlined text-[22px] shrink-0">account_circle</span>
        <span class="min-w-0 leading-tight">
          <span class="block text-body-sm font-semibold truncate"><?= e($_SESSION['petugas_nama'] ?? '') ?></span>
          <span class="block text-label-sm text-secondary-fixed truncate"><?= e($_SESSION['petugas_peran'] ?? '') ?></span>
        </span>
      </a>
      <a href="../index.php" target="_blank" class="<?= $kelas_tautan ?> text-on-primary-container hover:bg-white/10 hover:text-white"><span class="material-symbols-outlined text-[22px] shrink-0">open_in_new</span>Lihat Situs</a>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="<?= $kelas_tautan ?> w-full text-left text-on-primary-container hover:bg-white/10 hover:text-white"><span class="material-symbols-outlined text-[22px] shrink-0">logout</span>Keluar</button>
      </form>
    </div>
  </aside>

  <div class="flex-1 min-w-0">
    <header class="xl:hidden sticky top-0 z-20 bg-primary text-white h-14 px-3 flex items-center gap-3 shadow-md">
      <button type="button" id="buka-menu" aria-label="Buka menu" aria-controls="menu-samping" class="w-10 h-10 rounded-lg bg-white/10 inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined">menu</span></button>
      <span class="font-bold truncate min-w-0"><?= e($judul_halaman ?? 'Panel Petugas') ?></span>
    </header>
    <main class="w-full max-w-7xl mx-auto px-4 md:px-8 py-5 md:py-6">
<?php if ($flash): ?>
      <div class="mb-5 rounded-xl p-4 border-l-4 break-words <?= $flash[0] === 'sukses' ? 'bg-[#ECFDF5] border-[#10B981] text-[#065F46]' : 'bg-error-container/40 border-error text-on-error-container' ?>" role="status"><?= nl2br(e($flash[1])) ?></div>
<?php endif; ?>
<script>
  (function () {
    var menu = document.getElementById('menu-samping');
    var tirai = document.getElementById('tirai-menu');
    function atur(buka) {
      menu.classList.toggle('-translate-x-full', !buka);
      tirai.classList.toggle('hidden', !buka);
    }
    document.getElementById('buka-menu').addEventListener('click', function () { atur(true); });
    tirai.addEventListener('click', function () { atur(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') atur(false); });
    menu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { atur(false); }); });
  })();
</script>
