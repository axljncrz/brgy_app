<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'barangay') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}
$barangayId = (int)$_SESSION['account_id'];

// 2. CAPTURE DATA
$isJson = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

if ($isJson) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $resId  = (int)($input['reservation_id'] ?? 0);
    $reason = trim($input['rejection_reason'] ?? '');
    // JSON logic uses 'status' sometimes
    if(isset($input['status']) && $input['status'] === 'approved') $action = 'approve';
    if(isset($input['status']) && $input['status'] === 'rejected') $action = 'reject';
} else {
    // FormData Logic
    $action = $_POST['action'] ?? '';
    $resId  = (int)($_POST['reservation_id'] ?? 0);
    $reason = trim($_POST['rejection_reason'] ?? '');
    $status = $_POST['status'] ?? '';
    // Fix: Map status to action for FormData requests
    if($status === 'approved') $action = 'approve';
    if($status === 'rejected') $action = 'reject';
}

function logAction($conn, $role, $id, $type, $details) {
    try {
        $stmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$role, $id, $type, $details]);
    } catch (Exception $e) {}
}

try {
    // A. PROCESS REFUND
    if ($action === 'process_refund') {
        if (!empty($_FILES['refund_proof']['name'])) {
            $target_dir = __DIR__ . '/../../../uploads/refunds/';
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $filename = time() . '_' . basename($_FILES['refund_proof']['name']);
            if (move_uploaded_file($_FILES['refund_proof']['tmp_name'], $target_dir . $filename)) {
                $stmt = $conn->prepare("UPDATE reservations SET payment_status = 'refunded', refund_proof = ? WHERE reservation_id = ?");
                $stmt->execute(['uploads/refunds/' . $filename, $resId]);
                logAction($conn, 'barangay', $barangayId, 'Refund Processed', "Refunded #$resId");
                echo json_encode(['success' => true, 'message' => 'Refund processed.']);
            } else { echo json_encode(['success' => false, 'message' => 'Upload failed.']); }
        } else { echo json_encode(['success' => false, 'message' => 'File required.']); }
        exit;
    }

    // B. APPROVE / REJECT
    if (in_array($action, ['approve', 'reject'])) {
        $stmt = $conn->prepare("SELECT r.*, c.barangay_id FROM reservations r JOIN courts c ON r.court_id = c.court_id WHERE r.reservation_id = ?");
        $stmt->execute([$resId]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['barangay_id'] !== $barangayId) { echo json_encode(['success' => false, 'message' => 'Access Denied or Not Found.']); exit; }

        if ($action === 'approve') {
            $u = $conn->prepare("UPDATE reservations SET status = 'approved', payment_status = 'unpaid', rejection_reason = NULL WHERE reservation_id = ?");
            $u->execute([$resId]);
            logAction($conn, 'barangay', $barangayId, 'Approved', "Approved #$resId");
            echo json_encode(['success' => true, 'message' => 'Approved.']);
        } else {
            if(!$reason) { echo json_encode(['success' => false, 'message' => 'Reason required.']); exit; }
            $u = $conn->prepare("UPDATE reservations SET status = 'rejected', rejection_reason = ? WHERE reservation_id = ?");
            $u->execute([$reason, $resId]);
            logAction($conn, 'barangay', $barangayId, 'Rejected', "Rejected #$resId");
            echo json_encode(['success' => true, 'message' => 'Rejected.']);
        }
        exit;
    }

    // C. ADMIN CANCEL
    if ($action === 'admin_cancel') {
        $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ?");
        $stmt->execute([$resId]);
        logAction($conn, 'barangay', $barangayId, 'Admin Cancel', "Cancelled #$resId");
        echo json_encode(['success' => true, 'message' => 'Cancelled.']);
        exit;
    }

    // D. ADMIN FORCE REFUND
    if ($action === 'admin_cancel_refund') {
        if (!empty($_FILES['refund_proof']['name'])) {
            $target_dir = __DIR__ . '/../../../uploads/refunds/';
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $filename = time() . '_FORCE_' . basename($_FILES['refund_proof']['name']);
            if (move_uploaded_file($_FILES['refund_proof']['tmp_name'], $target_dir . $filename)) {
                $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled', payment_status = 'refunded', refund_proof = ? WHERE reservation_id = ?");
                $stmt->execute(['uploads/refunds/' . $filename, $resId]);
                logAction($conn, 'barangay', $barangayId, 'Force Refund', "Cancelled & Refunded #$resId");
                echo json_encode(['success' => true, 'message' => 'Cancelled and Refunded.']);
            } else { echo json_encode(['success' => false, 'message' => 'Upload failed.']); }
        } else { echo json_encode(['success' => false, 'message' => 'Proof required.']); }
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action parameters.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>