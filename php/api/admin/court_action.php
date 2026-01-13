<?php
// Path: brgy_app/php/api/admin/court_action.php

require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

// 1. Security Check
// NOTE: Make sure 'barangay' matches the role string in your database (e.g. might be 'admin')
if (empty($_SESSION['account_id']) || $_SESSION['role'] !== 'barangay') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access']);
    exit;
}

$barangayId = (int)$_SESSION['account_id'];
// Capture 'action' from either GET or POST
$action = $_REQUEST['action'] ?? '';

// --- HELPER: Log Admin Actions ---
function logAction($conn, $role, $id, $type, $details) {
    try {
        $stmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$role, $id, $type, $details]);
    } catch (Exception $e) {
        // Continue even if logging fails
    }
}

// ======================================================
// POST REQUESTS (Add, Update, Delete)
// ======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- Helper: Image Uploader ---
    $uploadImage = function($file, $currentImageName = null) {
        // If no file uploaded or error occurred, return the old name (or null)
        if (!isset($file) || $file['error'] !== 0) {
            return $currentImageName;
        }

        $uploadDir = __DIR__ . '/../../../uploads/courts/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newImageName = time() . "_" . bin2hex(random_bytes(5)) . "." . $ext;
        $targetPath = $uploadDir . $newImageName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            // If upload success, delete the old image to save space
            if ($currentImageName && file_exists($uploadDir . $currentImageName)) {
                @unlink($uploadDir . $currentImageName);
            }
            return $newImageName;
        }
        throw new Exception("Failed to move uploaded file.");
    };

    try {
        // --- 1. ADD COURT ---
        if ($action === 'add') {
            $name = $_POST['court_name'] ?? '';
            $desc = $_POST['description'] ?? '';

            if (!$name || !$desc) {
                echo json_encode(['success' => false, 'message' => 'Missing name or description.']);
                exit;
            }

            // Upload Image (optional or required logic here)
            $imageName = $uploadImage($_FILES['court_image'] ?? null);
            
            $stmt = $conn->prepare("INSERT INTO courts (barangay_id, court_name, description, court_image) VALUES (?, ?, ?, ?)");
            $stmt->execute([$barangayId, $name, $desc, $imageName]);
            
            logAction($conn, 'barangay', $barangayId, 'Court Added', "Added new court: $name");
            
            echo json_encode(['success' => true, 'message' => 'Court added successfully!']);
        } 
        
        // --- 2. UPDATE COURT ---
        elseif ($action === 'update') {
            $courtId = (int)($_POST['court_id'] ?? 0);
            $name = $_POST['court_name'] ?? '';
            $desc = $_POST['description'] ?? '';
            
            if (!$courtId || !$name || !$desc) {
                echo json_encode(['success' => false, 'message' => 'Missing ID, name, or description.']);
                exit;
            }

            // Verify ownership first
            $stmt = $conn->prepare("SELECT court_image FROM courts WHERE court_id = :cid AND barangay_id = :bid");
            $stmt->execute([':cid' => $courtId, ':bid' => $barangayId]);
            $currentCourt = $stmt->fetch();
            
            if (!$currentCourt) {
                echo json_encode(['success' => false, 'message' => 'Court not found or unauthorized.']);
                exit;
            }

            // Handle Image Update (Replaces old if new one is sent)
            $imageName = $uploadImage($_FILES['court_image'] ?? null, $currentCourt['court_image']);

            $sql = "UPDATE courts SET court_name = ?, description = ?, court_image = ? WHERE court_id = ? AND barangay_id = ?";
            $updateStmt = $conn->prepare($sql);
            $updateStmt->execute([$name, $desc, $imageName, $courtId, $barangayId]);
            
            logAction($conn, 'barangay', $barangayId, 'Court Updated', "Updated details for court ID: $courtId");

            echo json_encode(['success' => true, 'message' => 'Court updated successfully!']);
        }
        
        // --- 3. DELETE COURT ---
        elseif ($action === 'delete') {
            $courtId = (int)($_POST['court_id'] ?? 0);

            if (!$courtId) {
                echo json_encode(['success' => false, 'message' => 'Missing court ID.']);
                exit;
            }

            // Verify ownership and get image for deletion
            $stmt = $conn->prepare("SELECT court_image FROM courts WHERE court_id = :cid AND barangay_id = :bid");
            $stmt->execute([':cid' => $courtId, ':bid' => $barangayId]);
            $row = $stmt->fetch();
            
            if (!$row) {
                 echo json_encode(['success' => false, 'message' => 'Court not found or unauthorized.']);
                 exit;
            }

            // Delete from DB
            $del = $conn->prepare("DELETE FROM courts WHERE court_id = :cid AND barangay_id = :bid");
            $del->execute([':cid' => $courtId, ':bid' => $barangayId]);

            // Delete Image File
            if (!empty($row['court_image'])) {
                $path = __DIR__ . '/../../../uploads/courts/' . $row['court_image'];
                if (file_exists($path)) @unlink($path);
            }
            
            logAction($conn, 'barangay', $barangayId, 'Court Deleted', "Deleted court ID: $courtId");

            echo json_encode(['success' => true, 'message' => 'Court deleted successfully!']);
        }
        
        else {
             echo json_encode(['success' => false, 'message' => 'Invalid court action.']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }

} 

// ======================================================
// GET REQUESTS (Fetch Details for Editing)
// ======================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_details') {
    
    $courtId = (int)($_GET['court_id'] ?? 0);

    if (!$courtId) {
        echo json_encode(['success' => false, 'message' => 'Missing court ID.']);
        exit;
    }
    
    // Ensure admin only fetches their own court
    $stmt = $conn->prepare("SELECT court_id, court_name, description, court_image FROM courts WHERE court_id = :cid AND barangay_id = :bid");
    $stmt->execute([':cid' => $courtId, ':bid' => $barangayId]);
    $court = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($court) {
        echo json_encode(['success' => true, 'data' => $court]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Court not found or unauthorized.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method or action.']);
}
?>