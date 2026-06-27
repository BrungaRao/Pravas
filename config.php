<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bus_ticket_db');

// Auto-detect Site URL — works regardless of subfolder name
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script = $_SERVER['SCRIPT_NAME'] ?? '';

// Walk up to the bus root (the folder containing index.php, login.php, etc.)
$depth = substr_count(ltrim($script, '/'), '/');
$parts = explode('/', trim($script, '/'));

// Remove filename + any subdirectory (admin/) — keep only root folder path
array_pop($parts); // remove filename
if (in_array(basename(dirname($script)), ['admin','includes'])) {
    array_pop($parts); // go up one more level if in admin/ or includes/
}
$base_path = '/' . implode('/', $parts);
$base_path = rtrim($base_path, '/');
define('SITE_URL', $protocol . '://' . $host . $base_path);

// Site Configuration
define('SITE_NAME', 'Pravas');
define('CURRENCY', '₹');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;color:red;padding:2rem;">Database connection failed: ' . $conn->connect_error . '<br>Please check config.php</div>');
}

$conn->set_charset("utf8mb4");

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function sanitize($conn, $data) {
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateBookingRef() {
    return 'BRS' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function formatTime($time) {
    return date('h:i A', strtotime($time));
}
