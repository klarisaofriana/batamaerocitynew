<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

// Konfigurasi upload 2GB
ini_set('upload_max_filesize', '2G');
ini_set('post_max_size', '2G');
ini_set('max_execution_time', 300);
ini_set('max_input_time', 300);

$pesan = '';
$tipe_pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_galeri'])) {
    $judul = dbEscape($_POST['judul']);
    $deskripsi = dbEscape($_POST['deskripsi']);
    $kategori = dbEscape($_POST['kategori']);
    
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $file = $_FILES['foto'];
        $ekstensi_diperbolehkan = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Cek ukuran file (2GB = 2147483648 bytes)
        $max_file_size = 2147483648;
        if ($file['size'] > $max_file_size) {
            $_SESSION['swal'] = [
                'icon' => 'error',
                'title' => 'Error!',
                'text' => 'Ukuran file terlalu besar! Maksimal 2GB.'
            ];
            header("Location: galeri_admin.php");
            exit();
        } elseif (in_array($ekstensi, $ekstensi_diperbolehkan)) {
            $nama_file = uniqid() . '_' . time() . '.' . $ekstensi;
            $target_dir = "../uploads/galeri/";
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . $nama_file;
            
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                $query = "INSERT INTO galeri (judul, deskripsi, kategori, nama_file) 
                         VALUES ('$judul', '$deskripsi', '$kategori', '$nama_file')";
                
                if (dbQuery($query)) {
                    $_SESSION['swal'] = [
                        'icon' => 'success',
                        'title' => 'Berhasil!',
                        'text' => 'Foto berhasil diupload!'
                    ];
                    header("Location: galeri_admin.php");
                    exit();
                } else {
                    $_SESSION['swal'] = [
                        'icon' => 'error',
                        'title' => 'Error!',
                        'text' => 'Terjadi kesalahan database!'
                    ];
                    header("Location: galeri_admin.php");
                    exit();
                }
            } else {
                $_SESSION['swal'] = [
                    'icon' => 'error',
                    'title' => 'Error!',
                    'text' => 'Gagal mengupload file!'
                ];
                header("Location: galeri_admin.php");
                exit();
            }
        } else {
            $_SESSION['swal'] = [
                'icon' => 'error',
                'title' => 'Error!',
                'text' => 'Hanya file JPG, JPEG, PNG, GIF, dan WEBP yang diizinkan!'
            ];
            header("Location: galeri_admin.php");
            exit();
        }
    } else {
        if ($_FILES['foto']['error'] == 1 || $_FILES['foto']['error'] == 2) {
            $_SESSION['swal'] = [
                'icon' => 'error',
                'title' => 'Error!',
                'text' => 'Ukuran file terlalu besar! Maksimal 2GB.'
            ];
            header("Location: galeri_admin.php");
            exit();
        } else {
            $_SESSION['swal'] = [
                'icon' => 'error',
                'title' => 'Error!',
                'text' => 'Pilih file foto!'
            ];
            header("Location: galeri_admin.php");
            exit();
        }
    }
}

if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    $result = dbQuery("SELECT nama_file FROM galeri WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $nama_file = $data['nama_file'];
        
        if (!empty($nama_file) && file_exists("../uploads/galeri/" . $nama_file)) {
            unlink("../uploads/galeri/" . $nama_file);
        }
    }
    
    if (dbQuery("DELETE FROM galeri WHERE id = $id")) {
        $_SESSION['swal'] = [
            'icon' => 'success',
            'title' => 'Berhasil!',
            'text' => 'Foto berhasil dihapus!'
        ];
        header("Location: galeri_admin.php");
        exit();
    } else {
        $_SESSION['swal'] = [
            'icon' => 'error',
            'title' => 'Error!',
            'text' => 'Error menghapus foto!'
        ];
        header("Location: galeri_admin.php");
        exit();
    }
}

$galeri_data = [];
$result_galeri = dbQuery("SELECT * FROM galeri ORDER BY tanggal_upload DESC");
if ($result_galeri && $result_galeri->num_rows > 0) {
    while ($row = $result_galeri->fetch_assoc()) {
        $galeri_data[] = $row;
    }
}

