<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

// Optimized query untuk statistik dashboard - FIXED
$stats = [
    'total_facilities' => 0,
    'total_videos' => 0,
    'total_layanan' => 0,
    'total_locations' => 0,
    'total_users' => 0,
    'total_galleries' => 0,
    'total_logins' => 0
];

// SINGLE QUERY YANG LEBIH AMAN - SUDAH DIPERBAIKI + LOGIN LOGS
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM facilities) as total_facilities,
        (SELECT COUNT(*) FROM videos) as total_videos,
        (SELECT COUNT(*) FROM layanan) as total_layanan,
        (SELECT COUNT(*) FROM locations) as total_locations,
        (SELECT COUNT(*) FROM registrasi WHERE is_deleted = 0) as total_users,
        (SELECT COUNT(*) FROM galeri) as total_galleries,
        (SELECT COUNT(*) FROM login_logs) as total_logins
";

$result = dbQuery($stats_query);
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $stats['total_facilities'] = $row['total_facilities'] ?? 0;
    $stats['total_videos'] = $row['total_videos'] ?? 0;
    $stats['total_layanan'] = $row['total_layanan'] ?? 0;
    $stats['total_locations'] = $row['total_locations'] ?? 0;
    $stats['total_users'] = $row['total_users'] ?? 0;
    $stats['total_galleries'] = $row['total_galleries'] ?? 0;
    $stats['total_logins'] = $row['total_logins'] ?? 0;
}

// JIKA QUERY DI ATAS GAGAL, GUNAKAN BACKUP QUERY - SUDAH DIPERBAIKI
if ($stats['total_facilities'] == 0 && $stats['total_videos'] == 0) {
    // Backup: query satu-satu
    $backup_queries = [
        'facilities' => "SELECT COUNT(*) as count FROM facilities",
        'videos' => "SELECT COUNT(*) as count FROM videos", 
        'layanan' => "SELECT COUNT(*) as count FROM layanan",
        'locations' => "SELECT COUNT(*) as count FROM locations",
        'users' => "SELECT COUNT(*) as count FROM registrasi WHERE is_deleted = 0",
        'galleries' => "SELECT COUNT(*) as count FROM galeri",
        'logins' => "SELECT COUNT(*) as count FROM login_logs"
    ];
    
    foreach ($backup_queries as $key => $query) {
        $result = dbQuery($query);
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row['count'] ?? 0;
            
            switch($key) {
                case 'facilities': $stats['total_facilities'] = $count; break;
                case 'videos': $stats['total_videos'] = $count; break;
                case 'layanan': $stats['total_layanan'] = $count; break;
                case 'locations': $stats['total_locations'] = $count; break;
                case 'users': $stats['total_users'] = $count; break;
                case 'galleries': $stats['total_galleries'] = $count; break;
                case 'logins': $stats['total_logins'] = $count; break;
            }
        }
    }
}

// Ambil aktivitas terbaru dari semua tabel - DIKOREKSI SESUAI STRUKTUR
$recent_activities = [];

// Query untuk aktivitas terbaru - SUDAH DIPERBAIKI + LOGIN ACTIVITY
$activity_queries = [
    ['facility', "SELECT name, created_at FROM facilities ORDER BY created_at DESC LIMIT 2"],
    ['video', "SELECT title as name, created_at FROM videos ORDER BY created_at DESC LIMIT 2"], 
    ['service', "SELECT nama_layanan as name, created_at FROM layanan ORDER BY created_at DESC LIMIT 2"],
    ['location', "SELECT name, created_at FROM locations ORDER BY created_at DESC LIMIT 2"],
    ['gallery', "SELECT judul as name, tanggal_upload as created_at FROM galeri ORDER BY tanggal_upload DESC LIMIT 2"],
    ['user', "SELECT username as name, created_at FROM registrasi WHERE is_deleted = 0 ORDER BY created_at DESC LIMIT 2"],
    ['login', "SELECT CONCAT('Login from ', COALESCE(ip_address, 'Unknown IP')) as name, login_time as created_at FROM login_logs ORDER BY login_time DESC LIMIT 3"]
];

foreach ($activity_queries as $query) {
    $type = $query[0];
    $sql = $query[1];
    
    $result = dbQuery($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $recent_activities[] = [
                'type' => $type,
                'name' => $row['name'] ?? 'Unknown',
                'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s')
            ];
        }
    }
}

// Urutkan berdasarkan created_at (terbaru pertama)
usort($recent_activities, function($a, $b) {
    $timeA = strtotime($a['created_at'] ?? 'now');
    $timeB = strtotime($b['created_at'] ?? 'now');
    return $timeB - $timeA;
});

