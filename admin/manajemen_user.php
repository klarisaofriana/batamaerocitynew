<?php
// FIX PRETTY PRINT - CLEAN OUTPUT BUFFER
if (ob_get_level()) ob_clean();
ob_start();

require_once 'includes/auth-check.php';
require_once '../koneksi.php';

$page_title = "Manajemen User - Batam Aerocity";

// Process actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Set limits for processing
    ini_set('memory_limit', '512M');
    ini_set('max_execution_time', 300);
    
    // SECURITY: Escape session user_id
    $current_admin_id = dbEscape($_SESSION['user_id']);
    
    // Handle user deletion - GUNAKAN SOFT DELETE
    if (isset($_POST['delete_user'])) {
        $user_id = dbEscape($_POST['user_id']);
        
        // Prevent self-deletion
        if ($user_id == $current_admin_id) {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => 'Tidak dapat menghapus akun sendiri!',
                'icon' => 'error'
            ];
        } else {
            // Soft delete user (set is_deleted = 1)
            if (dbQuery("UPDATE registrasi SET is_deleted = 1, status = 'inactive' WHERE id = '$user_id'")) {
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'User berhasil dihapus!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Gagal menghapus user!',
                    'icon' => 'error'
                ];
            }
        }
        
        header("Location: manajemen_user.php");
        exit();
    }
    
    // Handle user status update
    if (isset($_POST['update_status'])) {
        $user_id = dbEscape($_POST['user_id']);
        $status = dbEscape($_POST['status']);
        
        // Prevent self-deactivation
        if ($user_id == $current_admin_id && $status == 'inactive') {
            $_SESSION['swal'] = [
                'title' => 'Error!',
                'text' => 'Tidak dapat menonaktifkan akun sendiri!',
                'icon' => 'error'
            ];
        } else {
            if (dbQuery("UPDATE registrasi SET status = '$status' WHERE id = '$user_id'")) {
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Status user berhasil diupdate!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Gagal mengupdate status user!',
                    'icon' => 'error'
                ];
            }
        }
        
        header("Location: manajemen_user.php");
        exit();
    }
    
    // Handle user edit
    if (isset($_POST['edit_user'])) {
        $user_id = dbEscape($_POST['user_id']);
        $username = trim(dbEscape($_POST['username']));
        $email = trim(dbEscape($_POST['email']));
        $no_hp = trim(dbEscape($_POST['no_hp']));
        $role = trim(dbEscape($_POST['role']));
        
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
                            no_hp = '$no_hp',
                            role = '$role'
                            WHERE id = '$user_id'";
            
            if (dbQuery($query_update)) {
                $_SESSION['swal'] = [
                    'title' => 'Berhasil!',
                    'text' => 'Data user berhasil diupdate!',
                    'icon' => 'success'
                ];
            } else {
                $_SESSION['swal'] = [
                    'title' => 'Error!',
                    'text' => 'Error mengupdate data user!',
                    'icon' => 'error'
                ];
            }
        }
        
        header("Location: manajemen_user.php");
        exit();
    }
}

// Get all users data - HANYA USER YANG TIDAK DIHAPUS
$users_result = dbQuery("SELECT * FROM registrasi WHERE is_deleted = 0 ORDER BY created_at DESC");
$users = [];
if ($users_result && $users_result->num_rows > 0) {
    while ($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Handle session messages for SweetAlert
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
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

.manajemen-container {
    padding: 15px;
    margin: 0;
    transition: all 0.3s ease;
    width: 100%; /* Full width */
    box-sizing: border-box;
}

.manajemen-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    background: white;
    width: 100%;
}

.manajemen-card .card-header {
    background: #1c5daa; /* BIRU SOLID */
    border-bottom: none;
    padding: 20px 25px;
    position: relative;
    overflow: hidden;
}

.manajemen-card .card-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 120px;
    height: 120px;
    background: #f8a01c; /* KUNING SOLID */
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
    background: #f8a01c; /* KUNING SOLID */
}

