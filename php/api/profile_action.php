<?php
// php/api/profile_action.php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['account_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = (int)$_SESSION['account_id'];
$role = $_SESSION['role'];
$method = $_SERVER['REQUEST_METHOD'];

// --- GET: Fetch Current Profile Info ---
if ($method === 'GET') {
    try {
        if ($role === 'user') {
            $stmt = $conn->prepare("SELECT first_name, last_name, email, contact_number FROM users WHERE user_id = ?");
        } elseif ($role === 'barangay') {
            $stmt = $conn->prepare("SELECT barangay_name, captain_name, email, contact_number FROM barangays WHERE barangay_id = ?");
        } elseif ($role === 'super_admin') {
            $stmt = $conn->prepare("SELECT username, email FROM admins WHERE admin_id = ?");
        }
        
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Fetch error']);
    }
}

// --- POST: Update Profile or Password ---
elseif ($method === 'POST') {
    $action = $_POST['action'] ?? 'update_info';

    try {
        // 1. Update Basic Info
        if ($action === 'update_info') {
            // Sanitize & Validate Email
            $email = trim($_POST['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
                exit;
            }

            $contact = $_POST['contact_number'] ?? null; 

            if ($role === 'user') {
                $fname = htmlspecialchars(trim($_POST['first_name']), ENT_QUOTES, 'UTF-8');
                $lname = htmlspecialchars(trim($_POST['last_name']), ENT_QUOTES, 'UTF-8');
                
                if (strlen($fname) > 100 || strlen($lname) > 100) {
                    echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters.']);
                    exit;
                }

                $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, contact_number=? WHERE user_id=?");
                $stmt->execute([$fname, $lname, $email, $contact, $id]);
            } 
            elseif ($role === 'barangay') {
                $bname = htmlspecialchars(trim($_POST['barangay_name']), ENT_QUOTES, 'UTF-8');
                $cname = htmlspecialchars(trim($_POST['captain_name']), ENT_QUOTES, 'UTF-8');
                
                if (strlen($bname) > 100 || strlen($cname) > 100) {
                    echo json_encode(['success' => false, 'message' => 'Names cannot exceed 100 characters.']);
                    exit;
                }

                $stmt = $conn->prepare("UPDATE barangays SET barangay_name=?, captain_name=?, email=?, contact_number=? WHERE barangay_id=?");
                $stmt->execute([$bname, $cname, $email, $contact, $id]);
            }
            elseif ($role === 'super_admin') {
                // Validate Super Admin Username
                $username = htmlspecialchars(trim($_POST['username']), ENT_QUOTES, 'UTF-8');
                
                if (strlen($username) > 100) {
                    echo json_encode(['success' => false, 'message' => 'Username cannot exceed 100 characters.']);
                    exit;
                }

                $stmt = $conn->prepare("UPDATE admins SET username=?, email=? WHERE admin_id=?");
                $stmt->execute([$username, $email, $id]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
        }

        // 2. Change Password
        elseif ($action === 'change_password') {
            $newPass = $_POST['new_password'];
            $confirmPass = $_POST['confirm_password'];
            $passLen = strlen($newPass);

            // Validation: 8-12 Characters
            if ($passLen < 8 || $passLen > 12) {
                echo json_encode(['success' => false, 'message' => 'Password must be between 8 and 12 characters.']);
                exit;
            }
            if ($newPass !== $confirmPass) {
                echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
                exit;
            }

            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            
            if ($role === 'user') {
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
            } elseif ($role === 'barangay') {
                $stmt = $conn->prepare("UPDATE barangays SET password=? WHERE barangay_id=?");
            } elseif ($role === 'super_admin') {
                $stmt = $conn->prepare("UPDATE admins SET password=? WHERE admin_id=?");
            }
            
            $stmt->execute([$hash, $id]);
            echo json_encode(['success' => true, 'message' => 'Password changed successfully.']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Update failed. Email or Username might already be taken.']);
    }
}
?>