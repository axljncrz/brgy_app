<?php
// Path: brgy_app/php/api/request_reset_auto.php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

// Adjust paths to where you put PHPMailer
require __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../libs/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    // 1. Check if the user exists (User or Barangay)
    $userCheck = $conn->prepare("SELECT email FROM users WHERE email = ? UNION SELECT email FROM barangays WHERE email = ?");
    $userCheck->execute([$email, $email]);
    
    if ($userCheck->rowCount() == 0) {
        echo json_encode(['success' => true, 'message' => 'If this email is registered, a reset link has been sent.']);
        exit;
    }

    // 2. Generate and Save Token
    $token = bin2hex(random_bytes(32)); 
    $stmt = $conn->prepare("REPLACE INTO password_reset_tokens (email, token, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$email, $token]);

    // 3. Send Email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST; // Uses the constant from db.php
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER; // Uses the constant from db.php
        $mail->Password   = SMTP_PASS; // Uses the constant from db.php
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom(SMTP_USER, 'Barangay System Admin');
        $mail->addAddress($email); // Sends to whoever requested the reset

        $resetLink = "http://localhost/brgy_app/public/auth/reset_password_page.html?token=" . $token;
        
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request';
        $mail->Body    = "
            <h3>Password Reset Request</h3>
            <p>Click the link below to set a new password:</p>
            <p><a href='$resetLink'>$resetLink</a></p>
            <p>This link expires in 1 hour.</p>
        ";

        $mail->send();
        echo json_encode(['success' => true, 'message' => 'Reset link sent to your email.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
    }
}
?>