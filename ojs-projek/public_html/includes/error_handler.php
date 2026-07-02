<?php
// =============================================
// FILE: includes/error_handler.php
// Error handling dan logging
// =============================================

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Nonaktifkan di production
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Pastikan folder logs ada
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}

// Pastikan file error.log ada
$logFile = $logDir . '/error.log';
if (!file_exists($logFile)) {
    touch($logFile);
    chmod($logFile, 0666);
}

// Custom error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $message = "[ERROR] [$errno] $errstr in $errfile on line $errline";
    
    // Log error
    error_log($message);
    
    // Tampilkan halaman error yang friendly
    if (ini_get('display_errors') == 0) {
        header('Location: ' . baseUrl('error.php?code=500&message=' . urlencode($errstr)));
        exit;
    }
    
    return false;
}

// Custom exception handler
function customExceptionHandler($exception) {
    $message = "[EXCEPTION] " . $exception->getMessage() . 
               " in " . $exception->getFile() . " on line " . $exception->getLine();
    
    error_log($message);
    
    if (ini_get('display_errors') == 0) {
        header('Location: ' . baseUrl('error.php?code=500&message=' . urlencode($exception->getMessage())));
        exit;
    }
}

// Register handlers
set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');

// Log PHP startup errors
error_log("[INFO] System started at " . date('Y-m-d H:i:s'));
?>