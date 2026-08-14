<?php
/**
 * Educational Center Management System
 * Central Database Connection File
 */

// Include config.php if not already included
require_once __DIR__ . '/../config.php';

// Turn off mysqli exception reporting to handle errors gracefully
mysqli_report(MYSQLI_REPORT_OFF);

// Establish connection to MySQL
$host = DB_HOST;
$conn = @mysqli_connect($host, DB_USER, DB_PASS, DB_NAME);

// Defensive fallback: If host is localhost and connection fails, try 127.0.0.1 (TCP/IP)
if (!$conn && $host === 'localhost') {
    $host = '127.0.0.1';
    $conn = @mysqli_connect($host, DB_USER, DB_PASS, DB_NAME);
}

if (!$conn) {
    // Under development/debug, we can log the error.
    error_log("Database connection failed: " . mysqli_connect_error());

    // Display generic user-friendly error
    header("HTTP/1.1 500 Internal Server Error");
    echo "<div style='font-family: Arial, sans-serif; text-align: center; margin-top: 100px;'>";
    echo "<h2>Database Connection Error</h2>";
    echo "<p>We are experiencing technical difficulties. Please try again later or contact the administrator.</p>";
    echo "</div>";
    exit;
}

// Set charset to utf8mb4
mysqli_set_charset($conn, 'utf8mb4');
