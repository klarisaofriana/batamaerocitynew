<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak");
}

$conn = new mysqli("localhost", "root", "", "batamaero_db");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Hapus semua file foto
    $sql = "SELECT location_photo FROM locations";
    $result = $conn->query($sql);
    
    while ($row = $result->fetch_assoc()) {
        if ($row['location_photo'] && file_exists("uploaded_photo/" . $row['location_photo'])) {
            unlink("uploaded_photo/" . $row['location_photo']);
        }
    }
    
    // Hapus semua data dari database
    $sql = "DELETE FROM locations";
    if ($conn->query($sql)) {
        echo "Semua lokasi berhasil dihapus";
    } else {
        http_response_code(500);
        echo "Error: " . $conn->error;
    }
}

$conn->close();
?>