<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

// Pastikan session sudah start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$pesan = '';
$tipe_pesan = '';
$pesan_swal = '';

$upload_dir = __DIR__ . "/foto/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fungsi validasi file - DIUBAH: maksimal 2GB
function validateUploadedFile($file) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi ukuran maksimal server)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi ukuran maksimal form)',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP'
        ];
        $errors[] = $upload_errors[$file['error']] ?? "Error upload file: " . $file['error'];
        return $errors;
    }
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        $errors[] = "Hanya file JPG, JPEG, PNG, dan WEBP yang diizinkan!";
    }
    
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_extensions)) {
        $errors[] = "Ekstensi file tidak diizinkan!";
    }
    
    // DIUBAH: Maksimal 2GB (2 * 1024 * 1024 * 1024)
    if ($file['size'] > 2 * 1024 * 1024 * 1024) {
        $errors[] = "Ukuran file terlalu besar! Maksimal 2GB. Ukuran file Anda: " . round($file['size'] / 1024 / 1024 / 1024, 2) . "GB";
    }
    
    $image_info = @getimagesize($file['tmp_name']);
    if (!$image_info) {
        $errors[] = "File bukan gambar yang valid!";
    }
    
    return $errors;
}

// Tambah Layanan - MODIFIKASI: Deskripsi dan harga akhir opsional
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_layanan'])) {
    try {
        $nama = dbEscape(trim($_POST['nama_layanan']));
        $harga_awal = dbEscape(trim($_POST['harga_awal']));
        $harga_layanan = dbEscape(trim($_POST['harga_layanan']));
        $desk = dbEscape(trim($_POST['deskripsi']));
        
        // MODIFIKASI: Hanya nama dan harga awal yang wajib
        if (empty($nama) || empty($harga_awal)) {
            throw new Exception("Nama layanan dan harga awal harus diisi!");
        }
        
        if (!is_numeric($harga_awal) || $harga_awal < 0) {
            throw new Exception("Harga awal harus berupa angka positif!");
        }
        
        // MODIFIKASI: Jika harga akhir tidak diisi, gunakan harga awal
        if (empty($harga_layanan)) {
            $harga_layanan = $harga_awal;
        } else {
            if (!is_numeric($harga_layanan) || $harga_layanan < 0) {
                throw new Exception("Harga akhir harus berupa angka positif!");
            }
            // MODIFIKASI: Harga akhir bisa sama dengan harga awal
            if ($harga_awal > $harga_layanan) {
                throw new Exception("Harga akhir tidak boleh lebih kecil dari harga awal!");
            }
        }
        
        // MODIFIKASI: Deskripsi default jika kosong
        if (empty($desk)) {
            $desk = "Tidak ada deskripsi";
        }
        
        if (!isset($_FILES['foto_layanan']) || $_FILES['foto_layanan']['error'] == UPLOAD_ERR_NO_FILE) {
            throw new Exception("Pilih file foto!");
        }
        
        $file = $_FILES['foto_layanan'];
        $validation_errors = validateUploadedFile($file);
        
        if (!empty($validation_errors)) {
            throw new Exception(implode(" ", $validation_errors));
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $nama_file = 'layanan_' . uniqid() . '_' . time() . '.' . $extension;
        $target_file = $upload_dir . $nama_file;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            $db_foto_path = "foto/" . $nama_file;
            
            $query = "INSERT INTO layanan (nama_layanan, harga_awal, harga_layanan, deskripsi, foto_layanan) 
                     VALUES ('$nama', '$harga_awal', '$harga_layanan', '$desk', '$db_foto_path')";
            
            if (dbQuery($query)) {
                $_SESSION['swal_message'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Layanan berhasil ditambahkan!',
                    'icon' => 'success'
                ];
                header("Location: layanan_admin.php");
                exit();
            } else {
                if (file_exists($target_file)) {
                    unlink($target_file);
                }
                throw new Exception("Gagal menyimpan data ke database!");
            }
        } else {
            throw new Exception("Gagal mengupload file foto!");
        }
        
    } catch (Exception $e) {
        $_SESSION['swal_message'] = [
            'title' => 'Gagal!',
            'text' => $e->getMessage(),
            'icon' => 'error'
        ];
    }
}

