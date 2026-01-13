<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$brgyName = $_POST['barangay_name'] ?? '';
$captain = $_POST['captain_name'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Handle Proof Upload (Filesystem method)
$proofName = null;
if (isset($_FILES['brgy_proof']) && $_FILES['brgy_proof']['error'] === 0) {
    $ext = pathinfo($_FILES['brgy_proof']['name'], PATHINFO_EXTENSION);
    $proofName = "proof_" . time() . "." . $ext;
    move_uploaded_file($_FILES['brgy_proof']['tmp_name'], __DIR__ . '/../../uploads/' . $proofName);
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare("INSERT INTO barangays (barangay_name, captain_name, email, password, proof_document) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$brgyName, $captain, $email, $hashed, $proofName]);
    echo json_encode(['success' => true, 'message' => 'Barangay registered! Wait for verification.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Email already exists or error occurred']);
}
?>