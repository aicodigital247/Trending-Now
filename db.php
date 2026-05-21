<?php
/**
 * Database Connection Management
 * Pre-configured for MySQLi with Exception Handling
 */
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_STRICT | MYSQLI_REPORT_ERROR);

try {
    // Initiate secure MySQLi connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Enforce UTF-8 communication
    $conn->set_charset("utf8mb4");
    
} catch (mysqli_sql_exception $e) {
    // Silent error in production to hide path disclosures
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Display elegant static failure screen
    die("<div style='font-family: sans-serif; text-align: center; margin-top: 100px;'>
            <h2 style='color: #a31d1d;'>System Offline</h2>
            <p style='color: #555;'>We are experiencing a temporary database connection issue. Please try again shortly.</p>
            <p style='font-size: 11px; color: #aaa;'>Error Reference Code: " . date('Ymd-His') . "</p>
         </div>");
}
?>
