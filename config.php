<?php
/**
 * Educational Center Management System
 * Core Configuration File
 */

// Prevent direct file access if desired
if (count(get_included_files()) === 1) {
    header("HTTP/1.1 403 Forbidden");
    exit("Direct access forbidden.");
}

// Session settings
if (session_status() === PHP_SESSION_NONE) {
    // Increase session security
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    // Secure cookie flag only if HTTPS is detected
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// 1. Database Connection Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'educational_center');

// 2. Application Constants
define('APP_NAME', 'Bright Future Educational Center');
define('APP_URL', 'http://127.0.0.1:8000'); // Base URL
define('DEFAULT_LANG', 'en');
define('TIMEZONE', 'Asia/Kabul');
define('CURRENCY', 'AFN');
define('RECORDS_PER_PAGE', 20);

// 3. Session Timeout (in seconds) - 30 minutes
define('SESSION_TIMEOUT', 1800);

// 4. File Upload Limits (20 MB = 20971520 bytes)
define('MAX_IMAGE_SIZE', 20971520);
define('MAX_DOCUMENT_SIZE', 20971520);

// Allowed File Extensions & MIME Types
$ALLOWED_IMAGES = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp'
];

$ALLOWED_DOCUMENTS = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp'
];

// Set Timezone
date_default_timezone_set(TIMEZONE);

// 5. Grade System Array Configuration (Centralized)
// Ranges: A+ (90-100), A (80-89.99), B (70-79.99), C (60-69.99), D (50-59.99), F (0-49.99)
$GRADE_SYSTEM = [
    'A+' => ['min' => 90.00, 'max' => 100.00, 'status' => 'Passed'],
    'A'  => ['min' => 80.00, 'max' => 90.00,  'status' => 'Passed'],
    'B'  => ['min' => 70.00, 'max' => 80.00,  'status' => 'Passed'],
    'C'  => ['min' => 60.00, 'max' => 70.00,  'status' => 'Passed'],
    'D'  => ['min' => 50.00, 'max' => 60.00,  'status' => 'Passed'],
    'F'  => ['min' => 0.00,  'max' => 50.00,  'status' => 'Failed']
];

// Attendance Calculation Rules
define('LATE_COUNTS_AS_PRESENT', true);
