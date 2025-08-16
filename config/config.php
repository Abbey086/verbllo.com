<?php
// Application configuration
define('APP_NAME', 'Wrimo Stories');
define('APP_URL', 'http://localhost');
define('APP_VERSION', '1.0.0');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'wrimo_stories');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security
define('JWT_SECRET', 'your-secret-key-change-this-in-production');
define('PASSWORD_SALT', 'your-salt-change-this-in-production');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

// Start session
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');
?>
