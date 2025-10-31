<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

$pesan = '';
$tipe_pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_fasilitas'])) {
    $name = dbEscape($_POST['name']);
    $description = dbEscape($_POST['description']);
    $link = dbEscape($_POST['link']);
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $file = $_FILES['image'];
        $ekstensi_diperbolehkan = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($ekstensi, $ekstensi_diperbolehkan)) {
            // Cek ukuran file (maksimal 2GB)
            if ($file['size'] > 2 * 1024 * 1024 * 1024) { // 2GB dalam bytes
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Ukuran file terlalu besar! Maksimal 2GB.',
                    'icon' => 'error'
                ];
            } else {
                $nama_file = uniqid() . '_' . time() . '.' . $ekstensi;
                $target_dir = "../uploads/fasilitas/";
                
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $target_file = $target_dir . $nama_file;
                
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    $db_image_path = "uploads/fasilitas/" . $nama_file;
                    $query = "INSERT INTO facilities (name, description, image_path, link) 
                             VALUES ('$name', '$description', '$db_image_path', '$link')";
                    
                    if (dbQuery($query)) {
                        $_SESSION['swal'] = [
                            'title' => 'Berhasil!',
                            'text' => 'Fasilitas berhasil ditambahkan!',
                            'icon' => 'success'
                        ];
                        header("Location: facilities.php");
                        exit();
                    } else {
                        $_SESSION['swal'] = [
                            'title' => 'Error!',
                            'text' => 'Terjadi kesalahan database!',
                            'icon' => 'error'
                        ];
                    }
                } else {
                    $_SESSION['swal'] = [
                        'title' => 'Error!',
                        'text' => 'Gagal mengupload file!',
                        'icon' => 'error'
                    ];
                }
            }
        } else {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => 'Hanya file JPG, JPEG, PNG, GIF, dan WEBP yang diizinkan!',
                'icon' => 'error'
            ];
        }
    } else {
        $_SESSION['swal'] = [
            'title' => 'Error!',
            'text' => 'Pilih file gambar!',
            'icon' => 'error'
        ];
    }
}

if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Get fasilitas data untuk notifikasi
    $result = dbQuery("SELECT name, image_path FROM facilities WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $fasilitas_name = $data['name'];
        $image_path = $data['image_path'];
        
        if (!empty($image_path) && file_exists("../" . $image_path)) {
            unlink("../" . $image_path);
        }
    }
    
    if (dbQuery("DELETE FROM facilities WHERE id = $id")) {
        $_SESSION['swal'] = [
            'title' => 'Berhasil!',
            'text' => "Fasilitas \"$fasilitas_name\" berhasil dihapus!",
            'icon' => 'success'
        ];
    } else {
        $_SESSION['swal'] = [
            'title' => 'Error!',
            'text' => 'Error menghapus fasilitas!',
            'icon' => 'error'
        ];
    }
    header("Location: facilities.php");
    exit();
}

if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

$fasilitas_data = [];
$result_fasilitas = dbQuery("SELECT * FROM facilities ORDER BY created_at DESC");
if ($result_fasilitas && $result_fasilitas->num_rows > 0) {
    while ($row = $result_fasilitas->fetch_assoc()) {
        $fasilitas_data[] = $row;
    }
}

$page_title = "Manajemen Fasilitas - Batam Aerocity";
include 'includes/header.php';
?>

<style>
.fasilitas-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.fasilitas-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.fasilitas-image-container {
    height: 200px;
    overflow: hidden;
    position: relative;
}

.fasilitas-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.fasilitas-thumbnail {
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

.btn-link {
    background: #1c5daa;
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.btn-link:hover {
    background: #1c5daa;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px #1c5daa;
    color: white;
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
</style>

<!-- Include SweetAlert CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Fungsi untuk konfirmasi hapus dengan SweetAlert
function confirmDelete(e) {
    e.preventDefault();
    const url = e.currentTarget.getAttribute('href');
    
    Swal.fire({
        title: 'Hapus Fasilitas?',
        html: `Apakah Anda yakin ingin menghapus fasilitas ini?`,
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

// Fungsi untuk menampilkan loading
function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    return true;
}

// Tampilkan notifikasi jika ada data notifikasi dari session
<?php if (isset($swal_data)): ?>
document.addEventListener('DOMContentLoaded', function() {
    showAlert('<?php echo $swal_data['title']; ?>', '<?php echo $swal_data['text']; ?>', '<?php echo $swal_data['icon']; ?>');
});
<?php endif; ?>

// Event listeners untuk konfirmasi
document.addEventListener('DOMContentLoaded', function() {
    // Delete confirmation
    document.querySelectorAll('.delete-fasilitas-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            confirmDelete(e);
        });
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
                <h5><i class="fas fa-plus-circle me-2"></i>Tambah Fasilitas Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="formTambahFasilitas">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Fasilitas</label>
                        <input type="text" class="form-control" name="name" required 
                               placeholder="Masukkan nama fasilitas">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control description-textarea" name="description" rows="5" 
                                  placeholder="Masukkan deskripsi fasilitas disini..." required></textarea>
                        <div class="form-text">Deskripsi dapat berisi teks panjang untuk menjelaskan fasilitas secara detail</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Link</label>
                        <input type="url" class="form-control" name="link" 
                               placeholder="https://..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Gambar Fasilitas</label>
                        <input type="file" class="form-control" name="image" accept="image/*" required>
                        <div class="form-text">Format: JPG, JPEG, PNG, GIF, dan WEBP (Maks. 2GB)</div>
                    </div>
                    <button type="submit" name="tambah_fasilitas" class="btn btn-primary-custom">
                        <i class="fas fa-plus-circle me-2"></i> Tambah Fasilitas
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Daftar Fasilitas</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($fasilitas_data)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Nama</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fasilitas_data as $fasilitas): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $image_path = $fasilitas['image_path'] ?? '';
                                        $full_image_path = !empty($image_path) ? "../" . $image_path : '';
                                        ?>
                                        <?php if (!empty($image_path) && file_exists($full_image_path)): ?>
                                            <img src="<?php echo $full_image_path; ?>" 
                                                 class="fasilitas-thumbnail"
                                                 alt="<?php echo htmlspecialchars($fasilitas['name']); ?>"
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
                                        <strong><?php echo htmlspecialchars($fasilitas['name']); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(substr($fasilitas['description'], 0, 50)); ?>
                                            <?php echo strlen($fasilitas['description']) > 50 ? '...' : ''; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo htmlspecialchars($fasilitas['link']); ?>" 
                                               target="_blank" class="btn btn-link"
                                               title="Kunjungi Link">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                            <a href="?hapus=<?php echo $fasilitas['id']; ?>" 
                                               class="btn btn-delete delete-fasilitas-btn" 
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
                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada fasilitas</h5>
                        <p class="text-muted">Mulai dengan menambahkan fasilitas pertama Anda</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>