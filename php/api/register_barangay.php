<?php
// php/api/register_barangay.php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize Inputs
    $brgyName = htmlspecialchars(trim($_POST['barangay_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $captain  = htmlspecialchars(trim($_POST['captain_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 2. Validate Required Fields
    if (empty($brgyName) || empty($captain) || empty($email) || empty($password)) {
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
    if (strlen($brgyName) > 100 || strlen($captain) > 100) {
        echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters.']);
        exit;
    }

    // Check Duplicate Email
    $stmt = $conn->prepare("SELECT barangay_id FROM barangays WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered.']);
        exit;
    }

    // Handle Proof Upload
    $proofName = null;
    if (isset($_FILES['brgy_proof']) && $_FILES['brgy_proof']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['brgy_proof']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $proofName = "proof_" . time() . "." . $ext;
            $target = __DIR__ . '/../../uploads/' . $proofName;
            
            // Create folder if missing
            if (!is_dir(__DIR__ . '/../../uploads/')) mkdir(__DIR__ . '/../../uploads/', 0777, true);
            
            move_uploaded_file($_FILES['brgy_proof']['tmp_name'], $target);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, PDF']);
            exit;
        }
    }

    // Hash Password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    try {
        // Insert (is_verified = 0 by default)
        $stmt = $conn->prepare("INSERT INTO barangays (barangay_name, captain_name, email, password, proof_document, is_verified) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->execute([$brgyName, $captain, $email, $hashed, $proofName]);
        echo json_encode(['success' => true, 'message' => 'Registration successful! Please wait for verification.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error occurred.']);
    }
}
?>