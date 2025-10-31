<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

// Set batas upload yang lebih tinggi
set_time_limit(3600); // 60 menit untuk upload file besar
ini_set('memory_limit', '512M'); // 512MB
ini_set('max_execution_time', 3600);
ini_set('post_max_size', '6144M'); // 6GB (lebih besar dari 5GB untuk overhead)
ini_set('upload_max_filesize', '5120M'); // 5GB untuk video
ini_set('max_input_time', 3600);
ini_set('max_file_uploads', 20);

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$sweetalert = '';

// Fungsi untuk ekstrak ID video YouTube
function extractYouTubeId($url) {
    $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/';
    preg_match($pattern, $url, $matches);
    return isset($matches[1]) ? $matches[1] : null;
}

// Fungsi untuk membuat thumbnail default
function createDefaultThumbnail() {
    $default_thumbnail_path = "../uploads/videos/thumbnails/default_video.jpg";
    if (!file_exists($default_thumbnail_path)) {
        if (!is_dir("../uploads/videos/thumbnails/")) {
            mkdir("../uploads/videos/thumbnails/", 0777, true);
        }
        // Buat thumbnail default sederhana
        $default_image = imagecreate(300, 200);
        $bg_color = imagecolorallocate($default_image, 240, 240, 240);
        $text_color = imagecolorallocate($default_image, 150, 150, 150);
        imagestring($default_image, 5, 80, 90, "VIDEO", $text_color);
        imagejpeg($default_image, $default_thumbnail_path, 80);
        imagedestroy($default_image);
    }
    return "uploads/videos/thumbnails/default_video.jpg";
}

