<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

// 1. Security Check
if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'barangay') { // Ensure role matches your DB ('barangay' or 'admin')
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$barangay_id = $_SESSION['account_id']; // The ID of the logged-in admin

try {
    // 2. The Query
    // We need to fetch reservations ONLY for courts belonging to this barangay
    // We join 'reservations' -> 'courts' -> 'users'
    $sql = "SELECT 
                r.reservation_id, 
                r.reservation_date, 
                r.start_time, 
                r.end_time, 
                r.purpose, 
                r.status, 
                r.payment_status,
                r.refund_proof,
                r.rejection_reason,
                c.court_name, 
                u.first_name, 
                u.last_name
            FROM reservations r
            JOIN courts c ON r.court_id = c.court_id
            JOIN users u ON r.user_id = u.user_id
            WHERE c.barangay_id = ? 
            ORDER BY r.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$barangay_id]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $data]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>