// Ambil hanya 5 terbaru
$recent_activities = array_slice($recent_activities, 0, 5);

// Check for success messages from other pages
$success_messages = [];

if (isset($_SESSION['action_success'])) {
    $success_messages[] = $_SESSION['action_success'];
    unset($_SESSION['action_success']);
}

if (isset($_GET['success'])) {
    $success_types = [
        'facility_added' => 'Fasilitas berhasil ditambahkan!',
        'facility_updated' => 'Fasilitas berhasil diperbarui!',
        'facility_deleted' => 'Fasilitas berhasil dihapus!',
        'video_added' => 'Video berhasil diupload!',
        'video_deleted' => 'Video berhasil dihapus!',
        'location_added' => 'Lokasi berhasil ditambahkan!',
        'location_updated' => 'Lokasi berhasil diperbarui!',
        'location_deleted' => 'Lokasi berhasil dihapus!',
        'service_added' => 'Layanan berhasil ditambahkan!',
        'service_updated' => 'Layanan berhasil diperbarui!',
        'service_deleted' => 'Layanan berhasil dihapus!',
        'gallery_added' => 'Galeri berhasil ditambahkan!',
        'gallery_updated' => 'Galeri berhasil diperbarui!',
        'gallery_deleted' => 'Galeri berhasil dihapus!',
        'admin_added' => 'Admin baru berhasil didaftarkan!'
    ];
    
    if (isset($success_types[$_GET['success']])) {
        $success_messages[] = $success_types[$_GET['success']];
    }
}

// Set SweetAlert data untuk notifikasi
if (isset($_SESSION['login_success']) && $_SESSION['login_success']) {
    $_SESSION['swal'] = [
        'title' => 'Login Berhasil!',
        'text' => 'Selamat datang, ' . ($_SESSION['username'] ?? 'Admin') . '!',
        'icon' => 'success'
    ];
    unset($_SESSION['login_success']);
}

if (!empty($success_messages)) {
    $_SESSION['swal'] = [
        'title' => 'Berhasil!',
        'text' => $success_messages[0],
        'icon' => 'success'
    ];
}

if (isset($_GET['avatar_updated']) || isset($_GET['profile_updated']) || isset($_GET['password_updated'])) {
    $message = '';
    if (isset($_GET['avatar_updated'])) {
        $message = 'Foto profil berhasil diupdate!';
    } elseif (isset($_GET['profile_updated'])) {
        $message = 'Profil berhasil diupdate!';
    } elseif (isset($_GET['password_updated'])) {
        $message = 'Password berhasil diubah!';
    }
    
    $_SESSION['swal'] = [
        'title' => 'Berhasil!',
        'text' => $message,
        'icon' => 'success'
    ];
}

// Tambahkan notifikasi khusus untuk registrasi admin baru
if (isset($_GET['admin_registered'])) {
    $_SESSION['swal'] = [
        'title' => 'Berhasil!',
        'text' => 'Admin baru berhasil didaftarkan! Total users telah diperbarui.',
        'icon' => 'success'
    ];
}

// Simpan data SweetAlert untuk digunakan di JavaScript
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

$page_title = "Dashboard Admin - Batam Aerocity";
include 'includes/header.php';
?>

<!-- Include SweetAlert CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e9ecef;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stat-card i {
    font-size: 2.5rem;
    color: #1c5daa;
    margin-bottom: 15px;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1c5daa;
    margin: 10px 0;
    line-height: 1;
}

.stat-label {
    color: #6c757d;
    font-weight: 500;
    margin: 0;
    font-size: 0.9rem;
}

.real-time-clock {
    background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%);
    color: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.dashboard-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-bottom: 20px;
    border: none;
    overflow: hidden;
}

.dashboard-card .card-header {
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 15px 20px;
}

.dashboard-card .card-header h5 {
    margin: 0;
    color: #1c5daa;
    font-weight: 600;
}

.dashboard-card .card-body {
    padding: 20px;
}

