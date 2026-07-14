<?php
/**
 * Application Configuration
 * Organization Information System
 */

// Application Settings
define('APP_NAME', 'Organization Information System');
define('APP_TITLE', 'OIS - ระบบสารสนเทศหน่วยงาน');
define('APP_URL', 'http://localhost/test');
define('APP_ENV', 'development'); // development, staging, production
define('APP_DEBUG', true);
define('APP_TIMEZONE', 'Asia/Bangkok');

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('SESSION_NAME', 'ois_session');
define('REMEMBER_ME_DURATION', 2592000); // 30 days

// Security Settings
define('HASH_ALGO', 'bcrypt');
define('HASH_COST', 10);
define('SESSION_SECURE', false); // Set to true in production with HTTPS
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');

// File Upload Settings
define('MAX_UPLOAD_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_UPLOAD_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'zip']);
define('UPLOAD_PATH', __DIR__ . '/../public/uploads/');

// Pagination
define('RECORDS_PER_PAGE', 20);

// Email Configuration (PHPMailer)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM_EMAIL', 'noreply@organization.com');
define('MAIL_FROM_NAME', APP_TITLE);

// SMTP Configuration
define('SMTP_DEBUG', false);
define('SMTP_ENCRYPTION', 'tls');

// Time zone
date_default_timezone_set(APP_TIMEZONE);

// Include necessary files
require_once __DIR__ . '/database.php';
?>
