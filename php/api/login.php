<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;

$usernameOrEmail = $data['email'] ?? ''; 
$password = $data['password'] ?? '';

// --- HELPER: Log Login Activity ---
function logLogin($conn, $role, $id) {
    try {
        $stmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES (?, ?, 'Login', 'User logged in successfully')");
        $stmt->execute([$role, $id]);
    } catch (Exception $e) {
        // Silently fail logging if error occurs to not block login
    }
}

// 1. Check Users Table (By Email)
$stmt = $conn->prepare("SELECT user_id, password, first_name FROM users WHERE email = ?");
$stmt->execute([$usernameOrEmail]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['account_id'] = $user['user_id'];
    $_SESSION['role'] = 'user';
    $_SESSION['name'] = $user['first_name'];
    
    // Log the action
    logLogin($conn, 'user', $user['user_id']);
    
    echo json_encode(['success' => true, 'role' => 'user', 'redirect' => '/brgy_app/public/user/dashboard.html']);
    exit;
}

// 2. Check Barangay Table (By Email)
$stmt = $conn->prepare("SELECT barangay_id, password, barangay_name, is_verified FROM barangays WHERE email = ?");
$stmt->execute([$usernameOrEmail]);
$brgy = $stmt->fetch();

if ($brgy && password_verify($password, $brgy['password'])) {
    if ($brgy['is_verified'] == 0) {
        echo json_encode(['success' => false, 'message' => 'Barangay account pending approval.']);
        exit;
    }
    $_SESSION['account_id'] = $brgy['barangay_id'];
    $_SESSION['role'] = 'barangay';
    $_SESSION['name'] = $brgy['barangay_name'];

    // Log the action
    logLogin($conn, 'barangay', $brgy['barangay_id']);

    echo json_encode(['success' => true, 'role' => 'barangay', 'redirect' => '/brgy_app/public/admin/dashboard.html']);
    exit;
}

// 3. Check Admins Table (By Email OR Username)
$stmt = $conn->prepare("SELECT admin_id, password, username, role FROM admins WHERE email = ? OR username = ?");
$stmt->execute([$usernameOrEmail, $usernameOrEmail]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['account_id'] = $admin['admin_id'];
    $_SESSION['role'] = $admin['role'];
    $_SESSION['name'] = $admin['username']; 

    // Log the action
    logLogin($conn, 'super_admin', $admin['admin_id']);

    echo json_encode(['success' => true, 'role' => 'super_admin', 'redirect' => '/brgy_app/public/super_admin/dashboard.html']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid email/username or password.']);
?>