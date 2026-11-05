<?php
// api/get-slots.php
// Slot Availability Checker API
// GET /api/get-slots.php?tanggal=YYYY-MM-DD&wbp_id=<id>

// Include dependencies
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Set response header
header('Content-Type: application/json; charset=utf-8');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Metode tidak diizinkan. Gunakan GET request.', []);
}

// Get and validate parameters
$tanggal = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : null;
$wbp_id = isset($_GET['wbp_id']) ? intval($_GET['wbp_id']) : null;

// Validate tanggal format
if (!$tanggal || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    json_response(false, 'Parameter tanggal harus format YYYY-MM-DD', []);
}

// Validate wbp_id
if (!$wbp_id || $wbp_id <= 0) {
    json_response(false, 'Parameter wbp_id harus integer positif', []);
}

// Validate date is not in the past
$tanggal_ts = strtotime($tanggal);
if ($tanggal_ts === false || $tanggal_ts < strtotime('today')) {
    json_response(false, 'Tanggal tidak valid atau sudah berlalu', []);
}

// Get WBP kategori from database
$stmt = $conn->prepare("SELECT id, kategori FROM wbp WHERE id = ?");
if (!$stmt) {
    log_error("Prepare failed: " . $conn->error);
    json_response(false, 'Terjadi kesalahan pada server', []);
}

$stmt->bind_param("i", $wbp_id);
if (!$stmt->execute()) {
    log_error("Execute failed: " . $stmt->error);
    json_response(false, 'Terjadi kesalahan pada server', []);
}

$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    json_response(false, 'WBP tidak ditemukan', []);
}

$wbp = $result->fetch_assoc();
$kategori = $wbp['kategori'];
$stmt->close();

// Validate day of week matches kategori
$day_of_week = date('N', $tanggal_ts); // 1=Monday, 7=Sunday

$allowed_days = [];
switch ($kategori) {
    case 'Narapidana':
        $allowed_days = [2, 4, 6]; // Tuesday, Thursday, Saturday
        break;
    case 'Tahanan':
        $allowed_days = [1, 3]; // Monday, Wednesday
        break;
    case 'Penitipan Barang':
        $allowed_days = [1, 2, 3, 4, 5, 6, 7]; // Every day
        break;
}

if (!in_array($day_of_week, $allowed_days)) {
    json_response(false, 'Tanggal tidak sesuai dengan jadwal kategori ' . $kategori, []);
}

// Get available slots from jadwal_kunjungan
$stmt = $conn->prepare("
    SELECT id, jam, kapasitas_max
    FROM jadwal_kunjungan
    WHERE tanggal = ? AND kategori = ? AND is_active = 1
    ORDER BY jam ASC
");

if (!$stmt) {
    log_error("Prepare failed: " . $conn->error);
    json_response(false, 'Terjadi kesalahan pada server', []);
}

$stmt->bind_param("ss", $tanggal, $kategori);
if (!$stmt->execute()) {
    log_error("Execute failed: " . $stmt->error);
    json_response(false, 'Terjadi kesalahan pada server', []);
}

$result = $stmt->get_result();
$slots = [];

while ($row = $result->fetch_assoc()) {
    // Count booked seats for this slot
    $count_stmt = $conn->prepare("
        SELECT SUM(jumlah_pengunjung) as booked_count
        FROM pendaftaran
        WHERE tanggal_kunjungan = ?
        AND DATE_FORMAT(jam_kunjungan, '%H:%i:%s') = ?
        AND wbp_id = ?
        AND status = 'Registered'
    ");

    if (!$count_stmt) {
        log_error("Prepare failed: " . $conn->error);
        continue;
    }

    $count_stmt->bind_param("ssi", $tanggal, $row['jam'], $wbp_id);
    if (!$count_stmt->execute()) {
        log_error("Execute failed: " . $count_stmt->error);
        $count_stmt->close();
        continue;
    }

    $count_result = $count_stmt->get_result();
    $count_row = $count_result->fetch_assoc();
    $booked_count = (int)($count_row['booked_count'] ?? 0);
    $count_stmt->close();

    // Calculate remaining capacity
    $sisa = max(0, $row['kapasitas_max'] - $booked_count);

    // Add to slots array
    $slots[] = [
        'jam' => $row['jam'],
        'kapasitas' => $row['kapasitas_max'],
        'sisa' => $sisa
    ];
}

$stmt->close();

// Return response
if (count($slots) === 0) {
    json_response(false, 'Slot tidak ditemukan untuk tanggal dan kategori tersebut', []);
}

json_response(true, 'Slot ditemukan', $slots);
?>
