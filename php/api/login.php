<?php
// php/api/login.php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;

$email = $data['email'] ?? ''; 
$password = $data['password'] ?? '';

// --- HELPER: Handle Failed Login (Increment & Ban) ---
function handleFailedLogin($conn, $table, $idColumn, $id) {
    // 1. Increment the counter
    $sql = "UPDATE $table SET failed_login_attempts = failed_login_attempts + 1 WHERE $idColumn = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);

    // 2. Check if it hit 3
    $check = $conn->prepare("SELECT failed_login_attempts FROM $table WHERE $idColumn = ?");
    $check->execute([$id]);
    $attempts = $check->fetchColumn();

    if ($attempts >= 3) {
        // LOCK THE ACCOUNT
        // Note: For 'users' use 'banned', for 'barangays' use 'suspended' based on your ENUMs
        $status = ($table === 'users') ? 'banned' : 'suspended';
        $update = $conn->prepare("UPDATE $table SET account_status = ? WHERE $idColumn = ?");
        $update->execute([$status, $id]);
        return "Your account has been locked due to 3 failed attempts. Contact Admin.";
    }

    $remaining = 3 - $attempts;
    return "Invalid password. You have $remaining attempt(s) left.";
}

// --- HELPER: Reset Counter on Success ---
function resetLoginAttempts($conn, $table, $idColumn, $id) {
    $stmt = $conn->prepare("UPDATE $table SET failed_login_attempts = 0 WHERE $idColumn = ?");
    $stmt->execute([$id]);
}

// ==========================================
// 1. CHECK USERS TABLE
// ==========================================
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    // Check Status First
    if ($user['account_status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Account is ' . $user['account_status'] . '. Contact Super Admin.']);
        exit;
    }

    if (password_verify($password, $user['password'])) {
        resetLoginAttempts($conn, 'users', 'user_id', $user['user_id']); // Success! Reset counter.
        $_SESSION['account_id'] = $user['user_id'];
        $_SESSION['role'] = 'user';
        $_SESSION['name'] = $user['first_name'];
        echo json_encode(['success' => true, 'role' => 'user', 'redirect' => '/brgy_app/public/user/dashboard.html']);
        exit;
    } else {
        // Failed: Increment and maybe Ban
        $msg = handleFailedLogin($conn, 'users', 'user_id', $user['user_id']);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
}

// ==========================================
// 2. CHECK BARANGAYS TABLE
// ==========================================
$stmt = $conn->prepare("SELECT * FROM barangays WHERE email = ?");
$stmt->execute([$email]);
$brgy = $stmt->fetch();

if ($brgy) {
    // Check Status First
    if ($brgy['is_verified'] == 0) {
        echo json_encode(['success' => false, 'message' => 'Account pending approval.']);
        exit;
    }
    if ($brgy['account_status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Account is ' . $brgy['account_status'] . '. Contact Super Admin.']);
        exit;
    }

    if (password_verify($password, $brgy['password'])) {
        resetLoginAttempts($conn, 'barangays', 'barangay_id', $brgy['barangay_id']); // Success! Reset counter.
        $_SESSION['account_id'] = $brgy['barangay_id'];
        $_SESSION['role'] = 'barangay';
        $_SESSION['name'] = $brgy['barangay_name'];
        echo json_encode(['success' => true, 'role' => 'barangay', 'redirect' => '/brgy_app/public/admin/dashboard.html']);
        exit;
    } else {
        // Failed: Increment and maybe Suspend
        $msg = handleFailedLogin($conn, 'barangays', 'barangay_id', $brgy['barangay_id']);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
?>