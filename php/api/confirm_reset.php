<?php
// Path: brgy_app/php/api/confirm_reset.php
require_once __DIR__ . '/../../config/db.php';

$token = $_POST['token'] ?? '';
$newPass = $_POST['password'] ?? '';

if (!$token || !$newPass) {
    echo json_encode(['success' => false, 'message' => 'Missing token or password.']);
    exit;
}

// 1. Check if Token is Valid (and not older than 1 hour)
$stmt = $conn->prepare("SELECT email FROM password_reset_tokens WHERE token = ? AND created_at >= NOW() - INTERVAL 1 HOUR");
$stmt->execute([$token]);
$email = $stmt->fetchColumn();

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired link. Please request a new one.']);
    exit;
}

// 2. Update Password (Try User first, then Barangay)
$hash = password_hash($newPass, PASSWORD_DEFAULT);

// Update Users Table
$u = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$u->execute([$hash, $email]);

// If no user updated, try Barangays Table
if ($u->rowCount() == 0) {
    $b = $conn->prepare("UPDATE barangays SET password = ? WHERE email = ?");
    $b->execute([$hash, $email]);
}

// 3. Delete Token (So link cannot be used again)
$del = $conn->prepare("DELETE FROM password_reset_tokens WHERE email = ?");
$del->execute([$email]);

echo json_encode(['success' => true, 'message' => 'Password has been reset! You can now login.']);
?>