// PROSES TAMBAH VIDEO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_video'])) {
    error_log("DEBUG: Memulai proses upload video");
    
    try {
        // Basic validation
        $title = dbEscape($_POST['title']);
        $description = dbEscape($_POST['description'] ?? '');
        $video_type = dbEscape($_POST['video_type']);
        
        error_log("DEBUG: Title: $title, Type: $video_type");

        if (empty($title) || empty($video_type)) {
            throw new Exception('Judul dan jenis video harus diisi!');
        }
        
        if ($video_type == 'youtube') {
            // PROCESS YOUTUBE VIDEO
            $video_url = dbEscape($_POST['video_url'] ?? '');
            
            if (!filter_var($video_url, FILTER_VALIDATE_URL)) {
                throw new Exception('URL video tidak valid!');
            }
            
            $videoId = extractYouTubeId($video_url);
            if (!$videoId) {
                throw new Exception('URL YouTube tidak valid! Pastikan URL dari YouTube.');
            }
            
            // Process thumbnail - OPSIONAL untuk YouTube
            $db_thumbnail_path = '';
            if (isset($_FILES['thumbnail_youtube']) && $_FILES['thumbnail_youtube']['error'] == 0) {
                $thumbnail_file = $_FILES['thumbnail_youtube'];
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $extension = strtolower(pathinfo($thumbnail_file['name'], PATHINFO_EXTENSION));
                
                if (!in_array($extension, $allowed_extensions)) {
                    throw new Exception('Hanya file JPG, JPEG, PNG, GIF, dan WEBP yang diizinkan untuk thumbnail!');
                }
                
                // PERUBAHAN: Ukuran maksimal thumbnail menjadi 2GB
                if ($thumbnail_file['size'] > (2 * 1024 * 1024 * 1024)) {
                    throw new Exception('Ukuran thumbnail terlalu besar! Maksimal 2GB.');
                }
                
                // Upload thumbnail
                $thumbnail_filename = uniqid() . '_' . time() . '.' . $extension;
                $thumbnail_target_dir = "../uploads/videos/thumbnails/";
                
                if (!is_dir($thumbnail_target_dir)) {
                    mkdir($thumbnail_target_dir, 0777, true);
                }
                
                $thumbnail_target_file = $thumbnail_target_dir . $thumbnail_filename;
                
                if (move_uploaded_file($thumbnail_file['tmp_name'], $thumbnail_target_file)) {
                    $db_thumbnail_path = "uploads/videos/thumbnails/" . $thumbnail_filename;
                } else {
                    throw new Exception('Gagal mengupload thumbnail!');
                }
            }
            
            // Jika tidak ada thumbnail yang diupload, buat default
            if (empty($db_thumbnail_path)) {
                $db_thumbnail_path = createDefaultThumbnail();
            }
            
            // Insert to database
            $query = "INSERT INTO videos (title, description, video_id, thumbnail, video_type, created_by) 
                     VALUES ('$title', '$description', '$videoId', '$db_thumbnail_path', 'youtube', {$_SESSION['user_id']})";
            
            error_log("DEBUG: Query YouTube: $query");
            
            if (dbQuery($query)) {
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Video YouTube berhasil ditambahkan!',
                    'icon' => 'success'
                ];
                error_log("DEBUG: YouTube video berhasil ditambahkan");
                header("Location: videos.php");
                exit();
            } else {
                // Cleanup if failed
                if (!empty($db_thumbnail_path) && $db_thumbnail_path != "uploads/videos/thumbnails/default_video.jpg") {
                    @unlink("../" . $db_thumbnail_path);
                }
                throw new Exception('Gagal menyimpan data ke database!');
            }
            
        } else if ($video_type == 'local') {
            // PROCESS LOCAL VIDEO
            error_log("DEBUG: Memproses video lokal");
            
            if (!isset($_FILES['video_file']) || $_FILES['video_file']['error'] != 0) {
                $error_msg = "Pilih file video!";
                if (isset($_FILES['video_file']['error'])) {
                    switch ($_FILES['video_file']['error']) {
                        case UPLOAD_ERR_INI_SIZE:
                        case UPLOAD_ERR_FORM_SIZE:
                            $error_msg = "Ukuran file terlalu besar! Maksimal 5GB.";
                            break;
                        case UPLOAD_ERR_PARTIAL:
                            $error_msg = "File hanya terupload sebagian!";
                            break;
                        case UPLOAD_ERR_NO_FILE:
                            $error_msg = "Tidak ada file yang dipilih!";
                            break;
                        case UPLOAD_ERR_NO_TMP_DIR:
                            $error_msg = "Folder temporary tidak ditemukan!";
                            break;
                        case UPLOAD_ERR_CANT_WRITE:
                            $error_msg = "Gagal menulis file ke disk! Periksa permission folder.";
                            break;
                        case UPLOAD_ERR_EXTENSION:
                            $error_msg = "Upload dihentikan oleh extension PHP!";
                            break;
                    }
                }
                throw new Exception($error_msg);
            }
            
            $video_file = $_FILES['video_file'];
            error_log("DEBUG: File video - Name: " . $video_file['name'] . ", Size: " . $video_file['size']);
            
            // Validate video file
            $allowed_video_extensions = ['mp4', 'mpeg', 'mov', 'avi', 'mkv', 'webm', 'flv', 'wmv', '3gp'];
            $video_extension = strtolower(pathinfo($video_file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($video_extension, $allowed_video_extensions)) {
                throw new Exception("Format video tidak didukung! Format yang didukung: MP4, MPEG, MOV, AVI, MKV, WEBM, FLV, WMV, 3GP");
            }
            
            // PERUBAHAN: Validasi ukuran file (maksimal 5GB)
            $max_video_size = 5 * 1024 * 1024 * 1024; // 5GB
            if ($video_file['size'] > $max_video_size) {
                throw new Exception("Ukuran file video terlalu besar! Maksimal: 5GB");
            }
            
            if ($video_file['size'] == 0) {
                throw new Exception('File video kosong atau corrupt!');
            }
            
            // Upload video file
            $video_filename = uniqid() . '_' . time() . '.' . $video_extension;
            $video_target_dir = "../uploads/videos/local/";
            
            if (!is_dir($video_target_dir)) {
                mkdir($video_target_dir, 0777, true);
            }
            
            $video_target_file = $video_target_dir . $video_filename;
            error_log("DEBUG: Target file: $video_target_file");
            
            // Cek space disk tersedia
            $free_space = disk_free_space($video_target_dir);
            if ($free_space < $video_file['size']) {
                throw new Exception("Space disk tidak cukup! Diperlukan: " . round($video_file['size']/1024/1024/1024, 2) . "GB, Tersedia: " . round($free_space/1024/1024/1024, 2) . "GB");
            }
            
            if (move_uploaded_file($video_file['tmp_name'], $video_target_file)) {
                $db_video_path = "uploads/videos/local/" . $video_filename;
                error_log("DEBUG: File video berhasil diupload: $db_video_path");
                
                // Process thumbnail (optional)
                $db_thumbnail_path = '';
                if (isset($_FILES['thumbnail_local']) && $_FILES['thumbnail_local']['error'] == 0) {
                    $thumbnail_file = $_FILES['thumbnail_local'];
                    $allowed_thumb_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff'];
                    $thumb_extension = strtolower(pathinfo($thumbnail_file['name'], PATHINFO_EXTENSION));
                    
                    // PERUBAHAN: Ukuran maksimal thumbnail menjadi 2GB
                    $max_thumb_size = 2 * 1024 * 1024 * 1024; // 2GB
                    
                    if (in_array($thumb_extension, $allowed_thumb_extensions)) {
                        if ($thumbnail_file['size'] <= $max_thumb_size) {
                            $thumbnail_filename = uniqid() . '_' . time() . '.' . $thumb_extension;
                            $thumbnail_target_dir = "../uploads/videos/thumbnails/";
                            
                            if (!is_dir($thumbnail_target_dir)) {
                                mkdir($thumbnail_target_dir, 0777, true);
                            }
                            
                            $thumbnail_target_file = $thumbnail_target_dir . $thumbnail_filename;
                            
                            if (move_uploaded_file($thumbnail_file['tmp_name'], $thumbnail_target_file)) {
                                $db_thumbnail_path = "uploads/videos/thumbnails/" . $thumbnail_filename;
                            }
                        } else {
                            error_log("DEBUG: Thumbnail terlalu besar: " . $thumbnail_file['size']);
                        }
                    }
                }
                
                // Use default thumbnail if none provided
                if (empty($db_thumbnail_path)) {
                    $db_thumbnail_path = createDefaultThumbnail();
                }
                
                $file_size = $video_file['size'];
                
                // Insert to database
                $query = "INSERT INTO videos (title, description, video_id, thumbnail, video_type, file_size, created_by) 
                         VALUES ('$title', '$description', '$db_video_path', '$db_thumbnail_path', 'local', $file_size, {$_SESSION['user_id']})";
                
                error_log("DEBUG: Query local video: $query");
                
                if (dbQuery($query)) {
                    $_SESSION['swal'] = [
                        'title' => 'Berhasil!',
                        'text' => 'Video lokal berhasil diupload! (' . round($file_size/1024/1024/1024, 2) . ' GB)',
                        'icon' => 'success'
                    ];
                    error_log("DEBUG: Video lokal berhasil diupload dan disimpan");
                    header("Location: videos.php");
                    exit();
                } else {
                    // Cleanup if failed
                    @unlink($video_target_file);
                    if (!empty($db_thumbnail_path) && $db_thumbnail_path != "uploads/videos/thumbnails/default_video.jpg") {
                        @unlink("../" . $db_thumbnail_path);
                    }
                    throw new Exception('Gagal menyimpan data ke database!');
                }
            } else {
                error_log("DEBUG: Gagal move_uploaded_file");
                throw new Exception('Gagal mengupload file video! Pastikan folder uploads memiliki permission yang tepat.');
            }
        }
        
    } catch (Exception $e) {
        error_log("DEBUG: Error: " . $e->getMessage());
        $_SESSION['swal'] = [
            'title' => 'Error!',
            'text' => $e->getMessage(),
            'icon' => 'error'
        ];
    }
}

