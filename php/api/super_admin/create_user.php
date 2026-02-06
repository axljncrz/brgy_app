<?php
// php/api/super_admin/create_user.php

require_once '../../../config/db.php';
require_once '../../../config/session.php';

header('Content-Type: application/json');

// Security: Only Super Admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize Inputs
    $fname = htmlspecialchars(trim($_POST['first_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $lname = htmlspecialchars(trim($_POST['last_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 2. Validate Required Fields
    if (empty($fname) || empty($lname) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    // 3. VALIDATION: Email Format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit;
    }

    // 4. VALIDATION: Password Length (8-12 characters)
    $passLen = strlen($password);
    if ($passLen < 8 || $passLen > 12) {
        echo json_encode(['success' => false, 'message' => 'Password must be between 8 and 12 characters.']);
        exit;
    }

    // 5. VALIDATION: Name Length (Max 100)
    if (strlen($fname) > 100 || strlen($lname) > 100) {
        echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters.']);
        exit;
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists.']);
        exit;
    }

    // Hash Password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO users (first_name, last_name, email, password, account_status) VALUES (?, ?, ?, ?, 'active')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$fname, $lname, $email, $hashed]);
        
        // Log Action
        $logStmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES ('super_admin', ?, 'User Created', ?)");
        $logStmt->execute([$_SESSION['account_id'], "Created User Account: $email"]);

        echo json_encode(['success' => true, 'message' => 'User created successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
    }
}
?>