<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

date_default_timezone_set('Asia/Manila');

// 1. Security Check
if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$userId = (int)$_SESSION['account_id'];

// 2. CAPTURE ACTION (Fix for "All fields required" bug)
// We check $_REQUEST so it works even if the URL parameter is missed but Body has it
$action = $_REQUEST['action'] ?? 'create'; 

// --- HELPER: Log User Actions ---
function logUserAction($conn, $uid, $type, $details) {
    try {
        $stmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES ('user', ?, ?, ?)");
        $stmt->execute([$uid, $type, $details]);
    } catch (Exception $e) {}
}

try {
    // ==========================================
    // ACTION: CREATE RESERVATION
    // ==========================================
    if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $courtId = (int)($_POST['court_id'] ?? 0);
        $date = $_POST['reserve_date'] ?? $_POST['reservation_date'] ?? ''; 
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $purpose = trim($_POST['purpose'] ?? '');

        if (!$courtId || !$date || !$startTime || !$endTime || $purpose === '') {
            echo json_encode(['success' => false, 'message' => 'All fields, including purpose, are required.']);
            exit;
        }

        // Validate Date (No Past)
        $currentDate = date('Y-m-d');
        $currentTime = date('H:i:s');
        if ($date < $currentDate) { 
            echo json_encode(['success' => false, 'message' => 'Cannot reserve past date.']); 
            exit; 
        }
        if ($date === $currentDate && $startTime < $currentTime) { 
            echo json_encode(['success' => false, 'message' => 'Time already passed.']); 
            exit; 
        }

        // Check Conflicts
        $chk = $conn->prepare("SELECT COUNT(*) FROM reservations 
            WHERE court_id = :cid AND reservation_date = :rdate AND status IN ('pending', 'approved') 
            AND NOT (end_time <= :start OR start_time >= :end)");
        $chk->execute([
            ':cid' => $courtId, 
            ':rdate' => $date, 
            ':start' => $startTime, 
            ':end' => $endTime
        ]);
        
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Timeslot occupied.']);
            exit;
        }

        // Insert
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, court_id, reservation_date, start_time, end_time, status, purpose, payment_status) VALUES (?, ?, ?, ?, ?, 'pending', ?, 'pending')");
        $stmt->execute([$userId, $courtId, $date, $startTime, $endTime, $purpose]);
        
        logUserAction($conn, $userId, 'Reservation Created', "Court ID: $courtId for $date");
        echo json_encode(['success' => true, 'message' => 'Reservation submitted successfully!']);

    } 
    
    // ==========================================
    // ACTION: CANCEL RESERVATION
    // ==========================================
    elseif ($action === 'cancel' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $resId = (int)($_POST['reservation_id'] ?? 0);

        if (!$resId) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            exit;
        }
        
        // Allow cancel if Pending OR Approved
        $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND user_id = ? AND status IN ('pending', 'approved')");
        $stmt->execute([$resId, $userId]);
        
        if ($stmt->rowCount() > 0) {
            logUserAction($conn, $userId, 'Reservation Cancelled', "Cancelled #$resId");
            echo json_encode(['success' => true, 'message' => 'Reservation cancelled.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cannot cancel (Already done or past date).']);
        }

    } 
    
    // ==========================================
    // ACTION: SET PAID (Simulated)
    // ==========================================
    elseif ($action === 'set_paid' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        
        $stmt = $conn->prepare("UPDATE reservations SET payment_status = 'paid' WHERE reservation_id = ? AND user_id = ? AND status = 'approved' AND payment_status = 'unpaid'");
        $stmt->execute([$resId, $userId]);
        
        if ($stmt->rowCount() > 0) {
            logUserAction($conn, $userId, 'Payment Made', "Paid #$resId");
            echo json_encode(['success' => true, 'message' => 'Payment recorded!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment failed.']);
        }

    } 
    
    // ==========================================
    // ACTION: REQUEST REFUND
    // ==========================================
    elseif ($action === 'request_refund' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        
        // Only if Paid AND (Rejected OR Cancelled)
        $stmt = $conn->prepare("UPDATE reservations SET payment_status = 'refund_requested' 
                                WHERE reservation_id = ? AND user_id = ? 
                                AND payment_status = 'paid' 
                                AND (status = 'rejected' OR status = 'cancelled')");
        $stmt->execute([$resId, $userId]);

        if ($stmt->rowCount() > 0) {
            logUserAction($conn, $userId, 'Refund Requested', "Requested refund #$resId");
            echo json_encode(['success' => true, 'message' => 'Refund requested.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not eligible for refund.']);
        }

    } 
    
    // ==========================================
    // ACTION: FETCH HISTORY
    // ==========================================
    elseif ($action === 'user_history' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $sql = "SELECT r.reservation_id, r.reservation_date, r.start_time, r.end_time, r.status, r.rejection_reason, r.payment_status, c.court_name
                FROM reservations r
                JOIN courts c ON r.court_id = c.court_id
                WHERE r.user_id = :uid
                ORDER BY r.reservation_date DESC, r.start_time DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>