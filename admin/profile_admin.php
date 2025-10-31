<?php
// FIX PRETTY PRINT - CLEAN OUTPUT BUFFER
if (ob_get_level()) ob_clean();
ob_start();

require_once 'includes/auth-check.php';
require_once '../koneksi.php';

$page_title = "Profil Admin - Batam Aerocity";

// Function to handle file upload - FIXED FOR 2GB
function handleAvatarUpload($file, $admin_id) {
    // Set limits for large files
    ini_set('memory_limit', '512M');
    ini_set('max_execution_time', 300);
    ini_set('post_max_size', '2G');
    ini_set('upload_max_filesize', '2G');
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $max_size = 2 * 1024 * 1024 * 1024; // 2GB
    
    // Check upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi batas server)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi batas form)',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan extension'
        ];
        return ['success' => false, 'message' => $upload_errors[$file['error']] ?? 'Error upload tidak diketahui'];
    }
    
    // Check file size - FIXED FOR 2GB
    if ($file['size'] > $max_size) {
        $max_size_gb = round($max_size / (1024 * 1024 * 1024), 2);
        $file_size_gb = round($file['size'] / (1024 * 1024 * 1024), 2);
        return ['success' => false, 'message' => "Ukuran file terlalu besar. Maksimal {$max_size_gb}GB. File Anda: {$file_size_gb}GB"];
    }
    
    if ($file['size'] == 0) {
        return ['success' => false, 'message' => 'File kosong atau corrupt'];
    }
    
    // Check file type dengan MIME detection yang lebih baik
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.'];
    }
    
    // Check file extension - SUPPORT JPEG/JPG
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Ekstensi file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau WEBP.'];
    }
    
    // Validasi tambahan untuk file gambar
    $image_info = @getimagesize($file['tmp_name']);
    if (!$image_info) {
        return ['success' => false, 'message' => 'File bukan gambar yang valid.'];
    }
    
    // Create upload directory if not exists
    $upload_dir = '../uploads/profiles/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Gagal membuat direktori upload.'];
        }
    }
    
    // Generate unique filename dengan timestamp untuk cache busting
    $new_filename = 'profile_' . $admin_id . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    // Move uploaded file - NO COMPRESSION FOR LARGE FILES
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return [
            'success' => true, 
            'file_path' => 'uploads/profiles/' . $new_filename,
            'full_path' => $upload_path
        ];
    } else {
        return ['success' => false, 'message' => 'Gagal mengupload file. Coba file yang lebih kecil.'];
    }
}