// Edit Layanan - MODIFIKASI: Deskripsi dan harga akhir opsional
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_layanan'])) {
    $id = intval($_POST['id']);
    $nama = dbEscape(trim($_POST['nama_layanan']));
    $harga_awal = dbEscape(trim($_POST['harga_awal']));
    $harga_layanan = dbEscape(trim($_POST['harga_layanan']));
    $desk = dbEscape(trim($_POST['deskripsi']));
    
    try {
        // MODIFIKASI: Hanya nama dan harga awal yang wajib
        if (empty($nama) || empty($harga_awal)) {
            throw new Exception("Nama layanan dan harga awal harus diisi!");
        }
        
        if (!is_numeric($harga_awal) || $harga_awal < 0) {
            throw new Exception("Harga awal harus berupa angka positif!");
        }
        
        // MODIFIKASI: Jika harga akhir tidak diisi, gunakan harga awal
        if (empty($harga_layanan)) {
            $harga_layanan = $harga_awal;
        } else {
            if (!is_numeric($harga_layanan) || $harga_layanan < 0) {
                throw new Exception("Harga akhir harus berupa angka positif!");
            }
            // MODIFIKASI: Harga akhir bisa sama dengan harga awal
            if ($harga_awal > $harga_layanan) {
                throw new Exception("Harga akhir tidak boleh lebih kecil dari harga awal!");
            }
        }
        
        // MODIFIKASI: Deskripsi default jika kosong
        if (empty($desk)) {
            $desk = "Tidak ada deskripsi";
        }
        
        // Ambil data lama
        $result = dbQuery("SELECT foto_layanan FROM layanan WHERE id = $id");
        if (!$result || $result->num_rows == 0) {
            throw new Exception("Data layanan tidak ditemukan!");
        }
        
        $data_lama = $result->fetch_assoc();
        $foto_lama = $data_lama['foto_layanan'];
        $foto_path = $foto_lama;

        // Handle upload file baru jika ada
        if (isset($_FILES['foto_layanan']) && $_FILES['foto_layanan']['error'] != UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['foto_layanan'];
            $validation_errors = validateUploadedFile($file);
            
            if (!empty($validation_errors)) {
                throw new Exception(implode(" ", $validation_errors));
            }
            
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $nama_file = 'layanan_' . uniqid() . '_' . time() . '.' . $extension;
            $target_file = $upload_dir . $nama_file;
            
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Hapus file lama jika ada
                if (!empty($foto_lama)) {
                    $old_file_path = __DIR__ . "/" . $foto_lama;
                    if (file_exists($old_file_path) && is_file($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
                $foto_path = "foto/" . $nama_file;
            } else {
                throw new Exception("Gagal mengupload file foto!");
            }
        }
        
        $query = "UPDATE layanan SET 
                  nama_layanan = '$nama', 
                  harga_awal = '$harga_awal',
                  harga_layanan = '$harga_layanan', 
                  deskripsi = '$desk', 
                  foto_layanan = '$foto_path' 
                  WHERE id = $id";
        
        if (dbQuery($query)) {
            $_SESSION['swal_message'] = [
                'title' => 'Berhasil!',
                'text' => 'Layanan berhasil diupdate!',
                'icon' => 'success'
            ];
        } else {
            throw new Exception("Gagal mengupdate layanan!");
        }
        
    } catch (Exception $e) {
        $_SESSION['swal_message'] = [
            'title' => 'Gagal!',
            'text' => $e->getMessage(),
            'icon' => 'error'
        ];
    }
    header("Location: layanan_admin.php");
    exit();
}

// Hapus Layanan
if (isset($_GET['hapus'])) {
    try {
        $id = intval($_GET['hapus']);
        
        // Get data untuk notifikasi
        $result = dbQuery("SELECT nama_layanan, foto_layanan FROM layanan WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $layanan_name = $data['nama_layanan'];
            $foto_layanan = $data['foto_layanan'];
            
            if (!empty($foto_layanan)) {
                $file_path = __DIR__ . "/" . $foto_layanan;
                if (file_exists($file_path) && is_file($file_path)) {
                    unlink($file_path);
                }
            }
        }
        
        if (dbQuery("DELETE FROM layanan WHERE id = $id")) {
            $_SESSION['swal_message'] = [
                'title' => 'Berhasil!',
                'text' => "Layanan \"$layanan_name\" berhasil dihapus!",
                'icon' => 'success'
            ];
        } else {
            throw new Exception("Gagal menghapus layanan dari database!");
        }
        
    } catch (Exception $e) {
        $_SESSION['swal_message'] = [
            'title' => 'Gagal!',
            'text' => $e->getMessage(),
            'icon' => 'error'
        ];
    }
    header("Location: layanan_admin.php");
    exit();
}

// Ambil pesan SweetAlert dari session
if (isset($_SESSION['swal_message'])) {
    $pesan_swal = $_SESSION['swal_message'];
    unset($_SESSION['swal_message']);
}

// Ambil data layanan
$layanan_data = [];
$result_layanan = dbQuery("SELECT * FROM layanan ORDER BY id DESC");
if ($result_layanan && $result_layanan->num_rows > 0) {
    while ($row = $result_layanan->fetch_assoc()) {
        $layanan_data[] = $row;
    }
}

$page_title = "Manajemen Layanan - Batam Aerocity";
include 'includes/header.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
.layanan-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.layanan-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.layanan-thumbnail {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
}

.image-placeholder {
    width: 60px;
    height: 60px;
    background: #f8f9fa;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6c757d;
}

.card-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.btn-primary-custom {
    background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%);
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary-custom:hover {
    background: linear-gradient(135deg, #144a8c 0%, #0d3a6b 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(28, 93, 170, 0.3);
    color: white;
}

.btn-outline-primary-custom {
    color: #1c5daa;
    border: 2px solid #1c5daa;
    background: transparent;
    padding: 8px 16px;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-outline-primary-custom:hover {
    background: #1c5daa;
    color: white;
    transform: translateY(-1px);
}

.btn-delete {
    background: #dc3545;
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.btn-delete:hover {
    background: #c82333;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
}

/* Styling untuk textarea deskripsi yang lebih besar */
.description-textarea {
    min-height: 120px;
    resize: vertical;
}

/* Loading overlay */
.loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    flex-direction: column;
}

.loading-spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #1c5daa;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* PRICE TAG STYLING - DIPERBAIKI: Untuk range harga */
.price-tag {
    background: linear-gradient(135deg, #f8a01c 0%, #ffb74d 100%);
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.9rem;
    min-width: 180px;
    text-align: center;
    display: inline-block;
}

/* TULISAN BOLD WARNA BIRU */
.text-bold-blue {
    color: #1c5daa !important;
    font-weight: 600;
}

/* STYLING UNTUK CARD DASHBOARD */
.dashboard-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-bottom: 20px;
    border: none;
    overflow: hidden;
}

.dashboard-card .card-header {
    background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%);
    color: white;
    border-bottom: none;
    padding: 15px 20px;
}

.dashboard-card .card-header h5 {
    margin: 0;
    font-weight: 600;
}

.dashboard-card .card-body {
    padding: 20px;
}

/* STYLING UNTUK FORM CONTROLS YANG KONSISTEN */
.form-control {
    border-radius: 6px;
    border: 1px solid #ddd;
    padding: 10px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #1c5daa;
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.15);
    outline: none;
}

.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-text {
    color: #6c757d;
    font-size: 0.875rem;
    margin-top: 4px;
}

/* STYLING UNTUK TABEL - DIPERBAIKI: Kolom harga lebih lebar */
.table th, .table td {
    vertical-align: middle;
}

.table td:nth-child(3) { /* Kolom harga */
    min-width: 180px;
    text-align: center;
}

.table td:nth-child(4) { /* Kolom deskripsi */
    max-width: 200px;
}

/* STYLING UNTUK MODAL EDIT */
.modal-header {
    border-radius: 12px 12px 0 0 !important;
    position: relative;
    overflow: hidden;
}

.modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #f8a01c 0%, #ffb74d 100%);
    border-radius: 50%;
    transform: translate(30%, -30%);
    opacity: 0.1;
}

