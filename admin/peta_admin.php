<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

// Set waktu eksekusi dan memory limit untuk handle upload file besar
set_time_limit(300);
ini_set('memory_limit', '512M');
ini_set('max_execution_time', 300);
ini_set('post_max_size', '2048M');
ini_set('upload_max_filesize', '2048M');

$message = '';
$message_type = '';

// Fungsi untuk handle error
function handleError($message) {
    return [
        'title' => 'Error!',
        'text' => $message,
        'icon' => 'error'
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $errors = [];
        
        if (empty($_POST['name'])) $errors[] = 'Nama lokasi wajib diisi';
        if (empty($_POST['latitude'])) $errors[] = 'Latitude wajib diisi';
        if (empty($_POST['longitude'])) $errors[] = 'Longitude wajib diisi';
        if (empty($_POST['category'])) $errors[] = 'Kategori wajib diisi';
        
        if (isset($_FILES['location_photo']) && $_FILES['location_photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 2 * 1024 * 1024 * 1024; // 2GB
            
            if (!in_array($_FILES['location_photo']['type'], $allowed_types)) {
                $errors[] = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP';
            }
            
            if ($_FILES['location_photo']['size'] > $max_size) {
                $file_size_mb = round($_FILES['location_photo']['size'] / 1024 / 1024, 2);
                $errors[] = "Ukuran file terlalu besar. File: {$file_size_mb} MB, Maksimal: 2048 MB (2GB)";
            }
        }
        
        if (empty($errors)) {
            $name = trim(dbEscape($_POST['name']));
            $latitude = floatval($_POST['latitude']);
            $longitude = floatval($_POST['longitude']);
            $description = trim(dbEscape($_POST['description'] ?? ''));
            $category = trim(dbEscape($_POST['category']));
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            $fotoName = 'placeholder.jpg';
            $uploadSuccess = true;
            
            if (isset($_FILES['location_photo']) && $_FILES['location_photo']['error'] === UPLOAD_ERR_OK) {
                $file_extension = strtolower(pathinfo($_FILES['location_photo']['name'], PATHINFO_EXTENSION));
                $fotoName = uniqid() . '_' . time() . '.' . $file_extension;
                $fotoTmp = $_FILES['location_photo']['tmp_name'];
                $fotoPath = "uploaded_photo/" . $fotoName;
                
                if (!file_exists('uploaded_photo')) {
                    mkdir('uploaded_photo', 0777, true);
                }
                
                if (!move_uploaded_file($fotoTmp, $fotoPath)) {
                    $uploadSuccess = false;
                    $errors[] = 'Gagal mengupload file foto';
                }
            }

            if ($uploadSuccess) {
                $sql = "INSERT INTO locations 
                        (name, latitude, longitude, description, category, is_active, location_photo, created_by, updated_by)
                        VALUES ('$name', $latitude, $longitude, '$description', '$category', $is_active, '$fotoName', {$_SESSION['user_id']}, {$_SESSION['user_id']})";
                
                if (dbQuery($sql)) {
                    $_SESSION['swal'] = [
                        'title' => 'Berhasil!',
                        'text' => 'Lokasi berhasil ditambahkan!',
                        'icon' => 'success'
                    ];
                    header("Location: peta_admin.php");
                    exit();
                } else {
                    // Hapus file jika gagal insert
                    if ($fotoName !== 'placeholder.jpg' && file_exists("uploaded_photo/" . $fotoName)) {
                        unlink("uploaded_photo/" . $fotoName);
                    }
                    $_SESSION['swal'] = handleError('Error menyimpan data ke database!');
                }
            }
        } else {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => implode('<br>', $errors),
                'icon' => 'error'
            ];
        }
    } catch (Exception $e) {
        $_SESSION['swal'] = handleError('Terjadi kesalahan sistem: ' . $e->getMessage());
    }
}

// Hapus satu lokasi
if (isset($_GET['hapus'])) {
    try {
        $id = intval($_GET['hapus']);
        
        $result = dbQuery("SELECT location_photo FROM locations WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $fotoName = $data['location_photo'];
            
            if (!empty($fotoName) && $fotoName !== 'placeholder.jpg' && file_exists("uploaded_photo/" . $fotoName)) {
                unlink("uploaded_photo/" . $fotoName);
            }
        }
        
        if (dbQuery("DELETE FROM locations WHERE id = $id")) {
            $_SESSION['swal'] = [
                'title' => 'Berhasil!',
                'text' => "Lokasi berhasil dihapus!",
                'icon' => 'success'
            ];
            header("Location: peta_admin.php");
            exit();
        } else {
            $_SESSION['swal'] = handleError("Error menghapus lokasi!");
        }
    } catch (Exception $e) {
        $_SESSION['swal'] = handleError('Terjadi kesalahan saat menghapus lokasi!');
    }
}

