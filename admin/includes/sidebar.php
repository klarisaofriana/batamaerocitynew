<?php
// Pastikan tidak ada spasi/karakter sebelum tag php pembuka
?>
<div class="sidebar">
    <div class="sidebar-header">
        <img src="../images/logo_BA2.png" alt="Batam Aerocity" class="img-fluid">
        <h4>Admin Dashboard</h4>
    </div>
    
    <div class="sidebar-menu">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <!-- TAMBAH MENU MANAJEMEN USER -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manajemen_user.php' ? 'active' : ''; ?>" href="manajemen_user.php">
                    <i class="fas fa-users-cog"></i>
                    <span>Manajemen User</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'facilities.php' ? 'active' : ''; ?>" href="facilities.php">
                    <i class="fas fa-building"></i>
                    <span>Kelola Fasilitas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'videos.php' ? 'active' : ''; ?>" href="videos.php">
                    <i class="fas fa-video"></i>
                    <span>Kelola Video</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'galeri_admin.php' ? 'active' : ''; ?>" href="galeri_admin.php">
                    <i class="fas fa-images"></i>
                    <span>Kelola Galeri</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'peta_admin.php' ? 'active' : ''; ?>" href="peta_admin.php">
                    <i class="fas fa-map"></i>
                    <span>Kelola Peta</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'layanan_admin.php' ? 'active' : ''; ?>" href="layanan_admin.php">
                    <i class="fas fa-info-circle"></i>
                    <span>Kelola Layanan</span>
                </a>
            </li>
            <!-- TAMBAH MENU REGISTRASI ADMIN BARU -->
           
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile_admin.php' ? 'active' : ''; ?>" href="profile_admin.php">
                    <i class="fas fa-user-cog"></i>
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