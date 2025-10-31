<?php
// admin/api/hapus_lokasi.php
require_once '../includes/auth-check.php';
require_once '../../koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $response = [];
    
    try {
        // Hapus file foto jika ada
        $sql_select = "SELECT location_photo FROM locations WHERE id = ?";
        $stmt_select = $conn->prepare($sql_select);
        $stmt_select->bind_param("i", $id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $foto = $row['location_photo'];
            // Hapus file foto jika bukan placeholder
            if ($foto && $foto !== 'placeholder.jpg' && file_exists('../uploaded_photo/' . $foto)) {
                unlink('../uploaded_photo/' . $foto);
            }
        }
        $stmt_select->close();
        
        // Hapus data dari database
        $sql_delete = "DELETE FROM locations WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $id);
        
        if ($stmt_delete->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Lokasi berhasil dihapus';
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Gagal menghapus lokasi: ' . $stmt_delete->error;
        }
        
        $stmt_delete->close();
        
    } catch (Exception $e) {
        $response['status'] = 'error';
        $response['message'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
    
    $conn->close();
    echo json_encode($response);
    
} else {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request'
    ]);
}
?>