// Edit status aktif/nonaktif
if (isset($_GET['toggle'])) {
    try {
        $id = intval($_GET['toggle']);
        
        // Dapatkan status saat ini
        $result = dbQuery("SELECT name, is_active FROM locations WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $current_status = $data['is_active'];
            $location_name = $data['name'];
            $new_status = $current_status ? 0 : 1;
            
            if (dbQuery("UPDATE locations SET is_active = $new_status, updated_by = {$_SESSION['user_id']}, updated_at = NOW() WHERE id = $id")) {
                if ($new_status) {
                    $_SESSION['swal'] = [
                        'title' => 'Berhasil!',
                        'text' => "Lokasi \"$location_name\" berhasil diaktifkan!",
                        'icon' => 'success'
                    ];
                } else {
                    $_SESSION['swal'] = [
                        'title' => 'Berhasil!',
                        'text' => "Lokasi \"$location_name\" berhasil dinonaktifkan!",
                        'icon' => 'success'
                    ];
                }
                header("Location: peta_admin.php");
                exit();
            } else {
                $_SESSION['swal'] = handleError("Error mengubah status lokasi!");
            }
        } else {
            $_SESSION['swal'] = handleError("Lokasi tidak ditemukan!");
        }
    } catch (Exception $e) {
        $_SESSION['swal'] = handleError('Terjadi kesalahan saat mengubah status lokasi!');
    }
}

// Hapus semua lokasi
if (isset($_GET['hapus_semua'])) {
    try {
        // Ambil semua data foto untuk dihapus
        $result = dbQuery("SELECT location_photo FROM locations WHERE location_photo != 'placeholder.jpg'");
        $deleted_count = 0;
        
        if ($result && $result->num_rows > 0) {
            while ($data = $result->fetch_assoc()) {
                $fotoName = $data['location_photo'];
                if (!empty($fotoName) && file_exists("uploaded_photo/" . $fotoName)) {
                    unlink("uploaded_photo/" . $fotoName);
                }
            }
        }
        
        // Hapus semua data dari database
        if (dbQuery("DELETE FROM locations")) {
            $deleted_count = dbQuery("SELECT ROW_COUNT()")->fetch_array()[0];
            $_SESSION['swal'] = [
                'title' => 'Berhasil!',
                'text' => "Semua lokasi ($deleted_count data) berhasil dihapus!",
                'icon' => 'success'
            ];
        } else {
            $_SESSION['swal'] = handleError("Error menghapus semua lokasi!");
        }
        
        header("Location: peta_admin.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['swal'] = handleError('Terjadi kesalahan saat menghapus semua lokasi!');
    }
}

// Ambil data SweetAlert dari session
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

$locations = [];
$result = dbQuery("SELECT * FROM locations ORDER BY created_at DESC");
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
}

$page_title = "Kelola Peta - Batam Aerocity";
include 'includes/header.php';
?>

<!-- SweetAlert CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
.map-container {
    width: 100%;
    height: 720px;
    border: 1px solid #ccc;
    border-radius: 5px;
    overflow: hidden;
    position: relative;
}

#map {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
}

#mapLoading {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1000;
}

/* Fix untuk mencegah peta bergerak tidak stabil */
.leaflet-container {
    background: #f8f9fa !important;
    cursor: default !important;
}

.leaflet-pane {
    z-index: 400 !important;
}

.leaflet-control-container {
    z-index: 500 !important;
}

/* Fix dropdown arrow dan styling */
.form-select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 16px 12px;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
}

/* Pastikan dropdown membuka ke bawah */
.dropdown-menu {
    transform: none !important;
    top: 100% !important;
    left: 0 !important;
}

/* Preview gambar */
.image-preview {
    margin-top: 10px;
    text-align: center;
}

.image-preview img {
    max-width: 200px;
    max-height: 150px;
    border-radius: 5px;
    border: 1px solid #ddd;
    padding: 5px;
    background: #f8f9fa;
}

/* Info badge */
.info-badge {
    background: #e3f2fd;
    color: #1976d2;
    padding: 8px 12px;
    border-radius: 5px;
    font-size: 0.875rem;
    margin-bottom: 15px;
}

.info-badge i {
    margin-right: 5px;
}

/* Responsive */
@media (max-width: 768px) {
    .map-container {
        height: 400px;
    }
}

/* ===== CUSTOM MAP ICONS DENGAN EMOJI ===== */
.custom-marker-icon {
    border: 3px solid white;
    border-radius: 50%;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: normal;
    color: white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    transition: all 0.3s ease;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
}

.custom-marker-icon:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
    z-index: 1000;
}

