<?php
// php/api/super_admin/login_action.php

require_once '../../../config/db.php';
require_once '../../../config/session.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        // STRICT QUERY: Verify strictly against the 'admins' table
        // This ensures NO overlap with 'users' or 'barangays' tables
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Check if admin exists AND password matches
        if ($admin && password_verify($password, $admin['password'])) {
            
            // Set Session Variables specific to Super Admin
            $_SESSION['account_id'] = $admin['admin_id'];
            $_SESSION['role'] = 'super_admin'; 
            $_SESSION['username'] = $admin['username'];

            // Log this action for security audit
            // (Assuming you have an audit_logs table - optional but recommended)
            try {
                $logStmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES ('super_admin', ?, 'Login', 'Super Admin Access Granted via Dedicated Portal')");
                $logStmt->execute([$admin['admin_id']]);
            } catch (Exception $e) {
                // Ignore logging errors to prevent login block
            }

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid Credentials']);
        }

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database Error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid Request']);
}
?>