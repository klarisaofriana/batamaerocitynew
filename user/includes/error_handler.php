<?php
/**
 * ERROR HANDLER - COMPATIBLE WITH EXISTING DATABASE CLASS
 * FIXED VERSION - No undefined constants or deprecated errors
 */

// Define constants if not already defined
if (!defined('DEVELOPMENT_MODE')) {
    define('DEVELOPMENT_MODE', true); // Set to false in production
}

// Define E_STRICT for older PHP versions if not defined
if (!defined('E_STRICT')) {
    define('E_STRICT', 2048);
}

// Define other error constants for completeness
if (!defined('E_DEPRECATED')) {
    define('E_DEPRECATED', 8192);
}

if (!defined('E_USER_DEPRECATED')) {
    define('E_USER_DEPRECATED', 16384);
}

class CustomErrorHandler {
    
    public static function register() {
        // Set error reporting based on environment
        if (self::isDevelopment()) {
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
        } else {
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
            ini_set('display_errors', 0);
        }
        
        ini_set('log_errors', 1);
        ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
        
        // Increase limits to prevent shutdown errors
        ini_set('memory_limit', '256M');
        ini_set('max_execution_time', 300);
        ini_set('post_max_size', '50M');
        ini_set('upload_max_filesize', '50M');
        
        // Set handlers
        set_error_handler([__CLASS__, 'handleError']);
        set_exception_handler([__CLASS__, 'handleException']);
        register_shutdown_function([__CLASS__, 'handleShutdown']);
    }
    
    public static function handleError($errno, $errstr, $errfile, $errline) {
        $error_types = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE_ERROR',
            E_CORE_WARNING => 'CORE_WARNING',
            E_COMPILE_ERROR => 'COMPILE_ERROR',
            E_COMPILE_WARNING => 'COMPILE_WARNING',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED'
        ];
        
        $error_type = $error_types[$errno] ?? 'UNKNOWN';
        $message = "[$error_type] $errstr in $errfile on line $errline";
        
        error_log($message);
        
        // For development, show errors
        if (self::isDevelopment()) {
            return false; // Let PHP handle it normally
        }
        
        // For production, handle gracefully
        if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::sendErrorResponse("Internal server error occurred", "RUNTIME_ERROR");
        }
        
        return true;
    }
    
    public static function handleException($exception) {
        $message = "EXCEPTION: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine();
        error_log($message);
        
        if (self::isDevelopment()) {
            return false;
        }
        
        self::sendErrorResponse("Internal server error occurred", "EXCEPTION_ERROR");
    }
    
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $message = "SHUTDOWN ERROR: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line'];
            error_log($message);
            
            if (!self::isDevelopment()) {
                self::sendErrorResponse("Internal server error", "SHUTDOWN_ERROR");
            }
        }
    }
    
    private static function sendErrorResponse($message, $errorCode = "INTERNAL_ERROR") {
        // Clean any previous output
        if (ob_get_length()) ob_clean();
        
        // Set headers
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
        }
        
        $response = [
            'status' => 'error',
            'message' => $message,
            'error_code' => $errorCode,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    private static function isDevelopment() {
        return ($_SERVER['SERVER_NAME'] === 'localhost' || 
                $_SERVER['SERVER_NAME'] === '127.0.0.1' ||
                strpos($_SERVER['SERVER_NAME'], '.local') !== false ||
                DEVELOPMENT_MODE === true);
    }
}

// Fungsi helper untuk logging aplikasi
function log_message($message, $level = 'INFO') {
    $log_file = __DIR__ . '/../logs/app_logs.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] [$level] $message" . PHP_EOL;
    
    // Buat directory logs jika belum ada
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
}

// Register error handler
CustomErrorHandler::register();

// Log startup
log_message("Error handler initialized in " . (DEVELOPMENT_MODE ? 'DEVELOPMENT' : 'PRODUCTION') . " mode");
?>