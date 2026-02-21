<?php
/**
 * Marketing Strategy Calendar Generator - Configuration
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'marketing_calendar');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'Marketing Calendar');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/beep');

// Default timezone
date_default_timezone_set('America/New_York');

// Event type color map
define('EVENT_TYPE_COLORS', [
    'holiday'         => '#dc3545',
    'shopping'        => '#198754',
    'social_media_day'=> '#0dcaf0',
    'awareness_month' => '#6f42c1',
    'seasonal'        => '#fd7e14',
    'custom'          => '#0d6efd',
]);

// Event type labels
define('EVENT_TYPE_LABELS', [
    'holiday'         => 'Holiday',
    'shopping'        => 'Shopping Event',
    'social_media_day'=> 'Social Media Day',
    'awareness_month' => 'Awareness Month',
    'seasonal'        => 'Seasonal',
    'custom'          => 'Custom',
]);

// Marketing potential labels
define('POTENTIAL_LABELS', [
    'low'      => ['label' => 'Low', 'class' => 'secondary'],
    'medium'   => ['label' => 'Medium', 'class' => 'info'],
    'high'     => ['label' => 'High', 'class' => 'warning'],
    'critical' => ['label' => 'Critical', 'class' => 'danger'],
]);

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
