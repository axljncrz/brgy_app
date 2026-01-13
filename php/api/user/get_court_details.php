<?php
// Path: brgy_app/php/api/user/get_court_details.php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

// Authorization Check: Only requires *any* logged-in user (since the listing is public)
if (empty($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$courtId = (int)($_GET['court_id'] ?? 0);

if (!$courtId) {
    echo json_encode(['success' => false, 'message' => 'Missing court ID.']);
    exit;
}

try {
    // Selects details and joins to ensure the court belongs to a verified barangay (security)
    $stmt = $conn->prepare("SELECT c.court_id, c.court_name, c.description, c.court_image 
                            FROM courts c
                            JOIN barangays b ON c.barangay_id = b.barangay_id
                            WHERE c.court_id = :cid AND b.is_verified = 1");
                            
    $stmt->execute([':cid' => $courtId]);
    $court = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($court) {
        echo json_encode(['success' => true, 'data' => $court]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Court not found or is not yet verified.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
}