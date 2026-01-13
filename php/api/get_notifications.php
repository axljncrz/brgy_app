<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = (int)$_SESSION['account_id'];
$role = $_SESSION['role']; // 'user' or 'barangay'

try {
    $sql = "";
    
    // Select query based on role
    if ($role === 'user') {
        $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    } elseif ($role === 'barangay') {
        $sql = "SELECT * FROM notifications WHERE barangay_id = ? ORDER BY created_at DESC";
    } else {
        echo json_encode(['success' => false, 'data' => []]);
        exit;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $data]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error']);
}
?>