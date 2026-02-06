<?php
// php/api/super_admin/create_barangay.php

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
    $name = htmlspecialchars(trim($_POST['barangay_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $capt = htmlspecialchars(trim($_POST['captain_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 2. Validate Required Fields
    if (empty($name) || empty($capt) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    // 3. GUIDELINE: Email Format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit;
    }

    // 4. GUIDELINE: Password Length (8-12 chars)
    $passLen = strlen($password);
    if ($passLen < 8 || $passLen > 12) {
        echo json_encode(['success' => false, 'message' => 'Password must be between 8 and 12 characters.']);
        exit;
    }

    // 5. GUIDELINE: Name Length (Max 100)
    if (strlen($name) > 100 || strlen($capt) > 100) {
        echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters.']);
        exit;
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT barangay_id FROM barangays WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered!']);
        exit;
    }

    // Handle File Upload
    $proofPath = null;
    if (isset($_FILES['brgy_proof']) && $_FILES['brgy_proof']['error'] === 0) {
        $uploadDir = '../../../uploads/';
        $fileName = 'proof_' . time() . '.jpg';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        move_uploaded_file($_FILES['brgy_proof']['tmp_name'], $uploadDir . $fileName);
        $proofPath = $fileName;
    }

    $passHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        // Insert with is_verified = 1 (Auto-Verified)
        $sql = "INSERT INTO barangays (barangay_name, captain_name, email, password, proof_document, is_verified, account_status) 
                VALUES (?, ?, ?, ?, ?, 1, 'active')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $capt, $email, $passHash, $proofPath]);
        
        // Log Action
        $logStmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES ('super_admin', ?, 'Barangay Created', ?)");
        $logStmt->execute([$_SESSION['account_id'], "Created Barangay: $name"]);

        echo json_encode(['success' => true, 'message' => 'New Barangay Admin Added Successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
    }
}
?>