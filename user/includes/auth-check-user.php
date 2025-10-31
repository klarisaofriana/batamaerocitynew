<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header('Location: ../login.php');
    exit();
}

// Sync data dari database hanya jika diperlukan
if (isset($_SESSION['user_id']) && (!isset($_SESSION['last_sync']) || time() - $_SESSION['last_sync'] > 300)) {
    require_once '../koneksi.php';
    $user_id = $_SESSION['user_id'];
    $query = "SELECT foto, username FROM registrasi WHERE id = '$user_id'";
    $result = dbQuery($query);
    
    if ($result && $result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        $_SESSION['foto'] = $user_data['foto'];
        $_SESSION['username'] = $user_data['username'];
        $_SESSION['last_sync'] = time();
        
        // Set timestamp untuk force refresh cache
        if (!isset($_SESSION['avatar_timestamp'])) {
            $_SESSION['avatar_timestamp'] = time();
        }
    }
    // JANGAN panggil $conn->close() - biarkan PHP menutup koneksi secara otomatis
}
?>