.upload-info-box {
    background: #e3f2fd !important;
    border: 1px solid #bbdefb !important;
    border-radius: 8px !important;
    padding: 15px !important;
    margin-bottom: 20px !important;
    font-size: 14px !important;
    border-left: 4px solid #1c5daa !important;
}

.upload-info-box h6 {
    color: #1c5daa !important;
    display: flex !important;
    align-items: center !important;
    margin-bottom: 8px !important;
    font-size: 15px !important;
}

.upload-info-box ul {
    margin-bottom: 0 !important;
    padding-left: 16px !important;
    font-size: 14px !important;
}

.preview-container {
    text-align: center;
    margin: 15px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
}

.preview-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 8px;
    font-weight: 500;
}

.photo-status {
    font-size: 0.8rem;
    margin-top: 8px;
}

.photo-status.available {
    color: #28a745;
}

.photo-status.not-available {
    color: #dc3545;
}

.current-photo-box {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    background: #f8f9fa;
    text-align: center;
}

/* PERBAIKAN UNTUK TOMBOL MODAL - MEMBUAT UKURAN SAMA */
.modal-footer .btn {
    min-width: 140px;
    padding: 10px 20px;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

/* Styling khusus untuk tombol batal */
.modal-footer .btn-secondary {
    background: #6c757d;
    border: none;
    color: white;
}

.modal-footer .btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
    color: white;
}