// PROSES HAPUS VIDEO
if (isset($_GET['hapus'])) {
    try {
        $id = intval($_GET['hapus']);
        
        // Get video data
        $result = dbQuery("SELECT title, thumbnail, video_id, video_type FROM videos WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $video_title = $data['title'];
            $thumbnail_path = $data['thumbnail'];
            $video_path = $data['video_id'];
            $video_type = $data['video_type'];
            
            // Delete files
            if (!empty($thumbnail_path) && file_exists("../" . $thumbnail_path) && $thumbnail_path != "uploads/videos/thumbnails/default_video.jpg") {
                @unlink("../" . $thumbnail_path);
            }
            
            if ($video_type == 'local' && !empty($video_path) && file_exists("../" . $video_path)) {
                @unlink("../" . $video_path);
            }
        }
        
        if (dbQuery("DELETE FROM videos WHERE id = $id")) {
            $_SESSION['swal'] = [
                'title' => 'Berhasil!',
                'text' => "Video \"$video_title\" berhasil dihapus!",
                'icon' => 'success'
            ];
        } else {
            throw new Exception('Error menghapus video!');
        }
        
    } catch (Exception $e) {
        $_SESSION['swal'] = [
            'title' => 'Error!',
            'text' => $e->getMessage(),
            'icon' => 'error'
        ];
    }
    header("Location: videos.php");
    exit();
}