.activity-item {
    padding: 15px 0;
    border-bottom: 1px solid #f1f1f1;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-datetime {
    text-align: right;
    line-height: 1.2;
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

/* Animasi untuk stat number update */
.stat-number {
    transition: all 0.5s ease;
}

.stat-number.updated {
    animation: pulse 0.5s ease;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}
</style>

<!-- LANGSUNG KONTEN - TANPA HEADER MANUAL LAGI -->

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

<!-- Stats Cards - DITAMBAHKAN TOTAL LOGIN -->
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
            <h3 class="stat-number"><?php echo $stats['total_locations']; ?></h3>
            <p class="stat-label">Total Lokasi Peta</p>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="stat-card">
            <i class="fas fa-info-circle"></i>
            <h3 class="stat-number"><?php echo $stats['total_layanan']; ?></h3>
            <p class="stat-label">Total Layanan Informasi</p>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="stat-card">
            <i class="fas fa-images"></i>
            <h3 class="stat-number"><?php echo $stats['total_galleries']; ?></h3>
            <p class="stat-label">Total Galeri</p>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3 class="stat-number"><?php echo $stats['total_users']; ?></h3>
            <p class="stat-label">Total Admin</p>
        </div>
    </div>
</div>

<!-- ROW BARU UNTUK STATS TAMBAHAN -->
<div class="row mb-4">
    <div class="col-md-2 col-6">
        <div class="stat-card">
            <i class="fas fa-sign-in-alt"></i>
            <h3 class="stat-number"><?php echo $stats['total_logins']; ?></h3>
            <p class="stat-label">Total Login</p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activity - Dengan format tanggal lengkap -->
    <div class="col-12">
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_activities)): ?>
                    <?php 
                    // Definisikan array untuk icon dan label - DITAMBAHKAN LOGIN
                    $type_icons = [
                        'facility' => '🏢',
                        'video' => '🎥', 
                        'service' => 'ℹ️',
                        'location' => '📍',
                        'gallery' => '🖼️',
                        'user' => '👤',
                        'login' => '🔐'
                    ];
                    $type_labels = [
                        'facility' => 'Fasilitas baru ditambahkan',
                        'video' => 'Video baru diupload', 
                        'service' => 'Layanan informasi baru',
                        'location' => 'Lokasi baru ditambahkan',
                        'gallery' => 'Galeri baru ditambahkan',
                        'user' => 'User baru terdaftar',
                        'login' => 'Aktivitas login terdeteksi'
                    ];
                    
                    foreach ($recent_activities as $activity): 
                        $activity_type = $activity['type'] ?? 'unknown';
                        $activity_name = $activity['name'] ?? 'Unknown Item';
                        $activity_time = $activity['created_at'] ?? 'now';
                        
                        // Format tanggal seperti di gambar: "04 Oct 2025" dan "11:20"
                        $formatted_date = date('d M Y', strtotime($activity_time));
                        $formatted_time = date('H:i', strtotime($activity_time));
                    ?>
                        <div class="activity-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong class="d-block">
                                        <?php echo $type_icons[$activity_type] ?? '📝'; ?>
                                        <?php echo htmlspecialchars($activity_name); ?>
                                    </strong>
                                    <small class="text-muted">
                                        <?php echo $type_labels[$activity_type] ?? 'Aktivitas baru'; ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <div class="activity-datetime">
                                        <div class="activity-date"><?php echo $formatted_date; ?></div>
                                        <div class="activity-time"><?php echo $formatted_time; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Tampilan default ketika tidak ada aktivitas -->
                    <div class="activity-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <strong class="d-block">👋 Selamat datang di Dashboard</strong>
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
                                <strong class="d-block">🚀 Session admin aktif</strong>
                                <small class="text-muted">Anda login sebagai administrator</small>
                            </div>
                            <div class="text-end">
                                <div class="activity-datetime">
                                    <div class="activity-date"><?php echo date('d M Y'); ?></div>
                                    <div class="activity-time"><?php echo date('H:i'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
// Fungsi untuk menampilkan notifikasi SweetAlert
function showAlert(title, text, icon) {
    Swal.fire({
        title: title,
        text: text,
        icon: icon,
        confirmButtonColor: '#1c5daa',
        timer: 3000,
        timerProgressBar: true,
        showClass: {
            popup: 'animate__animated animate__fadeInDown'
        },
        hideClass: {
            popup: 'animate__animated animate__fadeOutUp'
        }
    });
}

// Tampilkan notifikasi jika ada data notifikasi dari session
<?php if (isset($swal_data)): ?>
document.addEventListener('DOMContentLoaded', function() {
    showAlert('<?php echo $swal_data['title']; ?>', '<?php echo $swal_data['text']; ?>', '<?php echo $swal_data['icon']; ?>');
});
<?php endif; ?>
</script>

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

// Auto refresh stats setiap 30 detik (opsional)
setTimeout(() => {
    // Refresh halaman untuk update statistik terbaru
    window.location.reload();
}, 30000);
</script>

<?php include 'includes/footer.php'; ?>