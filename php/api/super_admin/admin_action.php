<?php
// Path: brgy_app/php/api/super_admin/admin_action.php
require_once __DIR__ . '/../../../config/session.php';
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_REQUEST['action'] ?? ''; // Changed to $_REQUEST to handle both GET and POST
$adminId = $_SESSION['account_id'];

// Helper function to record audit logs
function logAction($conn, $role, $id, $type, $details) {
    $stmt = $conn->prepare("INSERT INTO audit_logs (actor_role, actor_id, action_type, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$role, $id, $type, $details]);
}

try {
    // --- 1. MASTER ACCOUNT MANAGEMENT (NEW) ---
    // Fetches ALL accounts (Active, Banned, Suspended, Archived)
    if ($action === 'fetch_all_accounts') {
        $type = $_POST['type'] ?? 'users';
        
        if ($type === 'users') {
            $sql = "SELECT user_id as id, first_name, last_name, email, account_status FROM users";
        } else {
            $sql = "SELECT barangay_id as id, barangay_name, captain_name, email, account_status FROM barangays";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // --- 2. UPDATE PROFILE INFO (NEW) ---
    // Allows Super Admin to fix typos in names/emails
    elseif ($action === 'update_account_info') {
        $type = $_POST['type'];
        $id = $_POST['id'];
        $email = $_POST['email'];
        
        if ($type === 'users') {
            $fname = $_POST['first_name'];
            $lname = $_POST['last_name'];
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=? WHERE user_id=?");
            $stmt->execute([$fname, $lname, $email, $id]);
            logAction($conn, 'super_admin', $adminId, 'Update User Info', "Updated info for User #$id");
        } else {
            $bname = $_POST['barangay_name'];
            $cname = $_POST['captain_name'];
            $stmt = $conn->prepare("UPDATE barangays SET barangay_name=?, captain_name=?, email=? WHERE barangay_id=?");
            $stmt->execute([$bname, $cname, $email, $id]);
            logAction($conn, 'super_admin', $adminId, 'Update Barangay Info', "Updated info for Barangay #$id");
        }
        echo json_encode(['success' => true, 'message' => 'Account updated successfully.']);
    }

    // --- 3. TOGGLE STATUS (Enhanced with Archive/Restore) ---
    elseif ($action === 'toggle_status') {
        $type = $_POST['type']; // 'users' or 'barangays'
        $id = $_POST['id'];
        $status = $_POST['status']; // 'active', 'banned', 'suspended', 'archived'
        
        $table = ($type === 'users') ? 'users' : 'barangays';
        $pk = ($type === 'users') ? 'user_id' : 'barangay_id';
        
        $stmt = $conn->prepare("UPDATE $table SET account_status = ? WHERE $pk = ?");
        $stmt->execute([$status, $id]);
        
        logAction($conn, 'super_admin', $adminId, 'Status Change', "Set $type #$id status to $status");
        echo json_encode(['success' => true, 'message' => "Status updated to $status"]);
    }

    // --- 4. EXISTING GETTERS (Kept for Dashboard compatibility) ---
    elseif ($action === 'get_users') {
        // Only fetch non-archived for the main list
        $stmt = $conn->query("SELECT user_id, first_name, last_name, email, contact_number, account_status, created_at FROM users WHERE account_status != 'archived' ORDER BY created_at DESC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } 
    elseif ($action === 'get_verified_barangays') {
        $stmt = $conn->query("SELECT barangay_id, barangay_name, captain_name, email, account_status, created_at FROM barangays WHERE is_verified = 1 AND account_status != 'archived' ORDER BY barangay_name ASC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // --- 5. GLOBAL TRANSACTIONS ---
    elseif ($action === 'get_all_transactions') {
        $sql = "SELECT r.reservation_id, r.created_at, r.payment_status,
                       u.first_name, u.last_name, 
                       b.barangay_name, 
                       c.court_name
                FROM reservations r
                JOIN users u ON r.user_id = u.user_id
                JOIN courts c ON r.court_id = c.court_id
                JOIN barangays b ON c.barangay_id = b.barangay_id
                WHERE r.payment_status = 'paid'
                ORDER BY r.created_at DESC";
        $stmt = $conn->query($sql);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // --- 6. AUDIT LOGS ---
    elseif ($action === 'get_logs') {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $role = isset($_GET['role']) ? trim($_GET['role']) : '';
        
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $whereSQL = "WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $whereSQL .= " AND (details LIKE ? OR action_type LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($role !== '' && $role !== 'all') {
            $whereSQL .= " AND actor_role = ?";
            $params[] = $role;
        }

        $countStmt = $conn->prepare("SELECT COUNT(*) FROM audit_logs $whereSQL");
        $countStmt->execute($params);
        $totalRecords = $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $limit);

        $sql = "SELECT * FROM audit_logs $whereSQL ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true, 
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords
            ]
        ]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
}
?>