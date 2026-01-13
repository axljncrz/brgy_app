<?php
// Path: brgy_app/php/api/super_admin/verification_actions.php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'pending_list') {
    // --- Get list of pending barangays ---
    $stmt = $conn->query("SELECT barangay_id, barangay_name, captain_name, email, proof_document, created_at FROM barangays WHERE is_verified = 0 ORDER BY created_at ASC");
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $pending]);

} elseif ($action === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Verify a barangay ---
    $barangayId = (int)($_POST['barangay_id'] ?? 0);

    if (!$barangayId) {
        echo json_encode(['success' => false, 'message' => 'Missing Barangay ID.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE barangays SET is_verified = 1 WHERE barangay_id = ? AND is_verified = 0");
    $stmt->execute([$barangayId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Barangay verified successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Barangay not found or already verified.']);
    }
}
?>