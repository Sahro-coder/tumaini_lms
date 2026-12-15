<?php
/**
 * Application Configuration
 * Tumaini Girls Secondary School - Library Management System
 */

declare(strict_types=1);

// Application metadata
define('APP_NAME', 'Tumaini Girls Library Management System');
define('SCHOOL_NAME', 'Tumaini Girls Secondary School');
define('SCHOOL_LOCATION', 'Kakuma Refugee Camp, Turkana County, Kenya');
define('DEFAULT_LOAN_DAYS', 14);

// Timezone (Kenya - East Africa Time)
date_default_timezone_set('Africa/Nairobi');

// Database configuration (XAMPP local defaults; override via environment variables in production)
define('DB_HOST', getenv('LMS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('LMS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('LMS_DB_NAME') ?: 'tumaini_lms');
define('DB_USER', getenv('LMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('LMS_DB_PASS') !== false ? (string) getenv('LMS_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Error reporting (set APP_DEBUG to false in production)
define('APP_DEBUG', (getenv('LMS_DEBUG') ?: 'true') === 'true');
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// Session cookie hardening
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}
