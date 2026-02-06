<?php
// php/api/register_user.php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

// 1. Sanitize Inputs (Remove HTML special chars from names for extra safety)
$firstName = htmlspecialchars(trim($_POST['first_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$lastName  = htmlspecialchars(trim($_POST['last_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$email     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';

// 2. Validate Required Fields
if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// 3. VALIDATION: Check Email Format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// 4. VALIDATION: Password Length (8-12 characters)
$passLen = strlen($password);
if ($passLen < 8 || $passLen > 12) {
    echo json_encode(['success' => false, 'message' => 'Password must be between 8 and 12 characters']);
    exit;
}

// 5. VALIDATION: Name Length (Limit to 100)
if (strlen($firstName) > 100 || strlen($lastName) > 100) {
    echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters']);
    exit;
}

// 6. Hash Password (Bcrypt)
$hashed = password_hash($password, PASSWORD_DEFAULT);

try {
    // 7. Prepared Statement (Prevents SQL Injection)
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$firstName, $lastName, $email, $hashed]);
    
    echo json_encode(['success' => true, 'message' => 'Registration successful!']);
} catch (Exception $e) {
    // Duplicate entry error usually
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
}
?>