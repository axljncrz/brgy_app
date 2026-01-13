<?php
// Path: brgy_app/php/api/admin/get_transactions.php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'barangay') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}
$barangayId = (int)$_SESSION['account_id'];

try {
    $sql = "SELECT r.reservation_id, r.reservation_date, r.start_time, r.end_time, r.purpose, r.created_at,
                   u.first_name, u.last_name, u.email,
                   c.court_name, r.payment_status
            FROM reservations r
            JOIN users u ON r.user_id = u.user_id
            JOIN courts c ON r.court_id = c.court_id
            WHERE c.barangay_id = :bid 
              AND r.payment_status = 'paid'
            ORDER BY r.reservation_id DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([':bid' => $barangayId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $transactions = array_map(function($r) {
        return [
            'transaction_id' => $r['reservation_id'], // Using reservation ID as transaction ID
            'user_name' => $r['first_name'] . ' ' . $r['last_name'],
            'user_email' => $r['email'],
            'court_name' => $r['court_name'],
            'date' => $r['reservation_date'],
            'time_slot' => substr($r['start_time'], 0, 5) . ' - ' . substr($r['end_time'], 0, 5),
            'purpose' => $r['purpose'],
            'amount' => 'P500.00', // Fixed amount for simulation
            'paid_on' => $r['created_at'], // Using reservation creation time, ideally should be payment time
        ];
    }, $rows);

    echo json_encode(['success' => true, 'data' => $transactions]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
}
