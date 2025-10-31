<?php
// Pastikan tidak ada spasi/karakter sebelum tag php pembuka
?>
<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <img src="../images/logo_BA2.png" alt="Batam Aerocity" class="img-fluid">
        <h4>User Dashboard</h4>
    </div>
    
    <div class="sidebar-menu">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_user.php' ? 'active' : ''; ?>" href="dashboard_user.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'facilities_view.php' ? 'active' : ''; ?>" href="facilities_view.php">
                    <i class="fas fa-building"></i>
                    <span>Lihat Fasilitas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'videos_view.php' ? 'active' : ''; ?>" href="videos_view.php">
                    <i class="fas fa-video"></i>
                    <span>Lihat Video</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'galeri_view.php' ? 'active' : ''; ?>" href="galeri_view.php">
                    <i class="fas fa-images"></i>
                    <span>Lihat Galeri</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'peta_view.php' ? 'active' : ''; ?>" href="peta_view.php">
                    <i class="fas fa-map"></i>
                    <span>Lihat Peta</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'layanan_view.php' ? 'active' : ''; ?>" href="layanan_view.php">
                    <i class="fas fa-info-circle"></i>
                    <span>Lihat Layanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile_user.php' ? 'active' : ''; ?>" href="profile_user.php">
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

<style>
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

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmLogout() {
    Swal.fire({
        title: 'Konfirmasi Logout',
        text: 'Apakah Anda yakin ingin logout?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Logout',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../logout.php';
        }
    });
}
</script>