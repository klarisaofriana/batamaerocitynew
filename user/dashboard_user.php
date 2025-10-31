<?php
// Include error handler
require_once 'includes/error_handler.php';

// Set page title
$page_title = "Dashboard User - Batam Aerocity";

// Include auth check
require_once 'includes/auth-check-user.php';

// Include koneksi database
require_once '../koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-color: #1c5daa;
            --secondary-color: #2c7be5;
            --accent-color: #144a8c;
        }
        
        /* Main Layout */
        .main-wrapper {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, #1c5daa 0%, #2c7be5 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.1);
        }

        .sidebar-header img {
            max-height: 60px;
            margin-bottom: 10px;
        }

        .sidebar-header h4 {
            color: white;
            font-size: 1.1rem;
            margin: 0;
            font-weight: 600;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 25px;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .sidebar-menu .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: rgba(255,255,255,0.5);
        }

        .sidebar-menu .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.15);
            border-left-color: #fff;
            font-weight: 600;
        }

        .sidebar-menu .nav-link i {
            width: 20px;
            margin-right: 10px;
            font-size: 1rem;
        }
        
        .content-wrapper {
            flex: 1;
            margin-left: 280px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content {
            padding: 20px;
            min-height: calc(100vh - 70px);
        }
        
        /* Top Header */
        .top-header {
            background: white;
            border-bottom: 1px solid #e0e0e0;
            padding: 15px 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-left h1 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* User Info in Header */
        .user-info-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            border-radius: 25px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .user-info-header:hover {
            background: #e9ecef;
        }
        
        .avatar-container {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--primary-color);
            cursor: pointer;
        }
        
        .avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-icon {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-color);
            color: white;
        }
        
        .avatar-icon i {
            font-size: 1.2rem;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .username {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }
        
        .user-role {
            font-size: 0.75rem;
            color: #6c757d;
        }
        
        /* Action Buttons */
        .btn-header {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-profile {
            background: var(--primary-color);
            color: white;
            border: none;
        }
        
        .btn-profile:hover {
            background: var(--accent-color);
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-logout {
            background: #dc3545;
            color: white;
            border: none;
        }
        
        .btn-logout:hover {
            background: #c82333;
            color: white;
            transform: translateY(-1px);
        }
        
        /* Dashboard Styles */
        .real-time-clock {
            background: linear-gradient(135deg, #1c5daa, #2c7be5);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
            transition: transform 0.3s ease;
            margin-bottom: 15px;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 2.5rem;
            color: #1c5daa;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #1c5daa;
            margin: 10px 0;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
            font-weight: 500;
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
            overflow: hidden;
        }

        .card-header {
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
        }

        .card-header h5 {
            margin: 0;
            color: #1c5daa;
            font-weight: 600;
        }

        .card-body {
            padding: 20px;
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s ease;
        }

        .activity-item:hover {
            background-color: #f8f9fa;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-datetime {
            text-align: right;
            line-height: 1.2;
            min-width: 100px;
        }

        .activity-date {
            font-size: 0.85rem;
            font-weight: 500;
            color: #1c5daa;
        }

        .activity-time {
            font-size: 0.8rem;
            color: #1c5daa;
        }

        .user-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #1c5daa;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .content-wrapper {
                margin-left: 0;
            }
            
            .top-header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .header-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .stat-card {
                margin-bottom: 15px;
            }
        }

        /* Scrollbar styling for sidebar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <img src="../images/logo_BA2.png" alt="Batam Aerocity" class="img-fluid">
                <h4>User Dashboard</h4>
            </div>
            
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard_user.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="facilities_view.php">
                            <i class="fas fa-building"></i>
                            <span>Lihat Fasilitas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="videos_view.php">
                            <i class="fas fa-video"></i>
                            <span>Lihat Video</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="galeri_view.php">
                            <i class="fas fa-images"></i>
                            <span>Lihat Galeri</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="peta_view.php">
                            <i class="fas fa-map"></i>
                            <span>Lihat Peta</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="layanan_view.php">
                            <i class="fas fa-info-circle"></i>
                            <span>Lihat Layanan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile_user.php">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt"></i>
                            <span>Lihat Website</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="javascript:void(0)" onclick="confirmLogout()">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="content-wrapper">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <h1><?php echo $page_title; ?></h1>
                </div>
                
                <div class="header-right">
                    <!-- User Info dengan Avatar -->
                    <div class="user-info-header" onclick="openHeaderAvatarUpload()" title="Klik untuk ubah foto profil">
                        <div class="avatar-container">
                            <?php
                            $avatar_src = '../uploads/avatars/' . ($_SESSION['foto'] ?? 'default.jpg');
                            $avatar_timestamp = $_SESSION['avatar_timestamp'] ?? time();
                            ?>
                            <img src="<?php echo $avatar_src . '?t=' . $avatar_timestamp; ?>" 
                                 alt="Avatar" 
                                 class="avatar-image" 
                                 id="avatar-image"
                                 onerror="showAvatarIcon()">
                            <div class="avatar-icon" id="avatar-icon" style="display: none;">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                        <div class="user-details">
                            <span class="username" id="header-username"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                            <span class="user-role"><?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?></span>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <a href="profile_user.php" class="btn-header btn-profile">
                        <i class="fas fa-user-cog"></i>
                        <span class="d-none d-md-inline">Profile</span>
                    </a>
                    
                    <a href="javascript:void(0)" onclick="confirmLogout()" class="btn-header btn-logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="d-none d-md-inline">Logout</span>
                    </a>
                </div>
            </header>

            <!-- Hidden form untuk upload avatar dari header -->
            <form id="headerAvatarUploadForm" action="profile_user.php" method="post" enctype="multipart/form-data" style="display: none;">
                <input type="file" id="headerAvatarUploadInput" name="avatar" accept="image/*" class="hidden-file-input">
                <input type="hidden" name="from_header" value="1">
            </form>

            <!-- Main Content Area -->
            <main class="main-content">
                <?php
                // Query untuk statistik dashboard
                $stats = [
                    'total_facilities' => 0,
                    'total_videos' => 0,
                    'total_layanan' => 0,
                    'total_locations' => 0,
                    'total_users' => 0,
                    'total_galleries' => 0
                ];

                // ... (kode query statistik sama seperti sebelumnya)
                // Hitung total fasilitas
                $result = dbQuery("SELECT COUNT(*) as total FROM facilities");
                if ($result && !is_array($result)) {
                    if ($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $stats['total_facilities'] = $row['total'];
                    }
                }

                // Hitung total video
                $result = dbQuery("SELECT COUNT(*) as total FROM videos");
                if ($result && !is_array($result)) {
                    if ($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $stats['total_videos'] = $row['total'];
                    }
                }

                // ... (query lainnya sama seperti sebelumnya)
                ?>

                <!-- Real Time Clock -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="real-time-clock">
                            <div id="realTimeClock" class="text-center">
                                <div class="h4 mb-1 fw-bold" id="currentTime">Loading...</div>
                                <div class="small" id="currentDate">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-building"></i>
                            <h3 class="stat-number"><?php echo $stats['total_facilities']; ?></h3>
                            <p class="stat-label">Total Fasilitas</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-video"></i>
                            <h3 class="stat-number"><?php echo $stats['total_videos']; ?></h3>
                            <p class="stat-label">Total Video</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-map-marker-alt"></i>
                            <h3 class="stat-number"><?php echo $stats['total_locations'] ?? 0; ?></h3>
                            <p class="stat-label">Lokasi Peta</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-info-circle"></i>
                            <h3 class="stat-number"><?php echo $stats['total_layanan'] ?? 0; ?></h3>
                            <p class="stat-label">Layanan Informasi</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-images"></i>
                            <h3 class="stat-number"><?php echo $stats['total_galleries'] ?? 0; ?></h3>
                            <p class="stat-label">Galeri</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <i class="fas fa-users"></i>
                            <h3 class="stat-number"><?php echo $stats['total_users'] ?? 0; ?></h3>
                            <p class="stat-label">Users</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Activity -->
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <strong class="d-block">👋 Selamat datang di Dashboard User</strong>
                                            <small class="text-muted">Sistem berjalan dengan baik</small>
                                        </div>
                                        <div class="text-end">
                                            <div class="activity-datetime">
                                                <div class="activity-date"><?php echo date('d M Y'); ?></div>
                                                <div class="activity-time"><?php echo date('H:i'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <strong class="d-block">👀 Akses view-only</strong>
                                            <small class="text-muted">Anda login sebagai user dengan akses baca saja</small>
                                        </div>
                                        <div class="text-end">
                                            <div class="activity-datetime">
                                                <div class="activity-date"><?php echo date('d M Y'); ?></div>
                                                <div class="activity-time"><?php echo date('H:i'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
    // Real Time Clock
    function updateClock() {
        const now = new Date();
        
        const timeOptions = { 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit',
            hour12: false 
        };
        const timeString = now.toLocaleTimeString('id-ID', timeOptions);
        
        const dateOptions = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        };
        const dateString = now.toLocaleDateString('id-ID', dateOptions);
        
        const timeElement = document.getElementById('currentTime');
        const dateElement = document.getElementById('currentDate');
        
        if (timeElement) timeElement.textContent = timeString;
        if (dateElement) dateElement.textContent = dateString;
    }

    // Update clock
    updateClock();
    setInterval(updateClock, 1000);

    // SweetAlert notification untuk login berhasil
    <?php if (isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Login Berhasil!',
            text: 'Selamat datang, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!',
            icon: 'success',
            confirmButtonColor: '#1c5daa',
            timer: 3000,
            timerProgressBar: true
        });
        <?php unset($_SESSION['login_success']); ?>
    });
    <?php endif; ?>
    </script>

    <!-- Include footer user -->
    <?php include 'includes/footer-user.php'; ?>