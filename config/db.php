<?php
// Path: brgy_app/config/db.php

$host = "localhost";
$user = "root";
$pass = ""; 
$dbname = "brgy_reservation_v2"; 

// --- 📧 EMAIL CONFIGURATION (ADD THIS) ---
// This allows the system to send emails to ANY user on any device.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'elykkyle14@gmail.com');  // YOUR Admin Email
define('SMTP_PASS', 'fdic isij gbtg hxkf');   // YOUR 16-Char App Password
// -----------------------------------------

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB Connection Failed']);
    exit;
}
?>