// Process POST requests - FIXED
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Set limits for processing
    ini_set('memory_limit', '512M');
    ini_set('max_execution_time', 300);
    
    // SECURITY: Escape session user_id
    $admin_id = dbEscape($_SESSION['user_id']);
    
    // Handle avatar upload
    if (isset($_FILES['avatarUpload']) && $_FILES['avatarUpload']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['avatarUpload'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            // Get current admin data
            $result = dbQuery("SELECT foto FROM registrasi WHERE id = '$admin_id'");
            if ($result) {
                $admin_data = $result->fetch_assoc();
                
                // Handle upload
                $upload_result = handleAvatarUpload($file, $admin_id);
                
                if ($upload_result['success']) {
                    $foto_path = dbEscape($upload_result['file_path']);
                    
                    // Delete old photo if exists
                    if (!empty($admin_data['foto']) && file_exists('../' . $admin_data['foto'])) {
                        @unlink('../' . $admin_data['foto']);
                    }
                    
                    // Update database
                    $update_result = dbQuery("UPDATE registrasi SET foto = '$foto_path' WHERE id = '$admin_id'");
                    
                    if ($update_result) {
                        // FIXED: Update session dengan path yang benar
                        $_SESSION['foto'] = $foto_path;
                        $_SESSION['avatar_timestamp'] = time();
                        
                        // FIXED: Set session flag untuk refresh header
                        $_SESSION['avatar_updated'] = time();
                        
                        $_SESSION['swal'] = [
                            'title' => 'Berhasil!',
                            'text' => 'Foto profil berhasil diupload!',
                            'icon' => 'success'
                        ];
                        
                        header("Location: profile_admin.php");
                        exit();
                    } else {
                        // Delete uploaded file if database update failed
                        if (isset($upload_result['full_path']) && file_exists($upload_result['full_path'])) {
                            @unlink($upload_result['full_path']);
                        }
                        $_SESSION['swal'] = [
                            'title' => 'Error!',
                            'text' => 'Error database saat menyimpan foto!',
                            'icon' => 'error'
                        ];
                    }
                } else {
                    $_SESSION['swal'] = [
                        'title' => 'Error Upload!',
                        'text' => $upload_result['message'],
                        'icon' => 'error'
                    ];
                }
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Database Error!',
                    'text' => 'Tidak dapat mengakses data admin.',
                    'icon' => 'error'
                ];
            }
        } else {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi batas server)',
                UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi batas form)',
                UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
                UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan extension'
            ];
            
            $_SESSION['swal'] = [
                'title' => 'Error Upload!',
                'text' => $upload_errors[$file['error']] ?? 'Error upload tidak diketahui',
                'icon' => 'error'
            ];
        }
        
        header("Location: profile_admin.php");
        exit();
    }
    
    // Handle avatar removal
    if (isset($_POST['remove_avatar'])) {
        $result = dbQuery("SELECT foto FROM registrasi WHERE id = '$admin_id'");
        if ($result) {
            $admin_data = $result->fetch_assoc();
            
            // Delete photo file if exists
            if (!empty($admin_data['foto']) && file_exists('../' . $admin_data['foto'])) {
                @unlink('../' . $admin_data['foto']);
            }
            
            // Update database
            if (dbQuery("UPDATE registrasi SET foto = NULL WHERE id = '$admin_id'")) {
                // Update session
                $_SESSION['foto'] = null;
                $_SESSION['avatar_updated'] = time();
                
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Foto profil berhasil dihapus!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Error database saat menghapus foto!',
                    'icon' => 'error'
                ];
            }
        }
        
        header("Location: profile_admin.php");
        exit();
    }
    
    // Handle profile update
    if (isset($_POST['update_profile'])) {
        // SECURITY: Escape all inputs
        $username = trim(dbEscape($_POST['username']));
        $email = trim(dbEscape($_POST['email']));
        $no_hp = trim(dbEscape($_POST['no_hp']));
        
        // Basic validation
        if (empty($username) || empty($email)) {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => 'Username dan email harus diisi!',
                'icon' => 'error'
            ];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => 'Format email tidak valid!',
                'icon' => 'error'
            ];
        } else {
            $query_update = "UPDATE registrasi SET 
                            username = '$username', 
                            email = '$email', 
                            no_hp = '$no_hp' 
                            WHERE id = '$admin_id'";
            
            if (dbQuery($query_update)) {
                $_SESSION['username'] = $username;
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Profile berhasil diupdate!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Error mengupdate profile!',
                    'icon' => 'error'
                ];
            }
        }
        
        header("Location: profile_admin.php");
        exit();
    }
    
    // Handle password change - DIPERBAIKI DENGAN SIMBOL
    if (isset($_POST['change_password'])) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Validation
        $errors = [];
        
        if (empty($new_password) || empty($confirm_password)) {
            $errors[] = "Password baru dan konfirmasi harus diisi!";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "Password baru tidak cocok!";
        }
        
        // DIPERBAIKI: Password 6-8 karakter + simbol
        if (strlen($new_password) < 6) {
            $errors[] = "Password baru minimal 6 karakter!";
        }
        if (strlen($new_password) > 8) {
            $errors[] = "Password baru maksimal 8 karakter!";
        }
        
        // Validasi simbol
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
            $errors[] = "Password harus mengandung minimal 1 simbol (!@#$% dll)!";
        }
        
        // 🔐 VALIDASI: Password tidak boleh sama dengan yang lama
        $result = dbQuery("SELECT password FROM registrasi WHERE id = '$admin_id'");
        if ($result) {
            $admin_data = $result->fetch_assoc();
            if (password_verify($new_password, $admin_data['password'])) {
                $errors[] = "Password baru tidak boleh sama dengan password lama!";
            }
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            // 🔐 UPDATE PASSWORD + RESET TOKEN (untuk keamanan)
            if (dbQuery("UPDATE registrasi SET password = '$hashed_password', reset_token = NULL, reset_expires = NULL WHERE id = '$admin_id'")) {
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Password berhasil diubah!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Gagal mengubah password!',
                    'icon' => 'error'
                ];
            }
        } else {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => implode("<br>", $errors),
                'icon' => 'error'
            ];
        }
        
        header("Location: profile_admin.php");
        exit();
    }
}

