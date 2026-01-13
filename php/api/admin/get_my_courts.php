<?php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

// Allow fetching a specific court if ID is provided
$court_id = isset($_GET['court_id']) ? $_GET['court_id'] : null;

try {
    if ($court_id) {
        // Fetch SINGLE court for editing
        $stmt = $conn->prepare("SELECT * FROM courts WHERE court_id = ?");
        $stmt->execute([$court_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Court not found']);
        }
    } else {
        // Fetch ALL courts for the list (Existing logic)
        // Assuming admin can see all courts (or filter by admin_id if needed)
        $stmt = $conn->prepare("SELECT * FROM courts ORDER BY created_at DESC");
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>