.header-badge {
    background: #f8a01c; /* KUNING SOLID */
    color: white;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    display: inline-block;
    margin-top: 8px;
    box-shadow: 0 2px 8px rgba(248, 160, 28, 0.3);
}

.manajemen-card .card-body {
    padding: 25px;
}

.table-container {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    width: 100%;
    overflow-x: auto;
}

.user-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    min-width: 100%;
}

.user-table th {
    background: #1c5daa; /* BIRU SOLID */
    color: white;
    font-weight: 600;
    padding: 12px 15px;
    text-align: left;
    border: none;
    white-space: nowrap;
}

.user-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #e9ecef;
    vertical-align: middle;
    white-space: nowrap;
}

.user-table tr:hover {
    background-color: #f8f9fa;
}

.user-table tr:last-child td {
    border-bottom: none;
}

/* ===== STATUS BADGE SESUAI DENGAN PETA_ADMIN.PHP ===== */
.status-badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s ease;
}

.status-badge:hover {
    transform: scale(1.05);
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

.status-active {
    background: #198754 !important; /* HIJAU SOLID seperti di peta_admin */
    color: white !important;
    border: none;
}

.status-inactive {
    background: #6c757d !important; /* ABU-ABU SOLID seperti di peta_admin */
    color: white !important;
    border: none;
}

.role-badge {
    background: #e3f2fd;
    color: #1c5daa;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid #bbdefb;
}

/* ===== TOMBOL AKSI SESUAI DENGAN PETA_ADMIN.PHP ===== */
.btn-action {
    border: none;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 2px;
}

.btn-edit {
    background: #1c5daa; /* BIRU SOLID */
    color: white;
}

.btn-edit:hover {
    background: #144a8c; /* BIRU TUA SOLID */
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(28, 93, 170, 0.3);
}

.btn-delete {
    background: #dc3545; /* MERAH SOLID seperti di peta_admin */
    color: white;
}

.btn-delete:hover {
    background: #c82333;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
}

/* ===== TOMBOL STATUS YANG BERUBAH WARNA ===== */
.btn-status {
    border: none;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 2px;
}

/* Tombol status untuk user AKTIF (warna kuning - untuk menonaktifkan) */
.btn-status-active {
    background: #f8a01c !important; /* KUNING */
    color: white !important;
}

.btn-status-active:hover {
    background: #e59419 !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(248, 160, 28, 0.3);
}

/* Tombol status untuk user NONAKTIF (warna hijau - untuk mengaktifkan) */
.btn-status-inactive {
    background: #198754 !important; /* HIJAU seperti di peta_admin */
    color: white !important;
}

.btn-status-inactive:hover {
    background: #157347 !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(25, 135, 84, 0.3);
}

.btn-primary-custom {
    background: #1c5daa; /* BIRU SOLID */
    border: none;
    color: white;
    padding: 8px 20px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 13px;
}

.btn-primary-custom:hover {
    background: #144a8c; /* BIRU TUA SOLID */
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(28, 93, 170, 0.3);
    color: white;
}

.btn-secondary {
    background: #6c757d;
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 13px;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    color: white;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 48px;
    margin-bottom: 15px;
    color: #dee2e6;
}

/* Modal Styles */
.modal-content {
    border: none;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.modal-header {
    background: #1c5daa; /* BIRU SOLID */
    color: white;
    border-bottom: none;
    border-radius: 12px 12px 0 0;
    padding: 20px 25px;
}

.modal-header .btn-close {
    filter: invert(1);
    opacity: 0.8;
}

.modal-header .btn-close:hover {
    opacity: 1;
}

.form-control {
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 10px 12px;
    transition: all 0.3s ease;
    font-size: 14px;
    background: #ffffff;
}

.form-control:focus {
    border-color: #1c5daa;
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.15);
    background: #ffffff;
}

.form-label {
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    margin-bottom: 6px;
}

.stats-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border-left: 4px solid #1c5daa; /* BIRU SOLID */
}

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #1c5daa; /* BIRU SOLID */
    margin-bottom: 5px;
}

