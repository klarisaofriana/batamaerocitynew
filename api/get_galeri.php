<?php
require_once '../koneksi.php';

header('Content-Type: application/json');

try {
    $result = dbQuery("SELECT * FROM galeri ORDER BY tanggal_upload DESC");
    
    if ($result && $result->num_rows > 0) {
        $galeri_data = [];
        while ($row = $result->fetch_assoc()) {
            // HAPUS kata "Local" dari deskripsi untuk user
            $deskripsi_clean = str_replace('Local', '', $row['deskripsi']);
            $deskripsi_clean = str_replace('local', '', $deskripsi_clean);
            $deskripsi_clean = trim($deskripsi_clean);
            
            $galeri_data[] = [
                'id' => $row['id'],
                'judul' => htmlspecialchars($row['judul']),
                'deskripsi' => htmlspecialchars($deskripsi_clean), // Gunakan deskripsi yang sudah dibersihkan
                'kategori' => htmlspecialchars($row['kategori']),
                'nama_file' => htmlspecialchars($row['nama_file']),
                'tanggal_upload' => $row['tanggal_upload']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $galeri_data
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'data' => []
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>