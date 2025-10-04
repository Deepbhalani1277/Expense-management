<?php
// Application Configuration
define('APP_NAME', 'Expense Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/Expensemanagement/');

// API Configuration
define('REST_COUNTRIES_API', 'https://restcountries.com/v3.1/all?fields=name,currencies');
define('EXCHANGE_RATE_API', 'https://api.exchangerate-api.com/v4/latest/');

// File Upload Configuration
define('UPLOAD_PATH', 'uploads/receipts/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'database.php';
?>
