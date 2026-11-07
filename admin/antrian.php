<?php
require_once __DIR__ . '/../config.php';
wajib_login_petugas('antrian');
pastikan_kolom_pendaftaran($conn);

$hari_ini = date('Y-m-d');
$tanggal = $_GET['tanggal'] ?? $_POST['tanggal'] ?? $hari_ini;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !DateTime::createFromFormat('Y-m-d', $tanggal)) {
    $tanggal = $hari_ini;
}
$petugas = $_SESSION['petugas_nama'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'setujui') {
        $nomor = setujui_checkin($conn, $id, $petugas);
        flash($nomor ? "Check-in disetujui. Nomor antrian: $nomor." : 'Check-in sudah diputuskan petugas lain atau tidak ditemukan.', $nomor ? 'sukses' : 'gagal');
    } elseif ($aksi === 'tolak') {
        $alasan = trim(trim($_POST['alasan_baku'] ?? '') . ' ' . trim($_POST['alasan_teks'] ?? ''));
        if (mb_strlen($alasan) < 3) {
            flash('Pilih atau tulis alasan penolakan.', 'gagal');
        } else {
            $alasan = mb_substr($alasan, 0, 255);
            $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Ditolak', alasan_tolak = ?, waktu_putusan = NOW(), petugas_checkin = ? WHERE id = ? AND status_checkin = 'Menunggu'");
            $stmt->bind_param('ssi', $alasan, $petugas, $id);
            $stmt->execute();
            flash($stmt->affected_rows ? 'Check-in ditolak.' : 'Check-in sudah diputuskan petugas lain.', $stmt->affected_rows ? 'sukses' : 'gagal');
        }
    } elseif ($aksi === 'buka_kembali') {
        $stmt = $conn->prepare("UPDATE pendaftaran SET status_checkin = 'Menunggu', alasan_tolak = '', waktu_putusan = NULL, petugas_checkin = '' WHERE id = ? AND status_checkin = 'Ditolak'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Check-in dikembalikan ke daftar menunggu.');
    }
    redirect('antrian.php?tanggal=' . urlencode($tanggal));
}