// Ambil data notifikasi
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

// Ambil data videos
$videos_data = [];
$result_videos = dbQuery("SELECT * FROM videos ORDER BY created_at DESC");
if ($result_videos && $result_videos->num_rows > 0) {
    while ($row = $result_videos->fetch_assoc()) {
        if ($row['video_type'] == 'youtube') {
            $row['embed_url'] = "https://www.youtube.com/embed/" . $row['video_id'];
            $row['play_url'] = "https://www.youtube.com/watch?v=" . $row['video_id'];
        } else {
            $row['embed_url'] = "../" . $row['video_id'];
            $row['play_url'] = "../" . $row['video_id'];
        }
        $videos_data[] = $row;
    }
}

$page_title = "Manajemen Video - Batam Aerocity";
include 'includes/header.php';
?>

<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
:root {
    --primary-blue: #1c5daa;
    --primary-blue-dark: #144a8c;
    --primary-blue-light: #2a75d8;
    --accent-yellow: #f8a01c;
    --accent-yellow-dark: #e69500;
    --accent-yellow-light: #ffb74d;
}

.video-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
}

.video-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.video-thumbnail-container {
    height: 200px;
    overflow: hidden;
    position: relative;
    background: #f8f9fa;
}

.video-thumbnail {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.video-thumbnail-small {
    width: 80px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
}

.btn-primary-custom {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-primary-custom:hover {
    background: linear-gradient(135deg, var(--primary-blue-dark) 0%, var(--primary-blue) 100%);
    color: white;
}

.modal-video {
    width: 100%;
    height: 400px;
    border: none;
    border-radius: 8px;
}

.video-type-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    font-size: 0.75rem;
    padding: 4px 8px;
    z-index: 2;
}

.play-btn-container {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 3;
}

.play-btn {
    background: rgba(220, 53, 69, 0.95);
    border: none;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.play-btn:hover {
    background: rgba(220, 53, 69, 1);
    transform: scale(1.1);
}

.play-btn i {
    color: white;
    font-size: 20px;
    margin-left: 3px;
}

.thumbnail-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.3));
    opacity: 0;
    transition: opacity 0.3s ease;
}

.video-card:hover .thumbnail-overlay {
    opacity: 1;
}

.video-type-section {
    display: none;
}

.video-type-section.active {
    display: block;
}

.preview-description {
    line-height: 1.6;
    max-height: 4.8em;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    line-clamp: 3;
    box-orient: vertical;
}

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
    border-top: 5px solid var(--primary-blue);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.file-size-info {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 5px;
}

/* WARNA BIRU YANG SAMA DENGAN PASSWORD REQUIREMENTS */
.alert-info {
    background: #e3f2fd !important;
    border: 1px solid #bbdefb !important;
    border-radius: 8px !important;
    padding: 15px !important;
    margin-bottom: 20px !important;
    font-size: 14px !important;
    border-left: 4px solid var(--primary-blue) !important;
}