.stat-label {
    font-size: 12px;
    color: #6c757d;
    font-weight: 600;
    text-transform: uppercase;
}

/* Badge untuk "Anda" */
.badge.bg-warning {
    background: #f8a01c !important; /* KUNING SOLID */
    color: white;
}

/* Perbaikan layout agar full width */
.container-fluid {
    padding: 0;
    margin: 0;
}

.row {
    margin: 0;
}

.col {
    padding: 0;
}

/* Pastikan tabel memenuhi container */
.table-responsive {
    width: 100%;
}

@media (max-width: 768px) {
    .manajemen-container {
        margin-left: 0;
        padding: 10px;
        width: 100%;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    .user-table {
        min-width: 100%;
    }
    
    .stats-container {
        grid-template-columns: 1fr;
    }
    
    .user-table th,
    .user-table td {
        padding: 8px 10px;
        font-size: 12px;
    }
}

@media (max-width: 1200px) {
    .manajemen-container {
        margin-left: 0;
        width: 100%;
    }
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

// Fungsi untuk konfirmasi hapus user
function confirmDelete(userId, username) {
    Swal.fire({
        title: 'Yakin hapus user?',
        html: `User <strong>${username}</strong> akan dihapus secara permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Submit form untuk hapus user
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manajemen_user.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'user_id';
            input.value = userId;
            
            const deleteInput = document.createElement('input');
            deleteInput.type = 'hidden';
            deleteInput.name = 'delete_user';
            deleteInput.value = '1';
            
            form.appendChild(input);
            form.appendChild(deleteInput);
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Fungsi untuk update status user - SESUAI DENGAN PETA_ADMIN
function updateStatus(userId, username, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    const statusText = newStatus === 'active' ? 'aktifkan' : 'nonaktifkan';
    
    Swal.fire({
        title: 'Update Status User',
        html: `Yakin ingin ${statusText} user <strong>${username}</strong>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: `Ya, ${statusText}`,
        cancelButtonText: 'Batal',
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Submit form untuk update status
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manajemen_user.php';
            
            const userIdInput = document.createElement('input');
            userIdInput.type = 'hidden';
            userIdInput.name = 'user_id';
            userIdInput.value = userId;
            
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = newStatus;
            
            const updateInput = document.createElement('input');
            updateInput.type = 'hidden';
            updateInput.name = 'update_status';
            updateInput.value = '1';
            
            form.appendChild(userIdInput);
            form.appendChild(statusInput);
            form.appendChild(updateInput);
            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Fungsi untuk edit user (buka modal)
function editUser(userId, username, email, noHp, role) {
    document.getElementById('editUserId').value = userId;
    document.getElementById('editUsername').value = username;
    document.getElementById('editEmail').value = email;
    document.getElementById('editNoHp').value = noHp || '';
    document.getElementById('editRole').value = role;
    
    // Show modal
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
    editModal.show();
}
</script>

<div class="manajemen-container">
    <div class="card manajemen-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="mb-1 text-white"><i class="fas fa-users-cog me-2"></i>Manajemen User</h4>
                    <p class="mb-0 text-white opacity-85 small">Kelola semua user dan administrator sistem</p>
                </div>
                <div class="text-end">
                    <div class="header-badge">
                        <i class="fas fa-database me-1"></i><?php echo count($users); ?> User
                    </div>
                </div>
            </div>
            <div class="header-accent"></div>
        </div>
        <div class="card-body">
            <!-- Statistics Cards - HANYA 3 ITEM -->
            <div class="stats-container">
                <?php
                // QUERY UNTUK STATISTIK YANG LEBIH AKURAT
                $admin_users_result = dbQuery("SELECT COUNT(*) as admin FROM registrasi WHERE role = 'admin' AND is_deleted = 0");
                $active_users_result = dbQuery("SELECT COUNT(*) as active FROM registrasi WHERE status = 'active' AND is_deleted = 0");
                $inactive_users_result = dbQuery("SELECT COUNT(*) as inactive FROM registrasi WHERE status = 'inactive' AND is_deleted = 0");
                
                $admin_users = $admin_users_result ? $admin_users_result->fetch_assoc()['admin'] : 0;
                $active_users = $active_users_result ? $active_users_result->fetch_assoc()['active'] : 0;
                $inactive_users = $inactive_users_result ? $inactive_users_result->fetch_assoc()['inactive'] : 0;
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $admin_users; ?></div>
                    <div class="stat-label">Total Admin</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $active_users; ?></div>
                    <div class="stat-label">Total Aktif</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $inactive_users; ?></div>
                    <div class="stat-label">Total Nonaktif</div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <?php if (!empty($users)): ?>
                    <table class="user-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>No HP</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): 
                                $isActive = ($user['status'] === 'active' || $user['status'] === null);
                                $statusClass = $isActive ? 'btn-status-active' : 'btn-status-inactive';
                                $statusTitle = $isActive ? 'Nonaktifkan User' : 'Aktifkan User';
                            ?>
                                <tr>
                                    <td><strong>#<?php echo htmlspecialchars($user['id']); ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user-circle me-2 text-muted"></i>
                                            <?php echo htmlspecialchars($user['username']); ?>
                                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-warning ms-2">Anda</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['no_hp'] ?: '-'); ?></td>
                                    <td>
                                        <span class="role-badge">
                                            <i class="fas fa-user-tag me-1"></i>
                                            <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $isActive ? 'status-active' : 'status-inactive'; ?>">
                                            <i class="fas fa-circle me-1" style="font-size: 6px;"></i>
                                            <?php echo htmlspecialchars(ucfirst($user['status'] ?: 'active')); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap">
                                            <button class="btn-action btn-edit" 
                                                    onclick="editUser(
                                                        '<?php echo $user['id']; ?>',
                                                        '<?php echo addslashes($user['username']); ?>',
                                                        '<?php echo addslashes($user['email']); ?>',
                                                        '<?php echo addslashes($user['no_hp']); ?>',
                                                        '<?php echo addslashes($user['role']); ?>'
                                                    )"
                                                    title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button class="btn-action <?php echo $statusClass; ?>" 
                                                    onclick="updateStatus(
                                                        '<?php echo $user['id']; ?>',
                                                        '<?php echo addslashes($user['username']); ?>',
                                                        '<?php echo $user['status'] ?: 'active'; ?>'
                                                    )"
                                                    title="<?php echo $statusTitle; ?>">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                            
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn-action btn-delete" 
                                                        onclick="confirmDelete(
                                                            '<?php echo $user['id']; ?>',
                                                            '<?php echo addslashes($user['username']); ?>'
                                                        )"
                                                        title="Hapus User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-action btn-delete" disabled title="Tidak dapat menghapus akun sendiri">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h5>Tidak ada user</h5>
                        <p>Belum ada user yang terdaftar dalam sistem.</p>
                    </div>
                <?php endif; ?>
            </div>

           <div class="d-flex justify-content-end border-top pt-3 mt-4">
    <a href="register_admin.php" class="btn btn-primary-custom">
        <i class="fas fa-user-plus me-1"></i>Tambah User Baru
    </a>
</div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="manajemen_user.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">
                        <i class="fas fa-edit me-2"></i>Edit User
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="editUserId">
                    <input type="hidden" name="edit_user" value="1">
                    
                    <div class="mb-3">
                        <label for="editUsername" class="form-label">Username</label>
                        <input type="text" class="form-control" id="editUsername" name="username" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editEmail" class="form-label">Email</label>
                        <input type="email" class="form-control" id="editEmail" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editNoHp" class="form-label">Nomor HP</label>
                        <input type="tel" class="form-control" id="editNoHp" name="no_hp" placeholder="Contoh: 081234567890">
                    </div>
                    
                    <div class="mb-3">
                        <label for="editRole" class="form-label">Role</label>
                        <select class="form-control" id="editRole" name="role" required>
                            <option value="admin">Administrator</option>
                            <option value="user">User</option>
                            <option value="moderator">Moderator</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="fas fa-save me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php 
include 'includes/footer.php'; 
?>