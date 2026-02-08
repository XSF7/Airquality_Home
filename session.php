<?php
/**
 * Session Check - Include at top of protected pages
 * Usage: require_once 'check_session.php';
 * 
 * ESP32 Climate Monitor - Session Management
 */

session_start();

// Session timeout (4 hour)
define('SESSION_TIMEOUT', 14400);

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Not logged in - redirect to login
    header('Location: login.php');
    exit;
}

// Check session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    // Session expired
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

// Check IP address (optional security)
$currentIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $currentIp) {
    // IP address changed - potential session hijacking
    session_unset();
    session_destroy();
    header('Location: login.php?security=1');
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>
