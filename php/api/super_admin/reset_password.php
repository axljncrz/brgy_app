<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

// 1. Security Check: Only Super Admin can do this
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int)($_POST['id'] ?? 0);
    $type = $_POST['type'] ?? ''; // 'user' or 'barangay'

    if (!$targetId || !in_array($type, ['user', 'barangay'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit;
    }

    // 2. Generate a Temporary Password
    // For simplicity, we set a standard temporary password.
    // In a real app, you might generate a random string.
    $tempPassword = "ChangeMe123!";
    $newHash = password_hash($tempPassword, PASSWORD_DEFAULT);

    try {
        if ($type === 'user') {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE barangays SET password = ? WHERE barangay_id = ?");
        }

        $stmt->execute([$newHash, $targetId]);

        // 3. Log this action for security
        $adminId = $_SESSION['account_id'];
        $logDetails = "Forced password reset for $type ID: $targetId";
        $logStmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES ('super_admin', ?, 'Password Reset', ?)");
        $logStmt->execute([$adminId, $logDetails]);

        echo json_encode([
            'success' => true, 
            'message' => 'Password reset successful.',
            'temp_pass' => $tempPassword // Send back so Admin can tell the user
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
    }
}
?>