.alert-info strong {
    color: var(--primary-blue) !important;
    display: flex !important;
    align-items: center !important;
    margin-bottom: 8px !important;
    font-size: 15px !important;
}

.alert-info ul {
    margin-bottom: 0 !important;
    padding-left: 16px !important;
    font-size: 14px !important;
}

.description-textarea {
    min-height: 120px;
    resize: vertical;
    border-radius: 10px;
}

.upload-info-box {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px dashed #dee2e6;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    margin: 15px 0;
}

.upload-info-box i {
    font-size: 3rem;
    color: var(--primary-blue);
    margin-bottom: 15px;
}

.upload-info-box h5 {
    color: var(--primary-blue);
    margin-bottom: 10px;
}

.upload-info-box p {
    color: #6c757d;
    margin: 0;
}

/* Tambahan styling untuk konsistensi warna */
.form-control:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.15);
}

.nav-tabs .nav-link.active {
    color: var(--primary-blue);
}

.nav-tabs .nav-link.active i {
    color: var(--primary-blue);
}

.nav-tabs .nav-link::before {
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--accent-yellow) 100%);
}

/* Styling untuk tombol delete */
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

/* Styling untuk tombol play */
.btn-play {
    background: #1c5daa;
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.btn-play:hover {
    background: #1c5daa;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px #1c5daa;
    color: white;
}

/* Progress bar untuk upload */
.upload-progress {
    display: none;
    margin-top: 10px;
}

.progress-bar {
    transition: width 0.3s ease;
}
</style>

<script>
// Fungsi untuk konfirmasi hapus dengan SweetAlert
function confirmDelete(e) {
    e.preventDefault();
    const url = e.currentTarget.getAttribute('href');
    
    Swal.fire({
        title: 'Hapus Video?',
        html: `Apakah Anda yakin ingin menghapus video ini?`,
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

<?php if (isset($swal_data)): ?>
document.addEventListener('DOMContentLoaded', function() {
    showAlert('<?php echo $swal_data['title']; ?>', '<?php echo $swal_data['text']; ?>', '<?php echo $swal_data['icon']; ?>');
});
<?php endif; ?>

function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    return true;
}

function formatFileSize(bytes) {
    if (bytes >= 1073741824) {
        return (bytes / 1073741824).toFixed(2) + ' GB';
    } else if (bytes >= 1048576) {
        return (bytes / 1048576).toFixed(2) + ' MB';
    } else if (bytes >= 1024) {
        return (bytes / 1024).toFixed(2) + ' KB';
    } else {
        return bytes + ' bytes';
    }
}

function validateForm() {
    const videoType = document.getElementById('videoType').value;
    
    if (videoType === 'local') {
        const videoFile = document.querySelector('[name="video_file"]');
        if (videoFile.files.length === 0) {
            Swal.fire({
                title: 'Peringatan!',
                text: 'Pilih file video terlebih dahulu!',
                icon: 'warning',
                confirmButtonColor: '#1c5daa'
            });
            return false;
        }
        
        const fileSize = videoFile.files[0].size;
        const maxSize = 5 * 1024 * 1024 * 1024; // 5GB
        
        if (fileSize > maxSize) {
            Swal.fire({
                title: 'File Terlalu Besar!',
                html: `Ukuran file: <strong>${formatFileSize(fileSize)}</strong><br>Maksimal: <strong>5 GB</strong>`,
                icon: 'error',
                confirmButtonColor: '#1c5daa'
            });
            return false;
        }
    } else if (videoType === 'youtube') {
        const youtubeUrl = document.querySelector('[name="video_url"]');
        if (!youtubeUrl.value) {
            Swal.fire({
                title: 'Peringatan!',
                text: 'Masukkan URL YouTube terlebih dahulu!',
                icon: 'warning',
                confirmButtonColor: '#1c5daa'
            });
            return false;
        }
    }
    
    // Validasi thumbnail size untuk semua jenis video
    const thumbnailFile = document.querySelector('#thumbnailYoutubeInput, #thumbnailLocalInput');
    if (thumbnailFile && thumbnailFile.files.length > 0) {
        const thumbSize = thumbnailFile.files[0].size;
        const maxThumbSize = 2 * 1024 * 1024 * 1024; // 2GB
        
        if (thumbSize > maxThumbSize) {
            Swal.fire({
                title: 'Thumbnail Terlalu Besar!',
                html: `Ukuran thumbnail: <strong>${formatFileSize(thumbSize)}</strong><br>Maksimal: <strong>2 GB</strong>`,
                icon: 'error',
                confirmButtonColor: '#1c5daa'
            });
            return false;
        }
    }
    
    // Tampilkan loading
    showLoading();
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const videoType = document.getElementById('videoType');
    const youtubeSection = document.getElementById('youtubeSection');
    const localSection = document.getElementById('localSection');
    const videoFileInput = document.getElementById('videoFileInput');
    const fileSizeInfo = document.getElementById('fileSizeInfo');
    const thumbnailYoutubeInput = document.getElementById('thumbnailYoutubeInput');
    const thumbnailLocalInput = document.getElementById('thumbnailLocalInput');
    const thumbnailYoutubeSizeInfo = document.getElementById('thumbnailYoutubeSizeInfo');
    const thumbnailLocalSizeInfo = document.getElementById('thumbnailLocalSizeInfo');
    
    function toggleVideoSections() {
        youtubeSection.classList.remove('active');
        localSection.classList.remove('active');
        
        if (videoType.value === 'youtube') {
            youtubeSection.classList.add('active');
            document.querySelector('[name="video_url"]').required = true;
            document.querySelector('[name="video_file"]').required = false;
        } else if (videoType.value === 'local') {
            localSection.classList.add('active');
            document.querySelector('[name="video_file"]').required = true;
            document.querySelector('[name="video_url"]').required = false;
        }
    }
    
    videoType.addEventListener('change', toggleVideoSections);
    
    // Video file size info
    if (videoFileInput) {
        videoFileInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const file = this.files[0];
                const maxSize = 5 * 1024 * 1024 * 1024; // 5GB
                
                fileSizeInfo.textContent = `Ukuran file: ${formatFileSize(file.size)}`;
                
                if (file.size > maxSize) {
                    fileSizeInfo.innerHTML = `Ukuran file: <strong class="text-danger">${formatFileSize(file.size)}</strong> - <span class="text-danger">Terlalu besar! Maksimal 5GB</span>`;
                } else {
                    fileSizeInfo.innerHTML = `Ukuran file: <strong class="text-success">${formatFileSize(file.size)}</strong> - <span class="text-success">OK</span>`;
                }
            } else {
                fileSizeInfo.textContent = '';
            }
        });
    }
    
    // Thumbnail YouTube size info
    if (thumbnailYoutubeInput) {
        thumbnailYoutubeInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const file = this.files[0];
                const maxSize = 2 * 1024 * 1024 * 1024; // 2GB
                
                thumbnailYoutubeSizeInfo.textContent = `Ukuran thumbnail: ${formatFileSize(file.size)}`;
                
                if (file.size > maxSize) {
                    thumbnailYoutubeSizeInfo.innerHTML = `Ukuran thumbnail: <strong class="text-danger">${formatFileSize(file.size)}</strong> - <span class="text-danger">Terlalu besar! Maksimal 2GB</span>`;
                } else {
                    thumbnailYoutubeSizeInfo.innerHTML = `Ukuran thumbnail: <strong class="text-success">${formatFileSize(file.size)}</strong> - <span class="text-success">OK</span>`;
                }
            } else {
                thumbnailYoutubeSizeInfo.textContent = '';
            }
        });
    }
    
    // Thumbnail Local size info
    if (thumbnailLocalInput) {
        thumbnailLocalInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const file = this.files[0];
                const maxSize = 2 * 1024 * 1024 * 1024; // 2GB
                
                thumbnailLocalSizeInfo.textContent = `Ukuran thumbnail: ${formatFileSize(file.size)}`;
                
                if (file.size > maxSize) {
                    thumbnailLocalSizeInfo.innerHTML = `Ukuran thumbnail: <strong class="text-danger">${formatFileSize(file.size)}</strong> - <span class="text-danger">Terlalu besar! Maksimal 2GB</span>`;
                } else {
                    thumbnailLocalSizeInfo.innerHTML = `Ukuran thumbnail: <strong class="text-success">${formatFileSize(file.size)}</strong> - <span class="text-success">OK</span>`;
                }
            } else {
                thumbnailLocalSizeInfo.textContent = '';
            }
        });
    }
    
    toggleVideoSections();
    
    // Video modal functionality
    const videoModal = new bootstrap.Modal(document.getElementById('videoModal'));
    const videoPlayer = document.getElementById('videoPlayer');
    const localVideoPlayer = document.getElementById('localVideoPlayer');
    const videoModalLabel = document.getElementById('videoModalLabel');
    
    document.querySelectorAll('.play-video-btn').forEach(button => {
        button.addEventListener('click', function() {
            const videoUrl = this.getAttribute('data-video-url');
            const videoTitle = this.getAttribute('data-video-title');
            const videoType = this.getAttribute('data-video-type');
            
            videoPlayer.style.display = 'none';
            localVideoPlayer.style.display = 'none';
            
            if (videoType === 'youtube') {
                videoPlayer.src = videoUrl;
                videoPlayer.style.display = 'block';
            } else {
                localVideoPlayer.src = videoUrl;
                localVideoPlayer.style.display = 'block';
            }
            
            videoModalLabel.textContent = videoTitle;
            videoModal.show();
        });
    });
    
    document.getElementById('videoModal').addEventListener('hidden.bs.modal', function () {
        videoPlayer.src = '';
        localVideoPlayer.src = '';
    });
    
    // Delete confirmation dengan event listener untuk semua tombol delete
    document.querySelectorAll('.delete-video-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            confirmDelete(e);
        });
    });
});
</script>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
    <div class="text-white mt-3">Memproses video, harap tunggu...</div>
