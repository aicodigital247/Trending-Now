<?php
/**
 * Logout Controller
 * Destroys current HTTP Session parameters securely
 */
require_once __DIR__ . '/config.php';

// Unset all session variables
$_SESSION = array();

// If session cookie is defined, scrap it
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect back to landing Login gateway
header("Location: login.html");
exit;
?>
