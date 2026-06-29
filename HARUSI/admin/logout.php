<?php
// admin/logout.php
session_start();

// Futa session zote
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Mrudishe kwenye login
header("Location: login.php");
exit;