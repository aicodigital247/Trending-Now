<?php
/**
 * Global Configuration File
 * GlobeTrek Overseas Immigration and Travel Assistance
 */

// Establish standard session rules
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Brand Definitions
define('SITE_NAME', 'GlobeTrek Pathways');
define('SITE_SLOGAN', 'Your Secure Bridge to Global Careers');
define('ADMIN_EMAIL', 'support@globetrek.ph');
define('CONTACT_PHONE', '+63 917 123 4567');
define('CONTACT_WHATSAPP', '639171234567');
define('OFFICE_ADDRESS', '12th Floor, Corporate Center Tower, Ayala Ave, Makati City, Philippines');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'overseas_agency_db');

// Secure Base Utility for application status
function generateTrackingNumber() {
    return 'GT-' . date('Y') . '-' . rand(100000, 999999);
}

// Global Alerts helpers
function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'msg' => $message,
        'type' => $type
    ];
}

function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $msg = $_SESSION['alert']['msg'];
        $type = $_SESSION['alert']['type'];
        unset($_SESSION['alert']);
        return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                    <strong>" . ucfirst($type) . "!</strong> {$msg}
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                </div>";
    }
    return '';
}

// Helper to sanitize inputs to prevent simple attacks (alongside SQL Prepared Statements)
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}
?>
