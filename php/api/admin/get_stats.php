<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'barangay') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}
$barangayId = (int)$_SESSION['account_id'];

try {
    $stats = [];
    $fee = 500; // Fixed payment amount

    // --- 1. Basic Counts ---
    $stmtCourts = $conn->prepare("SELECT COUNT(court_id) FROM courts WHERE barangay_id = ?");
    $stmtCourts->execute([$barangayId]);
    $stats['total_courts'] = $stmtCourts->fetchColumn();

    $stmtPending = $conn->prepare("SELECT COUNT(r.reservation_id)
                                  FROM reservations r
                                  JOIN courts c ON r.court_id = c.court_id
                                  WHERE c.barangay_id = ? AND r.status = 'pending'");
    $stmtPending->execute([$barangayId]);
    $stats['pending_requests'] = $stmtPending->fetchColumn();

    // --- 2. Reservation Time-Series ---
    $stats['reservations_this_week'] = $conn->query("SELECT COUNT(r.reservation_id) FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE c.barangay_id = $barangayId AND r.reservation_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['reservations_this_month'] = $conn->query("SELECT COUNT(r.reservation_id) FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE c.barangay_id = $barangayId AND MONTH(r.reservation_date) = MONTH(CURDATE()) AND YEAR(r.reservation_date) = YEAR(CURDATE())")->fetchColumn();

    // --- 3. Payment Totals (Fixed at 500 per approved/paid reservation) ---
    $paid_today = $conn->query("SELECT COUNT(r.reservation_id) FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE c.barangay_id = $barangayId AND r.payment_status = 'paid' AND DATE(r.created_at) = CURDATE()")->fetchColumn();
    $paid_this_week = $conn->query("SELECT COUNT(r.reservation_id) FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE c.barangay_id = $barangayId AND r.payment_status = 'paid' AND r.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    $paid_this_month = $conn->query("SELECT COUNT(r.reservation_id) FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE c.barangay_id = $barangayId AND r.payment_status = 'paid' AND MONTH(r.created_at) = MONTH(CURDATE()) AND YEAR(r.created_at) = YEAR(CURDATE())")->fetchColumn();

    $stats['payment_today'] = (int)$paid_today * $fee;
    $stats['payment_this_week'] = (int)$paid_this_week * $fee;
    $stats['payment_this_month'] = (int)$paid_this_month * $fee;

    echo json_encode([
        'success' => true,
        'data' => array_map('intval', $stats) // Ensure all outputs are integers
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
}
