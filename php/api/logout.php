<?php
// Path: brgy_app/php/api/logout.php
session_start();
session_unset();
session_destroy();
header("Location: /brgy_app/public/auth/login.html");
exit();
?>