</div>

<!-- Video Modal -->
<div class="modal fade" id="videoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="videoModalLabel">Putar Video</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <iframe class="modal-video" id="videoPlayer" src="" allowfullscreen style="display: none;"></iframe>
                <video controls class="modal-video" id="localVideoPlayer" style="display: none;"></video>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-plus-circle me-2"></i>Tambah Video Baru</h5>
            </div>
            <div class="card-body">
                <!-- INFO BOX DENGAN WARNA BIRU YANG SAMA DENGAN PASSWORD REQUIREMENTS -->
                <div class="alert-info">
                    <strong><i class="fas fa-info-circle me-2"></i>Info Upload Video:</strong>
                    <ul style="margin-top: 10px; margin-bottom: 0;">
                        <li><strong>Maksimal ukuran file video: 5GB</strong></li>
                        <li><strong>Maksimal ukuran thumbnail: 2GB</strong></li>
                        <li>Format video yang didukung: MP4, MPEG, MOV, AVI, MKV, WEBM, FLV, WMV, 3GP</li>
                        <li>Format thumbnail yang didukung: JPG, JPEG, PNG, GIF, WEBP, BMP, TIFF</li>
                        <li>Thumbnail bersifat <strong>opsional</strong> - sistem akan membuat thumbnail default jika tidak diupload</li>
                        <li>Untuk upload optimal, pastikan koneksi internet stabil dan space disk mencukupi</li>
                    </ul>
                </div>
                <form method="POST" enctype="multipart/form-data" id="videoForm" onsubmit="return validateForm()">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Video</label>
                        <input type="text" class="form-control" name="title" required placeholder="Masukkan judul video">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control description-textarea" name="description" rows="5" placeholder="Masukkan deskripsi video disini..."></textarea>
                        <div class="form-text">Deskripsi dapat berisi teks panjang untuk menjelaskan video secara detail</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Video</label>
                        <select class="form-select" name="video_type" id="videoType" required>
                            <option value="">Pilih Jenis Video</option>
                            <option value="youtube">YouTube</option>
                            <option value="local">Upload Video Lokal</option>
                        </select>
                    </div>
                    
                    <!-- YouTube Section -->
                    <div class="video-type-section" id="youtubeSection">
                        <div class="upload-info-box">
                            <i class="fab fa-youtube"></i>
                            <h5>Video YouTube</h5>
                            <p class="text-muted">Masukkan URL video YouTube untuk ditampilkan</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">URL Video YouTube</label>
                            <input type="url" class="form-control" name="video_url" placeholder="https://www.youtube.com/watch?v=...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Thumbnail Video (Opsional)</label>
                            <input type="file" class="form-control" name="thumbnail_youtube" accept="image/*" id="thumbnailYoutubeInput">
                            <div class="form-text">Format: JPG, JPEG, PNG, GIF, WEBP, BMP, TIFF (Maks. 2GB)</div>
                            <div class="file-size-info" id="thumbnailYoutubeSizeInfo"></div>
                        </div>
                    </div>
                    
                    <!-- Local Video Section -->
                    <div class="video-type-section" id="localSection">
                        <div class="upload-info-box">
                            <i class="fas fa-upload"></i>
                            <h5>Upload Video Lokal</h5>
                            <p class="text-muted">Upload video dari komputer Anda (maksimal 5GB)</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">File Video</label>
                            <input type="file" class="form-control" name="video_file" accept="video/*" id="videoFileInput">
                            <div class="form-text">Format: MP4, MPEG, MOV, AVI, MKV, WEBM, FLV, WMV, 3GP (Maks. 5GB)</div>
                            <div class="file-size-info" id="fileSizeInfo"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Thumbnail Video (Opsional)</label>
                            <input type="file" class="form-control" name="thumbnail_local" accept="image/*" id="thumbnailLocalInput">
                            <div class="form-text">Kosongkan untuk menggunakan thumbnail default (Maks. 2GB)</div>
                            <div class="file-size-info" id="thumbnailLocalSizeInfo"></div>
                        </div>
                    </div>
                    
                    <button type="submit" name="tambah_video" class="btn btn-primary-custom">
                        <i class="fas fa-plus-circle me-2"></i> Tambah Video
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Daftar Video</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($videos_data)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Thumbnail</th>
                                    <th>Judul & Sumber</th>
                                    <th>Info</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($videos_data as $video): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($video['thumbnail']) && file_exists("../" . $video['thumbnail'])): ?>
                                            <img src="../<?php echo $video['thumbnail']; ?>" class="video-thumbnail-small" alt="<?php echo htmlspecialchars($video['title']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 80px; height: 60px;">
                                                <i class="fas fa-video text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($video['title']); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo !empty($video['description']) ? htmlspecialchars($video['description']) : '<em class="text-muted">Tidak ada deskripsi</em>'; ?>
                                        </small>
                                        <div class="video-source mt-1">
                                            <small>
                                                <i class="fas <?php echo $video['video_type'] == 'youtube' ? 'fa-youtube text-danger' : 'fa-file-video text-primary'; ?>"></i>
                                                <?php echo $video['video_type'] == 'youtube' ? 'YouTube' : 'Video Lokal'; ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <small>
                                            <i class="fas fa-eye"></i> <?php echo $video['view_count'] ?? 0; ?> views
                                            <?php if ($video['video_type'] == 'local' && isset($video['file_size'])): ?>
                                            <br>
                                            <i class="fas fa-hdd"></i> 
                                            <?php 
                                                $file_size = $video['file_size'];
                                                echo $file_size >= 1073741824 ? round($file_size/1073741824, 2) . ' GB' : round($file_size/1048576, 2) . ' MB';
                                            ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-play play-video-btn"
                                                    data-video-type="<?php echo $video['video_type']; ?>"
                                                    data-video-url="<?php echo htmlspecialchars($video['play_url']); ?>"
                                                    data-video-title="<?php echo htmlspecialchars($video['title']); ?>">
                                                <i class="fas fa-play"></i>
                                            </button>
                                            <a href="?hapus=<?php echo $video['id']; ?>" 
                                               class="btn btn-delete delete-video-btn"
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
                        <i class="fas fa-video fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada video</h5>
                        <p class="text-muted">Mulai dengan menambahkan video pertama Anda</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>