// SECURITY: Escape session user_id
$admin_id = dbEscape($_SESSION['user_id']);

// Get admin data
$result = dbQuery("SELECT * FROM registrasi WHERE id = '$admin_id'");

if ($result && $result->num_rows > 0) {
    $admin_data = $result->fetch_assoc();
} else {
    // Fallback data
    $admin_data = [
        'username' => $_SESSION['username'] ?? 'Admin',
        'email' => $_SESSION['email'] ?? '',
        'no_hp' => '',
        'foto' => $_SESSION['foto'] ?? '',
        'created_at' => date('Y-m-d H:i:s'),
        'id' => $admin_id
    ];
}

// Handle session messages for SweetAlert
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

// Get profile avatar source dengan cache busting otomatis
$profile_avatar_src = 'https://cdn-icons-png.flaticon.com/512/847/847969.png'; // Default avatar

if (!empty($admin_data['foto'])) {
    $clean_path = str_replace('//', '/', $admin_data['foto']);
    
    $possible_paths = [
        '../' . $clean_path,
        $clean_path,
        '../uploads/profiles/' . basename($clean_path),
        'uploads/profiles/' . basename($clean_path)
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            // AUTO CACHE BUSTING: Tambah timestamp file modification time
            $file_timestamp = filemtime($path);
            $profile_avatar_src = $path . '?v=' . $file_timestamp;
            break;
        }
    }
}

// CLEAN OUTPUT BEFORE INCLUDE HEADER
ob_clean();

include 'includes/header.php';
?>

<style>
:root {
    --primary-blue: #1c5daa;
    --primary-blue-dark: #144a8c;
    --accent-yellow: #f8a01c;
    --accent-yellow-light: #ffb74d;
}

.profile-container {
    padding: 15px;
    width: 100%;
    margin: 0;
    box-sizing: border-box;
    max-width: none; /* Hilangkan batas maksimal */
}

.profile-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    background: white;
}

.profile-card .card-header {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
    border-bottom: none;
    padding: 20px 25px;
    position: relative;
    overflow: hidden;
}

.profile-card .card-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--accent-yellow) 0%, var(--accent-yellow-light) 100%);
    border-radius: 50%;
    transform: translate(40%, -40%);
    opacity: 0.1;
}

.header-accent {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, var(--accent-yellow) 0%, var(--accent-yellow-light) 50%, var(--accent-yellow) 100%);
}

.header-badge {
    background: linear-gradient(135deg, var(--accent-yellow) 0%, var(--accent-yellow-light) 100%);
    color: white;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    display: inline-block;
    margin-top: 8px;
    box-shadow: 0 2px 8px rgba(248, 160, 28, 0.3);
}

.profile-card .card-body {
    padding: 25px;
}

.profile-avatar-section {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 25px;
    flex-direction: column;
}

.profile-avatar-container {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.profile-avatar-wrapper {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 4px solid #ffffff;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 4px 15px rgba(28, 93, 170, 0.2);
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-yellow) 100%);
    padding: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.profile-avatar-wrapper:hover {
    border-color: var(--accent-yellow);
    transform: scale(1.03);
    box-shadow: 0 6px 20px rgba(28, 93, 170, 0.3);
}

