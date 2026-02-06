<?php
// Path: brgy_app/config/session.php

if (session_status() === PHP_SESSION_NONE) {
    // --- SECURITY UPGRADE: Secure Session Cookies ---
    // This MUST be set before session_start()
    session_set_cookie_params([
        'lifetime' => 0,            // Session lasts until browser closes
        'path' => '/',              // Cookie available for entire site
        'domain' => '',             // Default to current domain
        'secure' => false,          // IMPORTANT: Set to TRUE if you are live on HTTPS. False for localhost.
        'httponly' => true,         // <--- REQUIRED: Prevents JavaScript (XSS) from stealing cookies
        'samesite' => 'Strict'      // Prevents CSRF attacks
    ]);

    ob_start();
    session_start();
}

// Set JSON header for all API responses automatically
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
?>