<?php
// functions.php
// Helper functions untuk LAPAS Subang Registration System

// Error logging
function log_error($message) {
    $log_file = __DIR__ . '/error.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

// Safe redirect
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// JSON response
function json_response($success, $message, $data = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => (bool)$success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Sanitize input
function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Hash filename for uploads
function hash_filename($original) {
    $hash = md5(uniqid() . time());
    $ext = pathinfo($original, PATHINFO_EXTENSION);
    return $hash . '.' . $ext;
}

// Validate NIK (16 digits)
function validate_nik($nik) {
    return preg_match('/^\d{16}$/', $nik);
}

// Validate Whatsapp
function validate_whatsapp($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return strlen($phone) >= 10 && strlen($phone) <= 13;
}

// Format date in Indonesian
function format_date_id($date_string) {
    $date = strtotime($date_string);
    $months = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
    ];
    $days = [
        'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        'Sunday' => 'Minggu'
    ];

    $day_name = $days[date('l', $date)];
    $month_name = $months[date('F', $date)];
    $day = date('d', $date);
    $year = date('Y', $date);

    return "$day_name, $day $month_name $year";
}

// Generate Kode Booking (LAP-YYYYMMDD-XXXXX)
function generate_kode_booking() {
    global $conn;

    $today = date('Ymd');
    $prefix = 'LAP-' . $today . '-';

    // Get max counter for today
    $query = "SELECT MAX(CAST(SUBSTRING(kode_booking, -5) AS UNSIGNED)) as max_count
              FROM pendaftaran
              WHERE DATE(created_at) = CURDATE()";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $next_count = ($row['max_count'] ?? 0) + 1;

    return $prefix . str_pad($next_count, 5, '0', STR_PAD_LEFT);
}

// Check admin session
function check_admin_session() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
        redirect('login.php');
    }
}
?>
