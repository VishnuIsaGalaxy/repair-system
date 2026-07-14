<?php
/**
 * Application Bootstrap
 * Initialize the application
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/php_errors.log');

// Include configuration
require_once __DIR__ . '/config/config.php';

// Include autoloader
require_once __DIR__ . '/core/Autoloader.php';

// Include helper functions
require_once __DIR__ . '/helpers/functions.php';

// Set error handler
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $error = "Error [$errno]: $errstr in $errfile on line $errline";
    logError($error);

    if (APP_DEBUG) {
        echo '<pre>' . $error . '</pre>';
    }

    return true;
});

// Set exception handler
set_exception_handler(function ($exception) {
    $error = "Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine();
    logError($error);

    if (APP_DEBUG) {
        echo '<pre>' . $error . '</pre>';
    } else {
        echo 'An error occurred. Please try again later.';
    }
});

// Start output buffering
ob_start();
?>