/* Styling untuk tombol simpan (sudah ada btn-primary-custom) */
.modal-footer .btn-primary-custom {
    background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%);
    border: none;
    color: white;
}

.modal-footer .btn-primary-custom:hover {
    background: linear-gradient(135deg, #144a8c 0%, #0d3a6b 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(28, 93, 170, 0.3);
    color: white;
}

/* Styling untuk form harga range */
.harga-range-container {
    display: flex;
    gap: 15px;
    align-items: center;
}

.harga-range-container .form-group {
    flex: 1;
}

.harga-separator {
    color: #6c757d;
    font-weight: bold;
    margin-top: 30px;
}

/* MODIFIKASI: Styling untuk badge opsional */
.optional-badge {
    background: #6c757d;
    color: white;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7rem;
    margin-left: 5px;
}

/* Styling untuk form yang opsional */
.form-control:optional {
    border-left: 3px solid #f8a01c;
}

.form-control:required {
    border-left: 3px solid #f8a01c;
}

/* Responsive untuk mobile */
@media (max-width: 576px) {
    .modal-footer {
        flex-direction: column-reverse;
        gap: 10px;
    }
    
    .modal-footer .btn {
        min-width: 100%;
        width: 100%;
    }
    
    .description-textarea {
        min-height: 100px;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-group-sm .btn {
        padding: 4px 8px;
        font-size: 0.75rem;
    }
    
    .price-tag {
        min-width: 160px;
        font-size: 0.8rem;
        padding: 6px 10px;
    }
    
    .table td:nth-child(3) {
        min-width: 160px;
    }
    
    .table td:nth-child(4) {
        max-width: 150px;
    }
    
    .harga-range-container {
        flex-direction: column;
        gap: 10px;
    }
    
    .harga-separator {
        margin-top: 0;
        transform: rotate(90deg);
    }
}
</style>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Fungsi untuk konfirmasi hapus dengan SweetAlert - DIPERBAIKI: Pesan sesuai data
function confirmDelete(e, namaLayanan) {
    e.preventDefault();
    const url = e.currentTarget.getAttribute('href');
    
    Swal.fire({
        title: 'Hapus Layanan?',
        html: `Apakah Anda yakin ingin menghapus layanan <strong>"${namaLayanan}"</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            showLoading();
            window.location.href = url;
        }
    });
}

// Fungsi untuk menampilkan loading
function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    return true;
}

// Fungsi validasi file size - DIUBAH: maksimal 2GB
function validateFileSize(input) {
    const file = input.files[0];
    if (file) {
        const maxSize = 2 * 1024 * 1024 * 1024; // 2GB
        if (file.size > maxSize) {
            Swal.fire({
                title: 'Gagal!',
                text: 'Ukuran file foto terlalu besar! Maksimal 2GB.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            input.value = '';
            return false;
        }
    }
    return true;
}

// Fungsi untuk preview image di modal edit
function previewEditImage(input) {
    const file = input.files[0];
    const previewContainer = document.getElementById('previewEditContainer');
    const previewImg = document.getElementById('previewEdit');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        previewContainer.style.display = 'none';
    }
}

// Fungsi untuk menampilkan informasi ukuran file
function updateFileSizeInfo(input, fileSizeInfoId) {
    const file = input.files[0];
    const fileSizeInfo = document.getElementById(fileSizeInfoId);
    
    if (file) {
        let sizeText = '';
        const fileSize = file.size;
        
        if (fileSize >= 1073741824) {
            sizeText = (fileSize / 1073741824).toFixed(2) + ' GB';
        } else if (fileSize >= 1048576) {
            sizeText = (fileSize / 1048576).toFixed(2) + ' MB';
        } else if (fileSize >= 1024) {
            sizeText = (fileSize / 1024).toFixed(2) + ' KB';
        } else {
            sizeText = fileSize + ' bytes';
        }
        
        fileSizeInfo.innerHTML = `<i class="fas fa-file me-1"></i>Ukuran file: ${sizeText}`;
        
        // Tampilkan peringatan untuk file besar
        if (fileSize > 104857600) { // 100MB
            fileSizeInfo.innerHTML += `<br><small class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i>File besar, upload mungkin memerlukan waktu lebih lama</small>`;
        }
    } else {
        fileSizeInfo.innerHTML = '';
    }
}

// Validasi harga range - MODIFIKASI: Harga akhir optional dan bisa sama
function validateHargaRange(hargaAwalId, hargaAkhirId) {
    const hargaAwal = parseFloat(document.getElementById(hargaAwalId).value);
    const hargaAkhirInput = document.getElementById(hargaAkhirId);
    const hargaAkhir = hargaAkhirInput.value ? parseFloat(hargaAkhirInput.value) : null;
    
    if (hargaAkhir !== null) {
        if (hargaAwal > hargaAkhir) {
            Swal.fire({
                title: 'Peringatan!',
                text: 'Harga akhir tidak boleh lebih kecil dari harga awal!',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false;
        }
    }
    return true;
}

// Tampilkan SweetAlert jika ada session message
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($pesan_swal)): ?>
        Swal.fire({
            title: '<?php echo $pesan_swal['title']; ?>',
            text: '<?php echo $pesan_swal['text']; ?>',
            icon: '<?php echo $pesan_swal['icon']; ?>',
            confirmButtonColor: '#1c5daa'
        });
    <?php endif; ?>

    // Event listener untuk form tambah
    const fotoTambah = document.getElementById('fotoTambah');
    if (fotoTambah) {
        fotoTambah.addEventListener('change', function(e) {
            if (validateFileSize(this)) {
                updateFileSizeInfo(this, 'fileSizeInfo');
            }
        });
    }

    // Validasi harga range pada form tambah
    const formTambah = document.getElementById('formTambah');
    if (formTambah) {
        formTambah.addEventListener('submit', function(e) {
            if (!validateHargaRange('harga_awal', 'harga_layanan')) {
                e.preventDefault();
            }
        });
    }

    // Validasi harga range pada form edit
    const formEdit = document.getElementById('formEdit');
    if (formEdit) {
        formEdit.addEventListener('submit', function(e) {
            if (!validateHargaRange('edit_harga_awal', 'edit_harga_layanan')) {
                e.preventDefault();
            }
        });
    }

    const modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));

    // Event listener untuk input file di modal edit
    const editFoto = document.getElementById('edit_foto');
    if (editFoto) {
        editFoto.addEventListener('change', function(e) {
            if (validateFileSize(this)) {
                previewEditImage(this);
            }
        });
    }

    // Event listener untuk tombol edit
    document.addEventListener('click', function(e) {
        if (e.target.closest('.btn-edit')) {
            const button = e.target.closest('.btn-edit');
            const id = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            const harga_awal = button.getAttribute('data-harga-awal');
            const harga_layanan = button.getAttribute('data-harga-layanan');
            const deskripsi = button.getAttribute('data-deskripsi');
            const foto = button.getAttribute('data-foto');
            const fotoExists = button.getAttribute('data-foto-exists') === 'true';
            
            // Isi form edit
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_harga_awal').value = harga_awal;
            document.getElementById('edit_harga_layanan').value = harga_layanan;
            document.getElementById('edit_deskripsi').value = deskripsi;
            
            // Tampilkan foto saat ini
            const currentPhotoContainer = document.getElementById('currentPhotoContainer');
            if (fotoExists && foto) {
                currentPhotoContainer.innerHTML = `
                    <img src="${foto}" class="layanan-thumbnail mb-2" style="width: 150px; height: 150px; object-fit: cover;" alt="Current Photo">
                    <div class="photo-status available">
                        <i class="fas fa-check-circle me-1"></i>Foto tersedia
                    </div>
                `;
            } else {
                currentPhotoContainer.innerHTML = `
                    <div class="image-placeholder mb-2" style="width: 150px; height: 150px; margin: 0 auto;">
                        <i class="fas fa-image fa-2x"></i>
                    </div>
                    <div class="photo-status not-available">
                        <i class="fas fa-exclamation-triangle me-1"></i>Foto tidak ditemukan
                    </div>
                `;
            }
            
            // Reset preview dan file input
            document.getElementById('previewEditContainer').style.display = 'none';
            document.getElementById('edit_foto').value = '';
            
            // Tampilkan modal
            modalEdit.show();
        }
    });

    // Reset preview ketika modal ditutup
    document.getElementById('modalEdit').addEventListener('hidden.bs.modal', function () {
        document.getElementById('previewEditContainer').style.display = 'none';
        document.getElementById('edit_foto').value = '';
    });
});
</script>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
    <div class="text-white mt-3">Memproses, harap tunggu...</div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-plus-circle me-2"></i>Tambah Layanan Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="formTambah">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_layanan" required 
                               placeholder="Masukkan nama layanan">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga Layanan</label>
                        <div class="harga-range-container">
                            <div class="form-group">
                                <label class="form-label">Harga Awal <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="harga_awal" id="harga_awal" required 
                                       placeholder="Harga mulai" min="0">
                            </div>
                            <div class="harga-separator">-</div>
                            <div class="form-group">
                                <label class="form-label">Harga Akhir <span class="optional-badge">Opsional</span></label>
                                <input type="number" class="form-control" name="harga_layanan" id="harga_layanan" 
                                       placeholder="Harga sampai (kosongkan jika sama)" min="0">
                            </div>
                        </div>
                        <div class="form-text">Harga awal wajib diisi. Harga akhir opsional - jika dikosongkan akan menggunakan harga awal.</div>
                    </div>
                    
                    <!-- MODIFIKASI: Deskripsi menjadi opsional -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi <span class="optional-badge">Opsional</span></label>
                        <textarea class="form-control description-textarea" name="deskripsi" 
                                  placeholder="Masukkan deskripsi layanan disini... (kosongkan jika tidak ada)"></textarea>
                        <div class="form-text">Deskripsi opsional. Jika dikosongkan akan ditampilkan "Tidak ada deskripsi"</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Layanan <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="foto_layanan" accept="image/*" required id="fotoTambah">
                        <div class="form-text">Format: JPG, JPEG, PNG, dan WEBP (Maks. 2GB)</div>
                        <div class="form-text text-muted mt-1" id="fileSizeInfo"></div>
                    </div>
                    <button type="submit" name="tambah_layanan" class="btn btn-primary-custom" id="submitBtn">
                        <i class="fas fa-plus-circle me-2"></i> Tambah Layanan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Daftar Layanan</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($layanan_data)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Nama Layanan</th>
                                    <th>Harga</th>
                                    <th>Deskripsi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($layanan_data as $layanan): 
                                    $foto_path = $layanan['foto_layanan'] ?? '';
                                    $file_exists = !empty($layanan['foto_layanan']) && file_exists(__DIR__ . '/' . $layanan['foto_layanan']);
                                    $harga_awal = isset($layanan['harga_awal']) ? $layanan['harga_awal'] : $layanan['harga_layanan'];
                                    $harga_akhir = $layanan['harga_layanan'];
                                ?>
                                <tr>
                                    <td>
                                        <?php if ($file_exists): ?>
                                            <img src="<?php echo $foto_path; ?>" 
                                                 class="layanan-thumbnail"
                                                 alt="<?php echo htmlspecialchars($layanan['nama_layanan']); ?>"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="image-placeholder" style="display: none;">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php else: ?>
                                            <div class="image-placeholder">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong class="text-bold-blue"><?php echo htmlspecialchars($layanan['nama_layanan']); ?></strong>
                                    </td>
                                    <td>
                                        <div class="price-tag">
                                            <?php if ($harga_awal == $harga_akhir): ?>
                                                Rp <?php echo number_format($harga_awal, 0, ',', '.'); ?>
                                            <?php else: ?>
                                                Rp <?php echo number_format($harga_awal, 0, ',', '.'); ?> - 
                                                Rp <?php echo number_format($harga_akhir, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(substr($layanan['deskripsi'], 0, 50)); ?>
                                            <?php echo strlen($layanan['deskripsi']) > 50 ? '...' : ''; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" 
                                                    class="btn btn-outline-primary-custom btn-edit"
                                                    data-id="<?php echo $layanan['id']; ?>"
                                                    data-nama="<?php echo htmlspecialchars($layanan['nama_layanan']); ?>"
                                                    data-harga-awal="<?php echo $harga_awal; ?>"
                                                    data-harga-layanan="<?php echo $harga_akhir; ?>"
                                                    data-deskripsi="<?php echo htmlspecialchars($layanan['deskripsi']); ?>"
                                                    data-foto="<?php echo $layanan['foto_layanan']; ?>"
                                                    data-foto-exists="<?php echo $file_exists ? 'true' : 'false'; ?>"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?hapus=<?php echo $layanan['id']; ?>" 
                                               class="btn btn-delete" 
                                               onclick="confirmDelete(event, '<?php echo htmlspecialchars($layanan['nama_layanan']); ?>')"
                                               title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-concierge-bell fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada layanan</h5>
                        <p class="text-muted">Mulai dengan menambahkan layanan pertama Anda</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UNTUK EDIT -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%); color: white; border-bottom: none;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Layanan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="formEdit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <!-- INFO BOX DENGAN INFORMASI FIELD OPSIONAL -->
                    <div class="upload-info-box mb-4">
                        <h6><i class="fas fa-info-circle me-2"></i>Informasi Edit Layanan</h6>
                        <ul style="margin-top: 10px; margin-bottom: 0;">
                            <li>Hanya nama layanan dan harga awal yang wajib diisi</li>
                            <li>Harga akhir opsional - kosongkan jika sama dengan harga awal</li>
                            <li>Deskripsi opsional - kosongkan jika tidak ada deskripsi</li>
                            <li>Kosongkan foto jika tidak ingin mengganti gambar</li>
                        </ul>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Layanan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama_layanan" id="edit_nama" required 
                                       placeholder="Masukkan nama layanan">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Harga Layanan</label>
                                <div class="harga-range-container">
                                    <div class="form-group">
                                        <label class="form-label">Harga Awal <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="harga_awal" id="edit_harga_awal" required 
                                               placeholder="Harga mulai" min="0">
                                    </div>
                                    <div class="harga-separator">-</div>
                                    <div class="form-group">
                                        <label class="form-label">Harga Akhir <span class="optional-badge">Opsional</span></label>
                                        <input type="number" class="form-control" name="harga_layanan" id="edit_harga_layanan" 
                                               placeholder="Harga sampai (kosongkan jika sama)" min="0">
                                    </div>
                                </div>
                                <div class="form-text">Harga awal wajib diisi. Harga akhir opsional - jika dikosongkan akan menggunakan harga awal.</div>
                            </div>
                            
                            <!-- MODIFIKASI: Deskripsi menjadi opsional -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Deskripsi <span class="optional-badge">Opsional</span></label>
                                <textarea class="form-control description-textarea" name="deskripsi" id="edit_deskripsi"
                                          placeholder="Masukkan deskripsi layanan disini... (kosongkan jika tidak ada)"></textarea>
                                <div class="form-text">Deskripsi opsional. Jika dikosongkan akan ditampilkan "Tidak ada deskripsi"</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Foto Saat Ini</label>
                                <div class="current-photo-box">
                                    <div id="currentPhotoContainer">
                                        <!-- Foto saat ini akan dimuat via JavaScript -->
                                    </div>
                                    <small class="text-muted mt-2 d-block">Foto yang sedang digunakan</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti Foto (Opsional)</label>
                        <input type="file" class="form-control" name="foto_layanan" accept="image/*" id="edit_foto">
                        <div class="form-text">Pilih foto baru (JPG, JPEG, PNG, WEBP) - Maksimal 2GB. Kosongkan jika tidak ingin mengganti.</div>
                        
                        <!-- Preview Foto Baru -->
                        <div class="preview-container mt-3" id="previewEditContainer" style="display: none;">
                            <img id="previewEdit" class="layanan-thumbnail" style="width: 150px; height: 150px; object-fit: cover;">
                            <div class="preview-label">Preview Foto Baru</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #dee2e6;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Batal
                    </button>
                    <button type="submit" name="edit_layanan" class="btn btn-primary-custom">
                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>