.profile-avatar {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: all 0.3s ease;
    border-radius: 50%;
}

.avatar-actions {
    position: relative;
    display: flex;
    gap: 12px;
    margin-top: 15px;
    justify-content: center;
    width: 100%;
}

.btn-avatar-action {
    width: 38px;
    height: 38px;
    border: none;
    border-radius: 50%;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 14px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.15);
    position: relative;
    overflow: hidden;
}

.btn-avatar-action::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 100%);
    border-radius: 50%;
}

.btn-avatar-action:hover {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-camera {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
}

.btn-camera:hover {
    background: linear-gradient(135deg, var(--primary-blue-dark) 0%, var(--primary-blue) 100%);
}

.btn-trash {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
}

.btn-trash:hover {
    background: linear-gradient(135deg, #c82333 0%, #dc3545 100%);
}

/* TAB NAVIGASI - HANYA TAB AKTIF YANG BIRU */
.nav-tabs-custom {
    border-bottom: 2px solid #e9ecef;
    margin-bottom: 20px;
    position: relative;
    background: transparent;
}

.nav-tabs-custom::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, var(--primary-blue) 0%, var(--accent-yellow) 100%);
    opacity: 0.2;
}

.nav-tabs-custom .nav-link {
    border: none;
    color: #6c757d; /* Default text color abu-abu */
    font-weight: 600;
    padding: 12px 20px;
    border-radius: 8px 8px 0 0;
    transition: all 0.3s ease;
    position: relative;
    background: transparent; /* Background transparan untuk non-active */
    font-size: 14px;
    margin-right: 5px;
    border-bottom: 2px solid transparent;
}

.nav-tabs-custom .nav-link::before {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 3px;
    background: var(--accent-yellow);
    transition: all 0.3s ease;
    border-radius: 2px;
}

/* HANYA TAB AKTIF YANG BERWARNA BIRU DENGAN TULISAN PUTIH */
.nav-tabs-custom .nav-link.active {
    color: #ffffff; /* Tulisan putih */
    background: var(--primary-blue); /* Background biru solid */
    border: none;
    border-bottom: 3px solid var(--accent-yellow);
    box-shadow: 0 2px 8px rgba(28, 93, 170, 0.3);
}

.nav-tabs-custom .nav-link.active::before {
    width: 100%;
    background: var(--accent-yellow);
}

/* HOVER SESUAI DENGAN WARNA BIRU #1c5daa */
.nav-tabs-custom .nav-link:hover {
    color: var(--primary-blue); /* Text biru saat hover */
    background: rgba(28, 93, 170, 0.1); /* Background biru transparan */
    transform: translateY(-1px);
}

.form-control {
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 10px 12px;
    transition: all 0.3s ease;
    font-size: 14px;
    background: #ffffff;
    height: 40px;
}

.form-control:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.15);
    background: #ffffff;
}

.form-label {
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    margin-bottom: 6px;
}

/* INFO BOX - BORDER KIRI KUNING */
.info-box {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 10px 12px;
    color: #495057;
    font-weight: 500;
    font-size: 13px;
    border-left: 3px solid var(--accent-yellow);
}

.verified-badge {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    border: 1px solid #c3e6cb;
}

.password-requirements {
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    font-size: 12px;
    border-left: 4px solid var(--primary-blue);
}

.password-requirements ul {
    margin-bottom: 0;
    padding-left: 16px;
    font-size: 12px;
}

.password-requirements strong {
    color: var(--primary-blue);
    display: flex;
    align-items: center;
    margin-bottom: 8px;
    font-size: 13px;
}

.password-input-container {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #6c757d;
    cursor: pointer;
    transition: color 0.3s ease;
    font-size: 14px;
}

.password-toggle:hover {
    color: var(--primary-blue);
}

.btn-primary-custom {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
    border: none;
    color: white;
    padding: 8px 20px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 13px;
}

