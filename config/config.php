<?php
session_start();

// Site Configuration
define('SITE_NAME', 'DisasterRelief');
define('SITE_URL', 'http://localhost/disaster_relief');
define('SITE_EMAIL', 'admin@disasterrelief.com');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'disaster_relief');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 3600); // 1 hour

// File Upload
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// API Keys (configure these)
define('GOOGLE_MAPS_API_KEY', 'your_google_maps_api_key');
define('RAZORPAY_KEY_ID', 'your_razorpay_key_id');
define('RAZORPAY_KEY_SECRET', 'your_razorpay_key_secret');
define('TWILIO_SID', 'your_twilio_sid');
define('TWILIO_TOKEN', 'your_twilio_token');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Helper Functions
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    // Handle relative URLs
    if (strpos($url, 'http') === 0) {
        header("Location: " . $url);
    } else {
        // For relative URLs, use the current directory structure
        if (strpos($url, '../') === 0) {
            header("Location: " . $url);
        } else {
            header("Location: " . SITE_URL . "/" . ltrim($url, '/'));
        }
    }
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}
?>
