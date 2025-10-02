<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'attendance_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'Employee Attendance System');
define('TIMEZONE', 'Asia/Manila'); // Adjust to your timezone

// Set timezone
date_default_timezone_set(TIMEZONE);
?>
