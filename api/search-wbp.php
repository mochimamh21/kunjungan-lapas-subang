<?php
// api/search-wbp.php
// WBP Autocomplete Search API
// Endpoint: GET /api/search-wbp.php?q=<search_query>

// Include configuration and functions
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Set response header to JSON
header('Content-Type: application/json; charset=utf-8');

// Get search query parameter
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Validate query length (minimum 2 characters)
if (strlen($search_query) < 2) {
    json_response(false, 'Minimal 2 karakter harus dimasukkan', []);
}

try {
    // Use prepared statement to prevent SQL injection
    $sql = "SELECT id, nama_wbp, kategori, blok, status
            FROM wbp
            WHERE nama_wbp LIKE ?
            LIMIT 10";

    // Prepare the statement
    $stmt = $conn->prepare($sql);

    // Check if prepare was successful
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    // Bind parameter with wildcard for search (LIKE %query%)
    $search_param = '%' . $search_query . '%';
    $stmt->bind_param('s', $search_param);

    // Execute the query
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    // Get result
    $result = $stmt->get_result();

    // Fetch all matching records
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id' => (int)$row['id'],
            'nama_wbp' => $row['nama_wbp'],
            'kategori' => $row['kategori'],
            'blok' => $row['blok'],
            'status' => $row['status']
        ];
    }

    // Close statement
    $stmt->close();

    // Return response
    if (count($data) > 0) {
        json_response(true, 'WBP ditemukan', $data);
    } else {
        json_response(true, 'Tidak ada WBP yang ditemukan', []);
    }

} catch (Exception $e) {
    // Log error
    log_error('WBP Search Error: ' . $e->getMessage());
    json_response(false, 'Terjadi kesalahan saat mencari WBP', []);
}
?>
