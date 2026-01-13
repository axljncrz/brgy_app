<?php
// Path: brgy_app/php/api/user/get_courts.php (FINAL FIX)
require_once __DIR__ . '/../../../config/session.php'; 
require_once __DIR__ . '/../../../config/db.php';

// Check if a user is logged in. 
if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // 🎯 FIX: Explicitly referencing the joined columns to ensure linkage works properly.
    $sql = "SELECT c.court_id, c.court_name, c.description, c.court_image
            FROM courts c
            INNER JOIN barangays b ON c.barangay_id = b.barangay_id
            WHERE b.is_verified = 1 
            ORDER BY c.created_at DESC";
            
    $stmt = $conn->query($sql);
    $courts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // We are sure the data is being sent now.
    ob_clean(); 
    echo json_encode(['success' => true, 'data' => $courts]);
    
} catch (Exception $e) {
    error_log("DB Error in get_courts.php: " . $e->getMessage());
    ob_clean(); 
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: Could not fetch courts.']);
}