/* Warna untuk setiap kategori */
.marker-rumah-makan { background-color: #e74c3c; }
.marker-bandara { background-color: #3498db; }
.marker-golf { background-color: #27ae60; }
.marker-pelabuhan { background-color: #9b59b6; }
.marker-spbu { background-color: #f39c12; }
.marker-pengadilan { background-color: #34495e; }
.marker-gereja { background-color: #1abc9c; }
.marker-bank { background-color: #d35400; }
.marker-polisi { background-color: #c0392b; }
.marker-busway { background-color: #16a085; }
.marker-masjid { background-color: #2980b9; }
.marker-industri { background-color: #8e44ad; }
.marker-hotel { background-color: #e67e22; }
.marker-rs { background-color: #e91e63; }
.marker-gedung { background-color: #2c3e50; }
.marker-default { background-color: #95a5a6; }

/* Leaflet marker styling */
.leaflet-marker-icon {
    border: none !important;
    background: transparent !important;
}

.custom-div-icon {
    background: transparent !important;
    border: none !important;
}

/* Tombol delete custom */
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

/* Tombol toggle status */
.btn-toggle {
    background: #6c757d;
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.btn-toggle:hover {
    background: #5a6268;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
}

.btn-toggle.active {
    background: #198754;
}

.btn-toggle.active:hover {
    background: #157347;
}

/* Textarea untuk deskripsi panjang */
.long-description {
    min-height: 120px;
    resize: vertical;
}

/* Table improvements untuk deskripsi panjang */
.table-description {
    max-width: 300px;
    word-wrap: break-word;
    white-space: normal;
    line-height: 1.4;
    font-size: 0.875rem;
    color: #6c757d;
}

/* Form container styling */
.form-container {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    height: 100%;
    min-height: 720px;
}

.form-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #1c5daa;
    color: #1c5daa;
}

/* Toolbar styling */
.toolbar {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

/* Delete all button */
.btn-delete-all {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-delete-all:hover {
    background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
    color: white;
}

/* Header table styling */
.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.table-header h5 {
    margin: 0;
}

/* Table column styling */
.table th {
    font-weight: 600;
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
}

.table td {
    vertical-align: middle;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .map-container {
        height: 500px;
    }
    
    .form-container {
        min-height: auto;
    }
    
    /* Responsive table */
    .table-responsive {
        font-size: 0.875rem;
    }
}

/* Column specific styles */
.name-column {
    min-width: 150px;
    max-width: 200px;
}

.description-column {
    min-width: 200px;
    max-width: 300px;
}

.coordinates-column {
    min-width: 120px;
}

.category-column {
    min-width: 120px;
}

.status-column {
    min-width: 100px;
}

.image-column {
    min-width: 70px;
}

.actions-column {
    min-width: 140px;
}

/* Status badge styling */
.status-badge {
    cursor: pointer;
    transition: all 0.3s ease;
}

.status-badge:hover {
    transform: scale(1.05);
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

/* Dropdown styling improvements */
select.form-select {
    cursor: pointer;
}

select.form-select option {
    padding: 8px 12px;
}

/* Ensure dropdown opens downward */
select.form-select:focus {
    border-color: #1c5daa;
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.25);
}

/* Legenda Styling */
.map-legend {
    background: white;
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
    margin-top: 10px;
    border: 1px solid #e9ecef;
}

.map-legend h6 {
    color: #1c5daa;
    font-weight: 700;
    margin-bottom: 12px;
    font-size: 1.1rem;
    border-bottom: 2px solid #f8a01c;
    padding-bottom: 6px;
}

.legend-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 8px;
}

.legend-item {
    display: flex;
    align-items: center;
    margin-bottom: 4px;
    padding: 3px 0;
}

.legend-icon {
    width: 22px;
    height: 22px;
    border-radius: 4px;
    margin-right: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    color: white;
    font-weight: bold;
    border: 2px solid white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    flex-shrink: 0;
}

.legend-label {
    font-size: 0.8rem;
    color: #333;
    font-weight: 500;
    line-height: 1.2;
}

/* Warna legenda - SAMA DENGAN MARKER */
.legend-rumah-makan { background-color: #e74c3c; }
.legend-bandara { background-color: #3498db; }
.legend-golf { background-color: #27ae60; }
.legend-pelabuhan { background-color: #9b59b6; }
.legend-spbu { background-color: #f39c12; }
.legend-pengadilan { background-color: #34495e; }
.legend-gereja { background-color: #1abc9c; }
.legend-bank { background-color: #d35400; }
.legend-polisi { background-color: #c0392b; }
.legend-busway { background-color: #16a085; }
.legend-masjid { background-color: #2980b9; }
.legend-industri { background-color: #8e44ad; }
.legend-hotel { background-color: #e67e22; }
.legend-rs { background-color: #e91e63; }
.legend-gedung { background-color: #2c3e50; }
.legend-default { background-color: #95a5a6; }
</style>

<!-- SweetAlert JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<script>
// Fungsi untuk menampilkan notifikasi SweetAlert
function showAlert(title, text, icon) {
    Swal.fire({
        title: title,
        text: text,
        icon: icon,
        confirmButtonColor: '#1c5daa',
        timer: 3000,
        timerProgressBar: true
    });
}

// Tampilkan notifikasi jika ada data notifikasi dari session
<?php if (isset($swal_data)): ?>
document.addEventListener('DOMContentLoaded', function() {
    showAlert('<?php echo $swal_data['title']; ?>', '<?php echo $swal_data['text']; ?>', '<?php echo $swal_data['icon']; ?>');
});
<?php endif; ?>
</script>

<div class="row">
    <div class="col-12">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-map-marker-alt me-2"></i>Atur Lokasi Peta</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="toolbar">
                        <button class="btn btn-outline-success btn-sm" id="addLocationBtn">
                            <i class="fas fa-plus-circle me-1"></i> Tambah dari Peta
                        </button>
                        <button id="fitAllBtn" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-arrows-alt me-1"></i> Tampilkan Semua
                        </button>
                        <button id="refreshMapBtn" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-sync-alt me-1"></i> Refresh Peta
                        </button>
                    </div>
                </div>
                
                <div class="alert alert-info small py-2 px-3 mb-3">
                    <i class="fas fa-info-circle me-1"></i> 
                    Klik pada peta untuk menentukan lokasi baru atau gunakan form manual di samping.
                    <strong>Scroll mouse tidak akan mengubah zoom peta.</strong>
                </div>

                <div class="row g-4 align-items-stretch">
                    <!-- Peta -->
                    <div class="col-lg-8">
                        <div class="map-container">
                            <div id="mapLoading">
                                <div class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Memuat peta...</span>
                                    </div>
                                    <div class="small text-muted mt-2">Memuat peta Batam...</div>
                                </div>
                            </div>
                            <div id="map"></div>
                        </div>
                    </div>

                    <!-- Form manual -->
                    <div class="col-lg-4">
                        <div class="form-container">
                            <div class="form-title">Tambah Lokasi (Manual)</div>
                            
                            <form id="manualForm" method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" class="form-control" 
                                           placeholder="Contoh: Kantor Utama" 
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                           required>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                            <input type="number" step="any" id="latitude" name="latitude" 
                                                   class="form-control" placeholder="Contoh: 1.116415" 
                                                   value="<?php echo htmlspecialchars($_POST['latitude'] ?? ''); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                            <input type="number" step="any" id="longitude" name="longitude" 
                                                   class="form-control" placeholder="Contoh: 104.116058" 
                                                   value="<?php echo htmlspecialchars($_POST['longitude'] ?? ''); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Deskripsi</label>
                                    <textarea id="description" name="description" class="form-control long-description" 
                                              placeholder="Masukkan deskripsi lokasi yang detail (bisa panjang)" 
                                              rows="5"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                    <div class="form-text">Deskripsi dapat berisi teks panjang untuk penjelasan yang detail</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                    <select id="category" name="category" class="form-select" required>
                                        <option value="">Pilih Kategori</option>
                                        <option value="Rumah Makan/Restoran" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Rumah Makan/Restoran') ? 'selected' : ''; ?>>Rumah Makan/Restoran</option>
                                        <option value="Bandara" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Bandara') ? 'selected' : ''; ?>>Bandara</option>
                                        <option value="Lapangan Golf" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Lapangan Golf') ? 'selected' : ''; ?>>Lapangan Golf</option>
                                        <option value="Pelabuhan Laut" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Pelabuhan Laut') ? 'selected' : ''; ?>>Pelabuhan Laut</option>
                                        <option value="SPBU" <?php echo (isset($_POST['category']) && $_POST['category'] == 'SPBU') ? 'selected' : ''; ?>>SPBU</option>
                                        <option value="Pengadilan" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Pengadilan') ? 'selected' : ''; ?>>Pengadilan</option>
                                        <option value="Gereja" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Gereja') ? 'selected' : ''; ?>>Gereja</option>
                                        <option value="Bank" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Bank') ? 'selected' : ''; ?>>Bank</option>
                                        <option value="Pos Polisi" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Pos Polisi') ? 'selected' : ''; ?>>Pos Polisi</option>
                                        <option value="Bus Way" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Bus Way') ? 'selected' : ''; ?>>Bus Way</option>
                                        <option value="Masjid" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Masjid') ? 'selected' : ''; ?>>Masjid</option>
                                        <option value="Industri" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Industri') ? 'selected' : ''; ?>>Industri</option>
                                        <option value="Hotel" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Hotel') ? 'selected' : ''; ?>>Hotel</option>
                                        <option value="Kantor Polisi" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Kantor Polisi') ? 'selected' : ''; ?>>Kantor Polisi</option>
                                        <option value="Rumah Sakit" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Rumah Sakit') ? 'selected' : ''; ?>>Rumah Sakit</option>
                                        <option value="Bangunan/Gedung/Kantor" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Bangunan/Gedung/Kantor') ? 'selected' : ''; ?>>Bangunan/Gedung/Kantor</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <div class="info-badge">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Status Aktif:</strong> Jika diaktifkan, lokasi ini akan ditampilkan di halaman depan website untuk pengunjung.
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                               <?php echo isset($_POST['is_active']) ? 'checked' : 'checked'; ?>>
                                        <label class="form-check-label">
                                            <strong>Aktifkan Lokasi</strong>
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Upload Foto Lokasi</label>
                                    <input type="file" name="location_photo" class="form-control" accept="image/*" id="photoInput">
                                    <small class="text-muted">Format: JPG, PNG, GIF, WEBP (Maks. 2GB). Kosongkan untuk menggunakan gambar default.</small>
                                    
                                    <!-- Preview gambar -->
                                    <div class="image-preview mt-2" id="imagePreview" style="display: none;">
                                        <img src="" alt="Preview" id="previewImage">
                                        <div class="mt-1">
                                            <small class="text-muted">Preview gambar</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-plus-circle me-1"></i> Tambahkan Lokasi
                                    </button>
                                    <button class="btn btn-outline-secondary" type="reset">
                                        <i class="fas fa-redo me-1"></i> Reset Form
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Legenda dengan Icon Gambar -->
                <div class="map-legend mt-4">
                    <h6>Legenda</h6>
                    <div class="legend-grid">
                        <div class="legend-item">
                            <div class="legend-icon legend-rumah-makan">🍽️</div>
                            <span class="legend-label">Rumah Makan/Restoran</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-bandara">✈️</div>
                            <span class="legend-label">Bandara</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-golf">⛳</div>
                            <span class="legend-label">Lapangan Golf</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-pelabuhan">⚓</div>
                            <span class="legend-label">Pelabuhan Laut</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-spbu">⛽</div>
                            <span class="legend-label">SPBU</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-pengadilan">⚖️</div>
                            <span class="legend-label">Pengadilan</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-gereja">⛪</div>
                            <span class="legend-label">Gereja</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-bank">🏦</div>
                            <span class="legend-label">Bank</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-polisi">🚓</div>
                            <span class="legend-label">Pos/Kantor Polisi</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-busway">🚌</div>
                            <span class="legend-label">Bus Way</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-masjid">🕌</div>
                            <span class="legend-label">Masjid</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-industri">🏭</div>
                            <span class="legend-label">Industri</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-hotel">🏨</div>
                            <span class="legend-label">Hotel</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-rs">🏥</div>
                            <span class="legend-label">Rumah Sakit</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-gedung">🏢</div>
                            <span class="legend-label">Bangunan/Gedung/Kantor</span>
                        </div>
                    </div>
                </div>

                <!-- Tabel Lokasi -->
                <div class="mt-4">
                    <div class="table-header">
                        <h5 class="mb-0">Daftar Lokasi (<?php echo count($locations); ?>)</h5>
                        <?php if (!empty($locations)): ?>
                        <button class="btn btn-delete-all btn-sm" id="deleteAllBtn">
                            <i class="fas fa-trash-alt me-1"></i> Hapus Semua
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($locations)): ?>
                    <div class="alert alert-info text-center py-4">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <h5>Belum ada data lokasi</h5>
                        <p class="mb-0">Mulai dengan menambahkan lokasi pertama Anda menggunakan form di atas.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="name-column">Nama Lokasi</th>
                                    <th class="description-column">Deskripsi</th>
                                    <th class="coordinates-column">Koordinat</th>
                                    <th class="category-column">Kategori</th>
                                    <th class="status-column text-center">Status</th>
                                    <th class="image-column text-center">Gambar</th>
                                    <th class="actions-column text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($locations as $index => $location): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $index + 1; ?></td>
                                        <td class="name-column">
                                            <div class="fw-semibold"><?php echo htmlspecialchars($location['name']); ?></div>
                                        </td>
                                        <td class="description-column">
                                            <?php if (!empty($location['description'])): ?>
                                                <div class="table-description"><?php echo htmlspecialchars($location['description']); ?></div>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="coordinates-column">
                                            <small>
                                                <div>Lat: <?php echo $location['latitude']; ?></div>
                                                <div>Lng: <?php echo $location['longitude']; ?></div>
                                            </small>
                                        </td>
                                        <td class="category-column">
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($location['category']); ?></span>
                                        </td>
                                        <td class="status-column text-center">
                                            <span class="badge status-badge <?php echo $location['is_active'] == 1 ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo $location['is_active'] == 1 ? 'Aktif' : 'Non-Aktif'; ?>
                                            </span>
                                        </td>
                                        <td class="image-column text-center">
                                            <?php if (!empty($location['location_photo']) && $location['location_photo'] !== 'placeholder.jpg'): ?>
                                                <img src="uploaded_photo/<?php echo htmlspecialchars($location['location_photo']); ?>" 
                                                     style="width:50px;height:35px;object-fit:cover;border-radius:4px;"
                                                     alt="<?php echo htmlspecialchars($location['name']); ?>"
                                                     title="<?php echo htmlspecialchars($location['name']); ?>"
                                                     class="location-image">
                                            <?php else: ?>
                                                <span class="text-muted">Default</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions-column text-center">
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="panToLocation(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)"
                                                        title="Lihat di Peta">
                                                    <i class="fas fa-crosshairs"></i>
                                                </button>
                                                <?php if (isset($location['is_active'])): ?>
                                                    <a href="?toggle=<?php echo $location['id']; ?>" 
                                                       class="btn btn-<?php echo $location['is_active'] ? 'warning' : 'success'; ?>"
                                                       onclick="return confirmToggleStatus(event, <?php echo $location['is_active']; ?>, '<?php echo htmlspecialchars(addslashes($location['name'])); ?>')"
                                                       title="<?php echo $location['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                                        <i class="fas fa-power-off"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="?toggle=<?php echo $location['id']; ?>" 
                                                       class="btn btn-success"
                                                       onclick="return confirmToggleStatus(event, 0, '<?php echo htmlspecialchars(addslashes($location['name'])); ?>')"
                                                       title="Aktifkan">
                                                        <i class="fas fa-power-off"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <button class="btn btn-delete delete-location-btn" 
                                                        data-location-id="<?php echo $location['id']; ?>"
                                                        data-location-name="<?php echo htmlspecialchars($location['name']); ?>"
                                                        title="Hapus Lokasi">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="lokasiModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Lokasi dari Peta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="lokasiForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" id="latInput" name="latitude">
                    <input type="hidden" id="lngInput" name="longitude">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
                        <input type="text" id="noteInput" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea id="descInput" name="description" class="form-control long-description" rows="4" placeholder="Masukkan deskripsi lokasi yang detail"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select id="catInput" name="category" class="form-select" required>
                            <option value="">Pilih Kategori</option>
                            <option value="Rumah Makan/Restoran">Rumah Makan/Restoran</option>
                            <option value="Bandara">Bandara</option>
                            <option value="Lapangan Golf">Lapangan Golf</option>
                            <option value="Pelabuhan Laut">Pelabuhan Laut</option>
                            <option value="SPBU">SPBU</option>
                            <option value="Pengadilan">Pengadilan</option>
                            <option value="Gereja">Gereja</option>
                            <option value="Bank">Bank</option>
                            <option value="Pos Polisi">Pos Polisi</option>
                            <option value="Bus Way">Bus Way</option>
                            <option value="Masjid">Masjid</option>
                            <option value="Industri">Industri</option>
                            <option value="Hotel">Hotel</option>
                            <option value="Kantor Polisi">Kantor Polisi</option>
                            <option value="Rumah Sakit">Rumah Sakit</option>
                            <option value="Bangunan/Gedung/Kantor">Bangunan/Gedung/Kantor</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="info-badge">
                            <i class="fas fa-info-circle"></i>
                            <strong>Status Aktif:</strong> Jika diaktifkan, lokasi ini akan ditampilkan di halaman depan.
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="modalIsActive" name="is_active" checked>
                            <label class="form-check-label">Aktifkan Lokasi</label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Upload Gambar</label>
                        <input type="file" id="imgInput" name="location_photo" class="form-control" accept="image/*">
                        <small class="text-muted">Format: JPG, PNG, GIF, WEBP (Maks. 2GB). Kosongkan untuk menggunakan gambar default.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="saveLokasiBtn">Simpan Lokasi</button>
            </div>
        </div>
    </div>
</div>

<script>
// Variabel global
let map = null;
let markers = [];
let tempMarker = null;
let isAddingLocation = false;
let mapInitialized = false;

// Category configuration dengan EMOJI - SAMA DENGAN LEGENDA
const categoryConfig = {
    'rumah makan/restoran': { icon: '🍽️', color: '#e74c3c', class: 'marker-rumah-makan' },
    'bandara': { icon: '✈️', color: '#3498db', class: 'marker-bandara' },
    'lapangan golf': { icon: '⛳', color: '#27ae60', class: 'marker-golf' },
    'pelabuhan laut': { icon: '⚓', color: '#9b59b6', class: 'marker-pelabuhan' },
    'spbu': { icon: '⛽', color: '#f39c12', class: 'marker-spbu' },
    'pengadilan': { icon: '⚖️', color: '#34495e', class: 'marker-pengadilan' },
    'gereja': { icon: '⛪', color: '#1abc9c', class: 'marker-gereja' },
    'bank': { icon: '🏦', color: '#d35400', class: 'marker-bank' },
    'pos polisi': { icon: '🚓', color: '#c0392b', class: 'marker-polisi' },
    'kantor polisi': { icon: '🚓', color: '#c0392b', class: 'marker-polisi' },
    'bus way': { icon: '🚌', color: '#16a085', class: 'marker-busway' },
    'masjid': { icon: '🕌', color: '#2980b9', class: 'marker-masjid' },
    'industri': { icon: '🏭', color: '#8e44ad', class: 'marker-industri' },
    'hotel': { icon: '🏨', color: '#e67e22', class: 'marker-hotel' },
    'rumah sakit': { icon: '🏥', color: '#e91e63', class: 'marker-rs' },
    'bangunan/gedung/kantor': { icon: '🏢', color: '#2c3e50', class: 'marker-gedung' }
};

// Create custom marker icon dengan EMOJI - SAMA DENGAN LEGENDA
function createCustomMarkerIcon(category) {
    const config = categoryConfig[category.toLowerCase()] || { 
        icon: '📍', 
        color: '#95a5a6', 
        class: 'marker-default' 
    };
    
    return L.divIcon({
        html: `
            <div class="custom-marker-icon ${config.class}" 
                 style="background-color: ${config.color}; border: 3px solid white; border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: normal; color: white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                ${config.icon}
            </div>
        `,
        className: 'custom-div-icon',
        iconSize: [36, 36],
        iconAnchor: [18, 36],
        popupAnchor: [0, -36]
    });
}

// Inisialisasi peta dengan scroll wheel zoom disabled
function initMap() {
    if (mapInitialized) {
        console.log('Peta sudah diinisialisasi sebelumnya');
        return;
    }
    
    console.log('🚀 Memulai inisialisasi peta...');
    
    if (typeof L === 'undefined') {
        console.error('❌ Leaflet tidak terload!');
        document.getElementById('mapLoading').innerHTML = `
            <div class="text-center text-danger">
                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                <div>Leaflet gagal dimuat</div>
                <small>Periksa koneksi internet Anda</small>
            </div>
        `;
        return;
    }
    
    const mapContainer = document.getElementById('map');
    if (!mapContainer) {
        console.error('❌ Container peta tidak ditemukan');
        return;
    }
    
    try {
        // Hapus peta lama jika ada
        if (map) {
            map.remove();
            map = null;
        }
        
        // Reset markers
        markers = [];
        
        // Buat peta baru dengan scroll wheel zoom DISABLED
        map = L.map('map', {
            center: [1.1216, 104.1175],
            zoom: 13,
            zoomControl: true,
            attributionControl: true,
            dragging: true,
            touchZoom: true,           // Biarkan touch zoom untuk mobile
            scrollWheelZoom: false,    // MATIKAN scroll wheel zoom!
            doubleClickZoom: true,     // Biarkan double click zoom
            boxZoom: true,
            keyboard: true,
            fadeAnimation: true,
            zoomAnimation: true,
            markerZoomAnimation: true
        });
        
        console.log('✅ Peta berhasil dibuat - Scroll wheel zoom DISABLED');
        
        // Tambahkan tile layer dengan error handling
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19,
            minZoom: 10,
            errorTileUrl: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZGRkIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtc2l6ZT0iMTQiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5NYXAgbm90IGF2YWlsYWJsZTwvdGV4dD48L3N2Zz4='
        }).addTo(map);
        
        console.log('✅ Tile layer ditambahkan');
        
        // Tambahkan markers dari database dengan custom icons
        const locations = <?php echo json_encode($locations); ?>;
        
        locations.forEach(location => {
            try {
                const marker = L.marker([location.latitude, location.longitude], {
                    icon: createCustomMarkerIcon(location.category)
                }).addTo(map);
                
                const popupContent = `
                    <div style="min-width: 200px;">
                        <h6 style="margin: 0 0 8px 0; font-weight: bold;">${location.name}</h6>
                        <div style="margin-bottom: 8px;">
                            <span class="badge bg-secondary">${location.category}</span>
                            ${location.is_active == 1 ? 
                                '<span class="badge bg-success ms-1">Aktif</span>' : 
                                '<span class="badge bg-secondary ms-1">Non-Aktif</span>'}
                        </div>
                        ${location.description ? `<p style="margin: 0 0 8px 0; font-size: 12px; line-height: 1.4;">${location.description}</p>` : ''}
                        ${location.location_photo && location.location_photo !== 'placeholder.jpg' ? `
                            <div style="margin-bottom: 8px;">
                                <img src="uploaded_photo/${location.location_photo}" 
                                     style="width:100%; max-height: 120px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                            </div>
                        ` : ''}
                        <small style="color: #666;">
                            <i class="fas fa-map-marker-alt"></i> 
                            ${parseFloat(location.latitude).toFixed(6)}, ${parseFloat(location.longitude).toFixed(6)}
                        </small>
                    </div>
                `;
                
                marker.bindPopup(popupContent);
                markers.push(marker);
                
            } catch (error) {
                console.error('Error creating marker for location:', location.name, error);
            }
        });
        
        console.log('✅ Markers ditambahkan: ' + markers.length);
        
        // Event click pada peta - hanya satu handler
        map.off('click'); // Hapus event handler sebelumnya
        map.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            
            if (isAddingLocation) {
                // Mode tambah dari peta
                document.getElementById('latInput').value = lat;
                document.getElementById('lngInput').value = lng;
                
                // Tampilkan modal dengan SweetAlert
                Swal.fire({
                    title: 'Konfirmasi Lokasi',
                    html: `Anda memilih lokasi di:<br>
                          <strong>Latitude:</strong> ${lat.toFixed(6)}<br>
                          <strong>Longitude:</strong> ${lng.toFixed(6)}<br><br>
                          Silakan isi detail lokasi di form yang akan muncul.`,
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Lanjutkan',
                    cancelButtonText: 'Pilih Ulang',
                    confirmButtonColor: '#1c5daa',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Tampilkan modal form
                        const modal = new bootstrap.Modal(document.getElementById('lokasiModal'));
                        modal.show();
                    } else {
                        // Biarkan user memilih ulang
                        isAddingLocation = true;
                    }
                });
                
                isAddingLocation = false;
            } else {
                // Mode normal - update form manual
                document.getElementById('latitude').value = lat.toFixed(6);
                document.getElementById('longitude').value = lng.toFixed(6);
                
                // Hapus marker lama
                if (tempMarker) {
                    map.removeLayer(tempMarker);
                }
                
                // Tambahkan marker baru dengan custom icon
                tempMarker = L.marker([lat, lng], {
                    icon: createCustomMarkerIcon('default')
                }).addTo(map);
                    
                tempMarker.bindPopup('Lokasi terpilih<br><small>Klik untuk menghapus</small>')
                         .openPopup();
                    
                // Event untuk menghapus marker saat diklik
                tempMarker.off('click');
                tempMarker.on('click', function() {
                    map.removeLayer(tempMarker);
                    tempMarker = null;
                });
            }
        });
        
        // Sembunyikan loading ketika peta siap
        map.whenReady(function() {
            console.log('✅ Peta siap digunakan - Scroll wheel tidak akan mengubah zoom');
            setTimeout(function() {
                document.getElementById('mapLoading').style.display = 'none';
                mapInitialized = true;
                
                // Pastikan peta di-render dengan benar
                setTimeout(function() {
                    map.invalidateSize();
                }, 100);
            }, 500);
        });
        
    } catch (error) {
        console.error('💥 Error:', error);
        document.getElementById('mapLoading').innerHTML = `
            <div class="text-center text-danger">
                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                <div>Gagal memuat peta</div>
                <small>${error.message}</small>
                <div class="mt-2">
                    <button class="btn btn-sm btn-primary" onclick="reloadMap()">
                        <i class="fas fa-redo me-1"></i> Coba Lagi
                    </button>
                </div>
            </div>
        `;
    }
}

// Fungsi untuk reload peta
function reloadMap() {
    mapInitialized = false;
    document.getElementById('mapLoading').style.display = 'flex';
    setTimeout(initMap, 500);
}

// Fungsi untuk pan ke lokasi
function panToLocation(lat, lng) {
    if (map) {
        map.setView([lat, lng], 16, {
            animate: true,
            duration: 1
        });
        
        // Cari marker dan buka popup
        markers.forEach(marker => {
            const markerLatLng = marker.getLatLng();
            if (Math.abs(markerLatLng.lat - lat) < 0.0001 && 
                Math.abs(markerLatLng.lng - lng) < 0.0001) {
                setTimeout(() => marker.openPopup(), 500);
            }
        });
    }
}

// Konfirmasi hapus dengan SweetAlert
function confirmDelete(id, name) {
    Swal.fire({
        title: 'Hapus Lokasi?',
        html: `Anda yakin ingin menghapus lokasi <strong>"${name}"</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `?hapus=${id}`;
        }
    });
}

// Konfirmasi toggle status dengan SweetAlert
function confirmToggleStatus(e, currentStatus, name) {
    e.preventDefault();
    const url = e.currentTarget.getAttribute('href');
    const action = currentStatus == 1 ? 'menonaktifkan' : 'mengaktifkan';
    
    Swal.fire({
        title: 'Apakah Anda yakin?',
        html: `Anda akan ${action} lokasi <strong>"${name}"</strong>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1c5daa',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Ya, ${action.charAt(0).toUpperCase() + action.slice(1)}`,
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
}

// Konfirmasi hapus semua lokasi
function confirmDeleteAll() {
    const totalLocations = <?php echo count($locations); ?>;
    
    Swal.fire({
        title: 'Hapus Semua Lokasi?',
        html: `Anda yakin ingin menghapus <strong>semua ${totalLocations} lokasi</strong>?<br><br>
              <small class="text-danger">Tindakan ini tidak dapat dibatalkan!</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus Semua!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?hapus_semua=1';
        }
    });
}

// Preview gambar saat upload
function setupImagePreview() {
    const photoInput = document.getElementById('photoInput');
    const previewContainer = document.getElementById('imagePreview');
    const previewImage = document.getElementById('previewImage');
    
    if (photoInput && previewContainer && previewImage) {
        photoInput.addEventListener('change', function() {
            const file = this.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.addEventListener('load', function() {
                    previewImage.src = reader.result;
                    previewContainer.style.display = 'block';
                });
                
                reader.readAsDataURL(file);
            } else {
                previewContainer.style.display = 'none';
            }
        });
    }
}

// Event ketika DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 DOM ready');
    
    // Inisialisasi peta dengan delay untuk memastikan semua element sudah terload
    setTimeout(initMap, 300);
    
    // Setup image preview
    setupImagePreview();
    
    // Refresh map button
    document.getElementById('refreshMapBtn').addEventListener('click', function() {
        if (map) {
            map.invalidateSize();
            Swal.fire({
                title: 'Peta Diperbarui',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
    
    // Fit all markers
    document.getElementById('fitAllBtn').addEventListener('click', function() {
        if (map && markers.length > 0) {
            const group = new L.featureGroup(markers);
            map.fitBounds(group.getBounds(), {
                padding: [20, 20],
                maxZoom: 15,
                animate: true,
                duration: 1
            });
            Swal.fire({
                title: 'Menampilkan Semua Lokasi',
                icon: 'info',
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                title: 'Tidak Ada Lokasi',
                text: 'Belum ada lokasi yang ditambahkan',
                icon: 'warning'
            });
        }
    });
    
    // Add location from map
    document.getElementById('addLocationBtn').addEventListener('click', function() {
        if (!map) {
            Swal.fire({
                title: 'Peta Belum Siap',
                text: 'Tunggu hingga peta selesai dimuat',
                icon: 'warning'
            });
            return;
        }
        
        isAddingLocation = true;
        Swal.fire({
            title: 'Pilih Lokasi di Peta',
            text: 'Klik di mana saja pada peta untuk memilih lokasi baru',
            icon: 'info',
            timer: 3000,
            showConfirmButton: false
        });
    });
    
    // Delete all locations
    document.getElementById('deleteAllBtn').addEventListener('click', function() {
        confirmDeleteAll();
    });
    
    // Event listener untuk tombol hapus di tabel
    document.querySelectorAll('.delete-location-btn').forEach(button => {
        button.addEventListener('click', function() {
            const locationId = this.getAttribute('data-location-id');
            const locationName = this.getAttribute('data-location-name');
            confirmDelete(locationId, locationName);
        });
    });
    
    // Save location from modal
    document.getElementById('saveLokasiBtn').addEventListener('click', function() {
        const form = document.getElementById('lokasiForm');
        const name = document.getElementById('noteInput').value.trim();
        const category = document.getElementById('catInput').value;
        
        if (!name) {
            Swal.fire({
                title: 'Nama Lokasi Kosong',
                text: 'Silakan isi nama lokasi',
                icon: 'warning'
            });
            return;
        }
        
        if (!category) {
            Swal.fire({
                title: 'Kategori Belum Dipilih',
                text: 'Silakan pilih kategori lokasi',
                icon: 'warning'
            });
            return;
        }
        
        const formData = new FormData(form);
        
        // Tampilkan loading
        Swal.fire({
            title: 'Menyimpan Lokasi...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        fetch('peta_admin.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Lokasi berhasil ditambahkan',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                throw new Error('Gagal menyimpan data');
            }
        })
        .catch(error => {
            Swal.fire({
                title: 'Error!',
                text: error.message,
                icon: 'error'
            });
        });
    });
    
    // Form manual submit dengan konfirmasi
    const manualForm = document.getElementById('manualForm');
    if (manualForm) {
        manualForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const name = document.getElementById('name').value.trim();
            const latitude = document.getElementById('latitude').value;
            const longitude = document.getElementById('longitude').value;
            const category = document.getElementById('category').value;
            
            if (!name || !latitude || !longitude || !category) {
                Swal.fire({
                    title: 'Data Belum Lengkap',
                    text: 'Silakan lengkapi semua field yang wajib diisi',
                    icon: 'warning'
                });
                return;
            }
            
            Swal.fire({
                title: 'Tambahkan Lokasi?',
                html: `Anda akan menambahkan lokasi:<br>
                      <strong>${name}</strong><br>
                      <small>${category} - Lat: ${latitude}, Lng: ${longitude}</small>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1c5daa',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Tambahkan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit form
                    this.submit();
                }
            });
        });
    }
});

// Handle window resize dengan debounce
let resizeTimeout;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(function() {
        if (map) {
            map.invalidateSize();
        }
    }, 250);
});

// Pastikan peta di-invalidate saat modal ditutup
document.addEventListener('hidden.bs.modal', function() {
    if (map) {
        setTimeout(function() {
            map.invalidateSize();
        }, 300);
    }
});
</script>

<?php include 'includes/footer.php'; ?>