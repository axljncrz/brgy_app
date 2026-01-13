<?php
// Path: brgy_app/check_password.php

// 1. The HASH from the 'admins' table for 'admin123'
$dbHash = '$2y$10$vU8QJv.K4V5/YjVbN/kF1uXgIuYkE1Vp0uJ.L.T8U2KqN0t2wN0e';

// 2. The plaintext password we expect to match the hash
$plaintextPassword = 'admin123';

// 3. Perform the verification
if (password_verify($plaintextPassword, $dbHash)) {
    echo "<h1>SUCCESS: The password '$plaintextPassword' matches the hash.</h1>";
    echo "<p>This confirms that PHP's core function is working correctly.</p>";
} else {
    echo "<h1>FAILURE: The password '$plaintextPassword' DOES NOT match the hash.</h1>";
    echo "<p>This indicates an issue with your PHP configuration (e.g., PHP version or environment) but is extremely rare.</p>";
}

// Optional: Hash the password again to ensure your PHP can hash correctly
$testHash = password_hash($plaintextPassword, PASSWORD_DEFAULT);
echo "<hr>Your current test hash for 'admin123' is: $testHash";

?>