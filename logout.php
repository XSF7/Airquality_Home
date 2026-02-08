<?php
/**
 * Logout Handler
 * ESP32 Climate Monitor - Secure Logout
 */

session_start();

// Clear all session variables
$_SESSION = [];

// Delete session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 14400, '/');
}

// Delete remember me cookie
if (isset($_COOKIE['esp32station'])) {
    setcookie('esp32station', '', time() - 14400, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php?logout=1');
exit;
?>
