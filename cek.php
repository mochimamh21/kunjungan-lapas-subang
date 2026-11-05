<?php
require_once __DIR__ . '/config.php';

$kode = strtoupper(trim($_POST['kode'] ?? $_GET['kode'] ?? ''));
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor = strtoupper(preg_replace('/\s+/', '', $_POST['nomor_identitas'] ?? ''));
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $pesan = 'Sesi kedaluwarsa. Silakan coba lagi.';
    } else {
        $stmt = $conn->prepare('SELECT kode_booking FROM pendaftaran WHERE kode_booking = ? AND nomor_identitas = ?');
        $stmt->bind_param('ss', $kode, $nomor);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()) {
            $_SESSION['bukti_diizinkan'][] = $kode;
            redirect('print.php?kode=' . urlencode($kode));
        }
        $pesan = 'Kode booking dan nomor identitas tidak cocok. Periksa kembali isian Anda.';
    }
}

$judul_halaman = 'Cek & Cetak Bukti Pendaftaran';
$halaman_aktif = 'cek';
require __DIR__ . '/includes/header.php';
?>
<section class="bg-primary text-white">
  <div class="max-w-7xl mx-auto px-4 md:px-margin py-space-xl">
    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-container/20 text-secondary-fixed text-label-sm uppercase"><span class="material-symbols-outlined text-[16px]">confirmation_number</span>Bukti Pendaftaran</span>
    <h1 class="text-[28px] leading-9 md:text-headline-xl font-extrabold mt-3">Cek &amp; Cetak Bukti Pendaftaran</h1>
    <p class="text-body-lg text-on-primary-container mt-2 max-w-2xl">Masukkan kode booking dan nomor identitas pengunjung utama untuk menampilkan kembali bukti pendaftaran ukuran A5.</p>
  </div>
</section>
<div class="max-w-lg mx-auto px-4 -mt-6">
  <form method="post" class="bg-white rounded-2xl shadow-xl p-6 space-y-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($pesan): ?>
      <div class="rounded-xl border-l-4 border-error bg-error-container/40 p-3 text-on-error-container" role="alert"><?= e($pesan) ?></div>
    <?php endif; ?>
    <div>
      <label for="kode" class="block text-label-lg text-primary mb-1.5">Kode Booking</label>
      <input id="kode" name="kode" value="<?= e($kode) ?>" placeholder="LAP-20260105-00001" required class="w-full h-12 px-3 rounded-lg border border-outline-variant text-title-md font-bold tracking-wider uppercase tabular focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10">
    </div>
    <div>
      <label for="nomor_identitas" class="block text-label-lg text-primary mb-1.5">NIK / Nomor Identitas Pengunjung Utama</label>
      <input id="nomor_identitas" name="nomor_identitas" required class="w-full h-12 px-3 rounded-lg border border-outline-variant tabular focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10">
    </div>
    <button class="w-full h-12 rounded-lg bg-primary text-white font-bold inline-flex items-center justify-center gap-2"><span class="material-symbols-outlined">search</span>Tampilkan Bukti</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
