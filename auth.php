<?php
/**
 * Authentication Handler
 * ESP32 Climate Monitor Login System
 */

session_start();

/* =======================
   CONFIGURATION
======================= */
define('VALID_USERNAME', 'admin');
define('VALID_PASSWORD', 'esp@station');
define('SESSION_TIMEOUT', 14400); // 4 hour

// Log directory and CSV file
define('LOG_DIR', 'logs');
define('CSV_FILE', LOG_DIR . '/esp32-login.csv');

/* =======================
   HEADERS
======================= */
header('Content-Type: application/json');

/* =======================
   UTILITIES
======================= */

// Generate secure token
function generateToken(): string {
    return bin2hex(random_bytes(32));
}

// Ensure log directory exists
function ensureLogDir(): void {
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0755, true);
    }
}

// Log login attempt to CSV (with User-Agent)
function logAttemptCSV(string $username, bool $success, string $ip, string $userAgent): void {
    ensureLogDir();

    $isNewFile = !file_exists(CSV_FILE);
    $fp = fopen(CSV_FILE, 'a');

    if ($isNewFile) {
        fputcsv($fp, ['timestamp', 'username', 'status', 'ip', 'user_agent']);
    }

    fputcsv($fp, [
        date('Y-m-d H:i:s'),
        $username,
        $success ? 'SUCCESS' : 'FAILED',
        $ip,
        $userAgent
    ]);

    fclose($fp);
}

// Rate limiting: 5 attempts per 5 minutes
function checkRateLimit(): bool {
    $_SESSION['login_attempts'] ??= [];

    $now = time();
    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($t) => ($now - $t) < 300
    );

    return count($_SESSION['login_attempts']) < 5;
}

function addFailedAttempt(): void {
    $_SESSION['login_attempts'][] = time();
}

/* =======================
   REQUEST VALIDATION
======================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

$userIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

if (!checkRateLimit()) {
    echo json_encode([
        'success' => false,
        'message' => 'Too many login attempts. Try again in 5 minutes.'
    ]);
    exit;
}

/* =======================
   INPUT
======================= */
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$remember = isset($_POST['remember']);

if ($username === '' || $password === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Username and password are required'
    ]);
    exit;
}

/* =======================
   AUTHENTICATION
======================= */
if ($username === VALID_USERNAME && $password === VALID_PASSWORD) {

    session_regenerate_id(true);

    $_SESSION['logged_in']     = true;
    $_SESSION['username']      = $username;
    $_SESSION['login_time']    = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['token']         = generateToken();
    $_SESSION['ip_address']    = $userIp;

    if ($remember) {
        $rememberToken = generateToken();
        $_SESSION['remember_token'] = $rememberToken;

        setcookie(
            'esp32station',
            $rememberToken,
            time() + (30 * 86400),
            '/',
            '',
            !empty($_SERVER['HTTPS']),
            true
        );
    }

    $_SESSION['login_attempts'] = [];

    // Log SUCCESS (CSV only)
    logAttemptCSV($username, true, $userIp, $userAgent);

    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'redirect' => 'index.php'
    ]);

} else {

    addFailedAttempt();

    // Log FAILED attempt (CSV only)
    logAttemptCSV($username, false, $userIp, $userAgent);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid username or password'
    ]);
}