$stmt = $conn->prepare('SELECT p.*, w.nama_wbp, w.bin_binti, w.blok, w.status AS status_wbp, w.alasan_status FROM pendaftaran p
    JOIN wbp w ON w.id = p.wbp_id WHERE p.tanggal_kunjungan = ? ORDER BY p.nomor_antrian IS NULL, p.nomor_antrian, p.sesi, p.waktu_checkin, p.kode_booking');
$stmt->bind_param('s', $tanggal);
$stmt->execute();
$semua = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pengikut_per = [];
if ($semua) {
    $ids = implode(',', array_map('intval', array_column($semua, 'id')));
    foreach ($conn->query("SELECT pendaftaran_id, nama, dokumen_file FROM pengikut WHERE pendaftaran_id IN ($ids) ORDER BY id") as $r) {
        $pengikut_per[(int)$r['pendaftaran_id']][] = $r;
    }
}

if (isset($_GET['export'])) {
    $aman = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="antrian-' . $tanggal . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No Antrian', 'Status Check-in', 'Kode Booking', 'Nama Pengunjung', 'Identitas', 'Jumlah Pengunjung', 'Pengikut', 'WBP', 'Blok', 'Layanan', 'Tanggal', 'Sesi', 'Waktu Check-in', 'Waktu Keputusan', 'Petugas', 'Alasan Ditolak'], ';');
    foreach ($semua as $r) {
        fputcsv($out, [
            $r['nomor_antrian'] ?? '', $r['status_checkin'] ?? 'Belum check-in', $r['kode_booking'], $aman($r['nama_ketua']),
            $r['jenis_identitas'] . ' ' . $r['nomor_identitas'], $r['jumlah_pengunjung'],
            $aman(implode(', ', array_column($pengikut_per[(int)$r['id']] ?? [], 'nama'))),
            $aman(trim($r['nama_wbp'] . ' ' . $r['bin_binti'])), $aman($r['blok']), $r['jenis_layanan'], $r['tanggal_kunjungan'],
            'Sesi ' . $r['sesi'] . ' (' . SESI_KUNJUNGAN[(int)$r['sesi']]['label'] . ')',
            $r['waktu_checkin'] ?? '', $r['waktu_putusan'] ?? '', $aman($r['petugas_checkin']), $aman($r['alasan_tolak']),
        ], ';');
    }
    fclose($out);
    exit;
}

$menunggu = $disetujui = $ditolak = [];
$belum = 0;
foreach ($semua as $r) {
    switch ($r['status_checkin']) {
        case 'Menunggu':
            $r['pengikut'] = $pengikut_per[(int)$r['id']] ?? [];
            $r['peringatan'] = [];
            if ($r['status_wbp'] !== 'Tersedia') {
                $r['peringatan'][] = 'WBP berstatus ' . $r['status_wbp'] . ($r['alasan_status'] ? ': ' . $r['alasan_status'] : '') . '.';
            }
            if ($s = sanksi_pada(sanksi_wbp($conn, (int)$r['wbp_id'], $tanggal, $tanggal), $tanggal)) {
                $r['peringatan'][] = pesan_sanksi(trim($r['nama_wbp'] . ' ' . $r['bin_binti']), $s);
            }
            $menunggu[] = $r;
            break;
        case 'Disetujui': $disetujui[] = $r; break;
        case 'Ditolak': $ditolak[] = $r; break;
        default: $belum++;
    }
}
usort($menunggu, fn($a, $b) => strcmp($a['waktu_checkin'], $b['waktu_checkin']));

$orang = array_sum(array_column($semua, 'jumlah_pengunjung'));
$ringkas = [['Terdaftar', count($semua) . ' rombongan • ' . $orang . ' orang'], ['Menunggu', count($menunggu)], ['Disetujui', count($disetujui)], ['Ditolak', count($ditolak)], ['Belum check-in', $belum]];

if (isset($_GET['bagian'])) {
    require __DIR__ . '/../includes/antrian-daftar.php';
    exit;
}

$judul_halaman = 'Antrian Check-in';
$menu_aktif = 'antrian';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
  <div>
    <h1 class="text-headline-sm font-bold text-primary">Antrian Check-in</h1>
    <p class="text-body-sm text-on-surface-variant">Pengunjung memasukkan kode di <a href="../check-in.php" target="_blank" class="text-primary underline">halaman check-in kiosk</a>. Periksa kartu identitas aslinya, lalu setujui agar nomor antrian terbit.</p>
  </div>
  <form method="get" class="flex flex-wrap items-center gap-2">
    <input type="date" name="tanggal" value="<?= e($tanggal) ?>" class="h-10 px-3 rounded-lg border border-outline-variant bg-white">
    <button class="h-10 px-4 rounded-lg bg-primary text-white font-bold">Tampilkan</button>
    <?php if ($tanggal !== $hari_ini): ?><a href="antrian.php" class="h-10 px-3 rounded-lg bg-surface-container-high text-primary text-label-md inline-flex items-center">Hari ini</a><?php endif; ?>
    <a href="antrian.php?tanggal=<?= e($tanggal) ?>&amp;export=1" class="h-10 px-4 rounded-lg bg-surface-container-high text-primary font-bold inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">download</span>Export CSV</a>
  </form>
</div>
<div id="daftar-antrian"><?php require __DIR__ . '/../includes/antrian-daftar.php'; ?></div>
<?php if ($tanggal === $hari_ini): ?>
<script>
  (function () {
    var wadah = document.getElementById('daftar-antrian');
    setInterval(async function () {
      var aktif = document.activeElement;
      if (wadah.contains(aktif) && /INPUT|SELECT|TEXTAREA/.test(aktif.tagName)) return;
      if (wadah.querySelector('details[open]')) return;
      try {
        var res = await fetch('antrian.php?bagian=1&tanggal=<?= e($tanggal) ?>', { credentials: 'same-origin' });
        if (res.ok && !res.redirected) wadah.innerHTML = await res.text();
      } catch (e) {}
    }, 5000);
  })();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