$page_title = "Manajemen Galeri - Batam Aerocity";
include 'includes/header.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
.galeri-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.galeri-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.galeri-image-container {
    height: 200px;
    overflow: hidden;
    position: relative;
}

.galeri-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.galeri-thumbnail {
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

/* KATEGORI BADGE */
.kategori-badge {
    background: linear-gradient(135deg, #f8a01c 0%, #ffb74d 100%);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 10px;
    font-weight: 600;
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

/* RESPONSIVE DESIGN */
@media (max-width: 768px) {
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
}
</style>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Fungsi untuk konfirmasi hapus dengan SweetAlert
function confirmDelete(e) {
    e.preventDefault();
    const url = e.currentTarget.getAttribute('href');
    
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Foto yang dihapus tidak dapat dikembalikan!",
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

// Fungsi untuk menampilkan informasi ukuran file
document.getElementById('fileInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const fileSizeInfo = document.getElementById('fileSizeInfo');
    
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
});

// Tampilkan SweetAlert jika ada session message
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['swal'])): ?>
        Swal.fire({
            icon: '<?php echo $_SESSION['swal']['icon']; ?>',
            title: '<?php echo $_SESSION['swal']['title']; ?>',
            text: '<?php echo $_SESSION['swal']['text']; ?>',
            confirmButtonColor: '#1c5daa'
        });
        <?php unset($_SESSION['swal']); ?>
    <?php endif; ?>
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
                <h5><i class="fas fa-cloud-upload-alt me-2"></i>Upload Foto Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Foto</label>
                        <input type="text" class="form-control" name="judul" required 
                               placeholder="Masukkan judul foto">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <select class="form-select" name="kategori" required>
                            <option value="">Pilih Kategori</option>
                            <option value="kegiatan">Kegiatan</option>
                            <option value="acara">Acara</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control description-textarea" name="deskripsi" required 
                                  placeholder="Masukkan deskripsi foto disini..."></textarea>
                        <div class="form-text">Deskripsi dapat berisi teks panjang untuk menjelaskan foto secara detail</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Foto</label>
                        <input type="file" class="form-control" name="foto" accept="image/*" required id="fileInput">
                        <div class="form-text">Format: JPG, JPEG, PNG, GIF, dan WEBP (Maks. 2GB)</div>
                        <div class="form-text text-muted mt-1" id="fileSizeInfo"></div>
                    </div>
                    <button type="submit" name="tambah_galeri" class="btn btn-primary-custom" id="submitBtn">
                        <i class="fas fa-upload me-2"></i> Upload Foto
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-images me-2"></i>Daftar Foto Galeri</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($galeri_data)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Judul & Kategori</th>
                                    <th>Deskripsi</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($galeri_data as $foto): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $image_path = "../uploads/galeri/" . $foto['nama_file'];
                                        $file_exists = file_exists($image_path);
                                        ?>
                                        <?php if ($file_exists): ?>
                                            <img src="<?php echo $image_path; ?>" 
                                                 class="galeri-thumbnail"
                                                 alt="<?php echo htmlspecialchars($foto['judul']); ?>"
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
                                        <strong class="text-bold-blue"><?php echo htmlspecialchars($foto['judul']); ?></strong><br>
                                        <span class="kategori-badge text-capitalize">
                                            <?php echo $foto['kategori']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(substr($foto['deskripsi'], 0, 50)); ?>
                                            <?php echo strlen($foto['deskripsi']) > 50 ? '...' : ''; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo date('d M Y', strtotime($foto['tanggal_upload'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo $image_path; ?>" 
                                               target="_blank" class="btn btn-outline-primary-custom"
                                               title="Lihat Foto">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?hapus=<?php echo $foto['id']; ?>" 
                                               class="btn btn-delete" 
                                               onclick="confirmDelete(event)"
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
                        <i class="fas fa-images fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada foto di galeri</h5>
                        <p class="text-muted">Mulai dengan mengupload foto pertama Anda</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>