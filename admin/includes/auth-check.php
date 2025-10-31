<?php
// Start session dengan error handling
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security headers - hanya jika headers belum dikirim
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
}

// Check if user is authenticated and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    // Clear any existing session data for security
    $_SESSION = array();
    
    // Destroy the session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    
    // Redirect to login with message
    $_SESSION['error'] = "Anda harus login sebagai admin untuk mengakses halaman ini!";
    
    // Gunakan path yang benar
    header('Location: ../login.php');
    exit();
}

// Additional security check - validate user ID format
if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || $_SESSION['user_id'] <= 0) {
    // Invalid user ID format - possible session tampering
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// FIX: Load user data including foto from database on every page load
require_once '../koneksi.php';

$user_id = dbEscape($_SESSION['user_id']);
$result = dbQuery("SELECT username, email, foto, role FROM registrasi WHERE id = '$user_id'");

if ($result && $result->num_rows > 0) {
    $user_data = $result->fetch_assoc();
    
    // Update session dengan data terbaru dari database
    $_SESSION['username'] = $user_data['username'];
    $_SESSION['email'] = $user_data['email'];
    $_SESSION['role'] = $user_data['role'];
    
    // FIX: Always update foto from database to ensure consistency
    $_SESSION['foto'] = $user_data['foto'];
    
    // Set flag untuk cache busting
    if (!empty($user_data['foto'])) {
        $_SESSION['avatar_timestamp'] = time();
    }
} else {
    // User tidak ditemukan di database - logout paksa
    session_destroy();
    header('Location: ../login.php?error=user_not_found');
    exit();
}

// Last activity check - perbaikan timeout
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - $_SESSION['last_activity'] > 3600) { // 1 jam timeout
    // Session timeout
    session_destroy();
    header('Location: ../login.php?timeout=1');
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// CSRF Protection - Generate token jika belum ada
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>