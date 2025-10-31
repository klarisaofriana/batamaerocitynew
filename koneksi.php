<?php
/**
 * DATABASE CONNECTION - FIXED VERSION
 * Solved all bugs from original code
 */

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "aerocity_db";
    public $conn;
    private static $instance = null;

    public function __construct() {
        $this->connect();
    }

    private function connect() {
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            if ($this->conn->connect_error) {
                throw new Exception("MySQL Connection failed: " . $this->conn->connect_error);
            }
            
            // Set charset
            $this->conn->set_charset("utf8mb4");
            
            error_log("Database connected successfully to: " . $this->database);
            
        } catch (Exception $e) {
            $this->handleFatalError($e->getMessage());
        }
    }

    private function handleFatalError($message) {
        error_log("DATABASE FATAL ERROR: " . $message);
        
        if (ob_get_length()) ob_clean();
        
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        
        $errorResponse = [
            "status" => "error",
            "message" => "System maintenance in progress",
            "error_code" => "DB_CONNECTION_FAILED",
            "timestamp" => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($errorResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        
        // Perbaikan: Cek koneksi dengan cara yang lebih kompatibel
        if (!self::$instance->conn || self::$instance->conn->connect_error) {
            self::$instance->connect();
        }
        
        return self::$instance;
    }

    public function getConnection() {
        if (!$this->conn || $this->conn->connect_error) {
            $this->connect();
        }
        return $this->conn;
    }

    public function checkConnection() {
        return $this->conn && !$this->conn->connect_error;
    }

    public function escape($string) {
        if (!$this->checkConnection()) {
            $this->connect();
        }
        return $this->conn->real_escape_string($string);
    }

    public function query($sql) {
        try {
            if (!$this->checkConnection()) {
                $this->connect();
            }
            
            $result = $this->conn->query($sql);
            
            if ($result === false) {
                error_log("Query Error: " . $this->conn->error . " - SQL: " . $sql);
                return false;
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Query Exception: " . $e->getMessage());
            return false;
        }
    }

    public function getJsonResponse($data) {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

// Initialize database
try {
    $database = Database::getInstance();
} catch (Exception $e) {
    error_log("Database initialization failed: " . $e->getMessage());
}

/**
 * ⚠️ PERBAIKAN PENTING: Function dbQuery harus return false pada error
 */
function dbQuery($sql) {
    try {
        $db = Database::getInstance();
        $result = $db->query($sql);
        
        // Jika query gagal, log dan return false
        if ($result === false) {
            error_log("DB Query Failed: " . $sql);
            return false;
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log("DB Query Exception: " . $e->getMessage());
        return false;
    }
}

function dbEscape($string) {
    try {
        $db = Database::getInstance();
        return $db->escape($string);
    } catch (Exception $e) {
        error_log("dbEscape Error: " . $e->getMessage());
        // Fallback: basic escaping
        return addslashes($string);
    }
}

function getDBConnection() {
    try {
        $db = Database::getInstance();
        return $db->getConnection();
    } catch (Exception $e) {
        error_log("getDBConnection Error: " . $e->getMessage());
        return null;
    }
}

function dbPrepare($sql) {
    try {
        $conn = getDBConnection();
        if ($conn) {
            return $conn->prepare($sql);
        }
        return false;
    } catch (Exception $e) {
        error_log("dbPrepare Error: " . $e->getMessage());
        return false;
    }
}

function dbLastInsertId() {
    try {
        $conn = getDBConnection();
        if ($conn) {
            return $conn->insert_id;
        }
        return 0;
    } catch (Exception $e) {
        error_log("dbLastInsertId Error: " . $e->getMessage());
        return 0;
    }
}

function dbFetchArray($result) {
    if ($result && is_object($result)) {
        return $result->fetch_assoc();
    }
    return false;
}

function dbNumRows($result) {
    if ($result && is_object($result)) {
        return $result->num_rows;
    }
    return 0;
}

function sendJsonSuccess($data = null, $message = "Success") {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "status" => "success",
        "message" => $message,
        "data" => $data
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function sendJsonError($message = "Error", $errorCode = null) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $message,
        "error_code" => $errorCode
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Fungsi bantu tambahan untuk kompatibilitas
function isDBConnected() {
    try {
        $db = Database::getInstance();
        return $db->checkConnection();
    } catch (Exception $e) {
        return false;
    }
}

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            "status" => "error",
            "message" => "Internal server error",
            "error_code" => "SHUTDOWN_ERROR"
        ]);
    }
});

// Debug function untuk testing
function debugDBConnection() {
    try {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        if ($conn && !$conn->connect_error) {
            return [
                'status' => 'connected',
                'database' => 'u172401238_batamaero_db',
                'server_info' => $conn->server_info,
                'host_info' => $conn->host_info
            ];
        } else {
            return [
                'status' => 'disconnected',
                'error' => $conn->connect_error ?? 'Unknown error'
            ];
        }
    } catch (Exception $e) {
        return [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
}
?>