.btn-primary-custom:hover {
    background: linear-gradient(135deg, var(--primary-blue-dark) 0%, var(--primary-blue) 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(28, 93, 170, 0.3);
    color: white;
}

/* BUTTON UBAH PASSWORD - UBAH DARI KUNING KE BIRU */
.btn-warning {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
    border: none;
    color: white;
    padding: 8px 20px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 13px;
}

.btn-warning:hover {
    background: linear-gradient(135deg, var(--primary-blue-dark) 0%, var(--primary-blue) 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(28, 93, 170, 0.3);
    color: white;
}

.btn-secondary {
    background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 13px;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #5a6268 0%, #6c757d 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    color: white;
}

.password-strength {
    font-size: 12px;
    margin-top: 5px;
    font-weight: 500;
}

.password-strength.text-danger { color: #dc3545 !important; }
.password-strength.text-warning { color: #ffc107 !important; }
.password-strength.text-success { color: #28a745 !important; }

.file-size-info {
    font-size: 12px;
    color: #6c757d;
    text-align: center;
    margin-bottom: 20px;
}
</style>

<!-- Include SweetAlert CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

<div class="profile-container">
    <div class="card profile-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="mb-1 text-white"><i class="fas fa-user-cog me-2"></i>Profil Admin</h4>
                    <p class="mb-0 text-white opacity-85 small">Kelola informasi profil dan pengaturan akun Anda</p>
                </div>
                <div class="text-end">
                    <div class="header-badge">
                        <i class="fas fa-star me-1"></i>Admin
                    </div>
                </div>
            </div>
            <div class="header-accent"></div>
        </div>
        <div class="card-body">
            <!-- FORM UPLOAD FOTO -->
            <form id="avatarUploadForm" method="POST" enctype="multipart/form-data" style="display: none;">
                <input type="file" id="avatarUploadInput" name="avatarUpload" accept="image/jpeg,image/jpg,image/png,image/webp" />
            </form>

            <!-- FORM HAPUS FOTO -->
            <form id="removeAvatarForm" method="POST" style="display: none;">
                <input type="hidden" name="remove_avatar" value="1" />
            </form>

            <!-- Avatar Section -->
            <div class="profile-avatar-section">
                <div class="profile-avatar-container">
                    <div class="profile-avatar-wrapper">
                        <img
                            id="profileAvatarPreview"
                            src="<?php echo $profile_avatar_src; ?>"
                            alt="Avatar"
                            class="profile-avatar"
                            onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'"
                        />
                    </div>
                    
                    <div class="avatar-actions">
                        <button type="button" class="btn-avatar-action btn-camera" onclick="document.getElementById('avatarUploadInput').click()" title="Ubah Foto">
                            <i class="fas fa-camera"></i>
                        </button>
                        
                        <?php if (!empty($admin_data['foto'])): ?>
                        <button type="button" class="btn-avatar-action btn-trash" onclick="removeAvatar()" title="Hapus Foto">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="file-size-info">
                    <i class="fas fa-info-circle me-1"></i>Maksimal 2GB - Format: JPG, JPEG, PNG, WEBP
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-tabs-custom" id="profileTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">
                        Informasi Profile
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                        Ubah Password
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="profileTabContent">
                <!-- Tab Informasi Profile -->
                <div class="tab-pane fade show active" id="info" role="tabpanel">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="profileUsername" class="form-label">Username</label>
                                <input
                                    type="text"
                                    id="profileUsername"
                                    name="username"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($admin_data['username'] ?? ''); ?>"
                                    required
                                />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="profileEmail" class="form-label">Email</label>
                                <input
                                    type="email"
                                    id="profileEmail"
                                    name="email"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($admin_data['email'] ?? ''); ?>"
                                    required
                                />
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="profileNoHp" class="form-label">Nomor HP</label>
                                <input
                                    type="tel"
                                    id="profileNoHp"
                                    name="no_hp"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($admin_data['no_hp'] ?? ''); ?>"
                                    placeholder="Contoh: 081234567890"
                                />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status Akun</label>
                                <div>
                                    <span class="verified-badge">
                                        <i class="fas fa-check-circle me-1"></i>Akun Terverifikasi & Aktif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <div class="info-box">
                                    <i class="fas fa-user-tag me-1"></i>Administrator System
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Bergabung Sejak</label>
                                <div class="info-box">
                                    <i class="fas fa-calendar-alt me-1"></i>
                                    <?php 
                                    if (isset($admin_data['created_at']) && !empty($admin_data['created_at'])) {
                                        echo date('d F Y', strtotime($admin_data['created_at']));
                                    } else {
                                        echo date('d F Y');
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">User ID</label>
                            <div class="info-box">
                                <i class="fas fa-id-card me-1"></i><?php echo htmlspecialchars($admin_data['id'] ?? $admin_id); ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between border-top pt-3">
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>Kembali
                            </a>
                            <button type="submit" name="update_profile" class="btn btn-primary-custom">
                                <i class="fas fa-save me-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Tab Ubah Password - DIPERBAIKI DENGAN SIMBOL -->
                <div class="tab-pane fade" id="password" role="tabpanel">
                    <form method="POST" action="" id="passwordForm">
                        <div class="password-requirements">
                            <strong><i class="fas fa-shield-alt me-1"></i>Requirements password:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Minimal 6 karakter, maksimal 8 karakter</li>
                                <li>Harus mengandung minimal 1 simbol (!@#$%^&* dll)</li>
                                <li>Tidak boleh sama dengan password lama</li>
                                <li>Gunakan kombinasi huruf dan angka untuk keamanan lebih</li>
                            </ul>
                        </div>

                        <div class="mb-3">
                            <label for="newPassword" class="form-label">Password Baru</label>
                            <div class="password-input-container">
                                <input
                                    type="password"
                                    id="newPassword"
                                    name="new_password"
                                    class="form-control"
                                    placeholder="Masukkan password baru"
                                    required
                                    minlength="6"
                                    maxlength="8"
                                    onkeyup="checkPasswordStrength()"
                                />
                                <button type="button" class="password-toggle" onclick="togglePassword('newPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                        </div>

                        <div class="mb-3">
                            <label for="confirmPassword" class="form-label">Konfirmasi Password Baru</label>
                            <div class="password-input-container">
                                <input
                                    type="password"
                                    id="confirmPassword"
                                    name="confirm_password"
                                    class="form-control"
                                    placeholder="Konfirmasi password baru"
                                    required
                                    minlength="6"
                                    maxlength="8"
                                />
                                <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="confirmMessage"></div>
                        </div>

                        <div class="d-flex justify-content-between border-top pt-3">
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>Kembali
                            </a>
                            <button type="submit" name="change_password" class="btn btn-warning" onclick="return validatePassword()">
                                <i class="fas fa-key me-1"></i>Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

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

const avatarInput = document.getElementById('avatarUploadInput');
const MAX_FILE_SIZE = 2 * 1024 * 1024 * 1024; // 2GB in bytes
    
avatarInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Check file size - FIXED FOR 2GB
        if (file.size > MAX_FILE_SIZE) {
            const maxSizeGB = (MAX_FILE_SIZE / (1024 * 1024 * 1024)).toFixed(0);
            const fileSizeGB = (file.size / (1024 * 1024 * 1024)).toFixed(2);
            
            Swal.fire({
                icon: 'error',
                title: 'File terlalu besar',
                text: `Maksimal ${maxSizeGB}GB. File Anda: ${fileSizeGB}GB`,
                confirmButtonColor: '#1c5daa'
            });
            e.target.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            Swal.fire({
                icon: 'error',
                title: 'Format tidak didukung',
                text: 'Gunakan format JPG, JPEG, PNG, atau WEBP',
                confirmButtonColor: '#1c5daa'
            });
            e.target.value = '';
            return;
        }
        
        // Show file size info
        const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
        const fileSizeGB = (file.size / (1024 * 1024 * 1024)).toFixed(2);
        
        const reader = new FileReader();
        reader.onload = function(event) {
            document.getElementById('profileAvatarPreview').src = event.target.result;
            
            Swal.fire({
                title: 'Upload Foto Profil?',
                html: `File: ${file.name}<br>Ukuran: ${fileSizeMB} MB (${fileSizeGB} GB)<br>Format: ${file.type}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Upload',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1c5daa',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Mengupload...',
                        text: 'Mohon tunggu, proses mungkin membutuhkan waktu untuk file besar',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit form
                    document.getElementById('avatarUploadForm').submit();
                } else {
                    // Reset ke foto asli tanpa reload
                    location.reload();
                }
            });
        };
        reader.readAsDataURL(file);
    }
});

function removeAvatar() {
    Swal.fire({
        title: 'Yakin hapus foto profil?',
        text: 'Foto akan dihapus secara permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Menghapus...',
                text: 'Mohon tunggu',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            document.getElementById('removeAvatarForm').submit();
        }
    });
}

function togglePassword(inputId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = passwordInput.parentElement.querySelector('.password-toggle i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}

// Password validation - DIPERBAIKI DENGAN SIMBOL
function validatePassword() {
    const password = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (password.length < 6) {
        Swal.fire({
            icon: 'error',
            title: 'Password minimal 6 karakter!',
            confirmButtonColor: '#1c5daa'
        });
        return false;
    }
    
    if (password.length > 8) {
        Swal.fire({
            icon: 'error',
            title: 'Password maksimal 8 karakter!',
            confirmButtonColor: '#1c5daa'
        });
        return false;
    }
    
    if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
        Swal.fire({
            icon: 'error',
            title: 'Password Harus Mengandung Simbol',
            text: 'Password harus mengandung minimal 1 simbol (!@#$%^&* dll)!',
            confirmButtonText: 'OK',
            confirmButtonColor: '#1c5daa'
        });
        return false;
    }
    
    if (password !== confirmPassword) {
        Swal.fire({
            icon: 'error',
            title: 'Konfirmasi password tidak sesuai!',
            confirmButtonColor: '#1c5daa'
        });
        return false;
    }
    
    return true;
}

// Real-time password strength indicator - DIPERBAIKI DENGAN SIMBOL
function checkPasswordStrength() {
    const password = document.getElementById('newPassword').value;
    const strengthText = document.getElementById('passwordStrength');
    
    if (password.length === 0) {
        strengthText.innerHTML = '';
        return;
    }
    
    const hasSymbol = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    const lengthValid = password.length >= 6 && password.length <= 8;
    
    let strength = '';
    let color = '';
    
    if (password.length < 6) {
        strength = '❌ Terlalu pendek - minimal 6 karakter';
        color = 'text-danger';
    } else if (password.length > 8) {
        strength = '❌ Terlalu panjang - maksimal 8 karakter';
        color = 'text-danger';
    } else if (!hasSymbol) {
        strength = '⚠️ Kurang simbol - tambahkan !@#$% dll';
        color = 'text-warning';
    } else if (lengthValid && hasSymbol) {
        strength = '✅ Sesuai - 6-8 karakter + simbol';
        color = 'text-success';
    }
    
    strengthText.innerHTML = strength;
    strengthText.className = 'password-strength ' + color;
}

// Real-time password confirmation checker
document.getElementById('confirmPassword').addEventListener('input', function() {
    const password = document.getElementById('newPassword').value;
    const confirmPassword = this.value;
    const message = document.getElementById('confirmMessage');
    
    if (confirmPassword.length === 0) {
        message.innerHTML = '';
    } else if (password === confirmPassword) {
        message.innerHTML = '✅ Password cocok';
        message.className = 'password-strength text-success';
    } else {
        message.innerHTML = '❌ Password tidak cocok';
        message.className = 'password-strength text-danger';
    }
});
</script>

<?php 
include 'includes/footer.php'; 
?>