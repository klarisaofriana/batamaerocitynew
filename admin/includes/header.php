<?php
// Start session jika belum started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Admin - Batam Aerocity'; ?></title>
    <link rel="icon" href="../images/logo_BA2.png" type="image/jpeg">
    
    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Internal CSS -->
    <link rel="stylesheet" href="css/admin.css">
    
    <style>
    /* Additional styles for header avatar */
    .user-avatar {
        position: relative;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 12px;
        border: 2px solid #1c5daa;
        background: linear-gradient(135deg, #1c5daa 0%, #f8a01c 100%);
        transition: all 0.3s ease;
    }

    .user-avatar:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(28, 93, 170, 0.3);
    }

    .user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
        color: white;
        font-size: 14px;
    }

    .user-avatar:hover .avatar-overlay {
        opacity: 1;
    }

    .user-avatar .fa-user-shield {
        font-size: 20px;
        color: white;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>
                <?php 
                $page_icons = [
                    'dashboard.php' => 'fa-tachometer-alt',
                    'facilities.php' => 'fa-building',
                    'videos.php' => 'fa-video',
                    'galeri_admin.php' => 'fa-images',
                    'peta_admin.php' => 'fa-map',
                    'layanan_admin.php' => 'fa-info-circle',
                    'profile_admin.php' => 'fa-user-cog'
                ];
                $current_page = basename($_SERVER['PHP_SELF']);
                $page_icon = $page_icons[$current_page] ?? 'fa-cog';
                ?>
                <i class="fas <?php echo $page_icon; ?> me-2"></i>
                <?php echo $page_title ?? 'Admin Dashboard'; ?>
            </h1>
            
            <!-- User Info dengan Upload Foto -->
            <div class="user-info" id="headerUserInfo">
                <!-- FORM UPLOAD FOTO HEADER (Hidden) - DIARAHKAN KE PROFILE ADMIN -->
                <form id="headerAvatarUploadForm" method="POST" action="profile_admin.php" enctype="multipart/form-data" style="display: none;">
                    <input type="file" id="headerAvatarUploadInput" name="avatarUpload" accept="image/jpeg,image/jpg,image/png,image/webp" />
                </form>

                <div class="user-avatar" id="header-avatar" onclick="openHeaderAvatarUpload()" style="cursor: pointer;" title="Klik untuk ubah foto profil">
                    <?php 
                    // FIXED: TAMPILKAN FOTO DENGAN PATH YANG BENAR DAN CACHE BUSTING
                    $avatar_src = 'https://cdn-icons-png.flaticon.com/512/847/847969.png'; // Default
                    
                    if (!empty($_SESSION['foto'])) {
                        $clean_path = str_replace('//', '/', $_SESSION['foto']);
                        
                        // Cek path yang mungkin
                        $possible_paths = [
                            '../' . $clean_path,
                            $clean_path,
                            '../uploads/profiles/' . basename($clean_path),
                            'uploads/profiles/' . basename($clean_path),
                            './' . $clean_path
                        ];
                        
                        foreach ($possible_paths as $path) {
                            if (file_exists($path) && is_file($path)) {
                                // AUTO CACHE BUSTING dengan timestamp file atau session
                                $file_timestamp = filemtime($path);
                                $session_timestamp = $_SESSION['avatar_timestamp'] ?? time();
                                $avatar_src = $path . '?v=' . max($file_timestamp, $session_timestamp);
                                break;
                            }
                        }
                    }
                    ?>
                    
                    <img src="<?php echo $avatar_src; ?>" 
                         alt="Avatar" 
                         id="avatar-image"
                         onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'"
                         class="<?php echo !empty($_SESSION['foto']) ? 'has-avatar' : 'no-avatar'; ?>">
                    
                    <!-- Camera Icon Overlay -->
                    <div class="avatar-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <div>
                    <strong id="header-username"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></strong>
                    <div class="text-muted small">Admin Batam Aerocity</div>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Fungsi untuk handle avatar upload dari header
function openHeaderAvatarUpload() {
    document.getElementById('headerAvatarUploadInput').click();
}

// Handle file change dari header
document.getElementById('headerAvatarUploadInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validasi file
        const maxSize = 2 * 1024 * 1024 * 1024; // 2GB
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        
        if (file.size > maxSize) {
            Swal.fire({
                icon: 'error',
                title: 'File terlalu besar',
                text: 'Maksimal 2GB. File Anda: ' + (file.size / (1024 * 1024 * 1024)).toFixed(2) + 'GB',
                confirmButtonColor: '#1c5daa'
            });
            return;
        }
        
        if (!allowedTypes.includes(file.type)) {
            Swal.fire({
                icon: 'error',
                title: 'Format tidak didukung',
                text: 'Gunakan format JPG, JPEG, PNG, atau WEBP',
                confirmButtonColor: '#1c5daa'
            });
            return;
        }
        
        // Tampilkan konfirmasi
        Swal.fire({
            title: 'Upload Foto Profil?',
            html: `File: ${file.name}<br>Ukuran: ${(file.size / (1024 * 1024)).toFixed(2)} MB<br>Anda akan diarahkan ke halaman profil.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Upload',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#1c5daa',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Mengupload...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Submit form
                document.getElementById('headerAvatarUploadForm').submit();
            } else {
                // Reset input file
                e.target.value = '';
            }
        });
    }
});

// Auto-refresh avatar ketika kembali ke halaman
document.addEventListener('DOMContentLoaded', function() {
    console.log('Header loaded - Checking avatar state');
    
    // Check if avatar needs refresh
    const avatarImageElement = document.getElementById('avatar-image');
    if (avatarImageElement) {
        // Force refresh dengan timestamp baru untuk menghindari cache
        const currentSrc = avatarImageElement.src;
        if (currentSrc.includes('uploads/profiles/')) {
            const newSrc = currentSrc.split('?')[0] + '?v=' + Date.now();
            avatarImageElement.src = newSrc;
        }
    }
    
    // Check localStorage for recent avatar update
    const lastAvatarUpdate = localStorage.getItem('lastAvatarUpdate');
    if (lastAvatarUpdate && (Date.now() - lastAvatarUpdate) < 30000) { // 30 detik
        location.reload();
    }
    
    // Check session flag untuk avatar update
    <?php if (isset($_SESSION['avatar_updated'])): ?>
    const avatarImageSession = document.getElementById('avatar-image');
    if (avatarImageSession) {
        const newSrc = avatarImageSession.src.split('?')[0] + '?v=' + Date.now();
        avatarImageSession.src = newSrc;
    }
    // Clear session flag via AJAX
    fetch('profile_admin.php?clear_avatar_flag=1')
        .catch(err => console.log('Error clearing flag:', err));
    <?php endif; ?>
});

// Function to refresh avatar (bisa dipanggil dari halaman lain)
function refreshHeaderAvatar() {
    const avatarImageRefresh = document.getElementById('avatar-image');
    if (avatarImageRefresh) {
        const newSrc = avatarImageRefresh.src.split('?')[0] + '?v=' + Date.now();
        avatarImageRefresh.src = newSrc;
        localStorage.setItem('lastAvatarUpdate', Date.now());
    }
}
</script>