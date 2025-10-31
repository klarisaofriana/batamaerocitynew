<?php
session_start();
require_once 'koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['username']) && $_SESSION['role'] == 'admin') {
    header("Location: admin/dashboard.php");
    exit();
}

// Debug token
error_log("Token Received: " . ($_GET['token'] ?? 'NULL'));

$token = dbEscape($_GET['token'] ?? '');
$error = '';
$validToken = false;
$user_id = null;

// Validasi token
if (!empty($token)) {
    // PERBAIKAN: Query yang lebih sederhana untuk debug
    $query = "SELECT id, reset_expires FROM registrasi WHERE reset_token = '$token' AND role = 'admin' AND is_deleted = 0";
    error_log("SQL Query: " . $query);
    
    $result = dbQuery($query);
    
    if ($result) {
        error_log("Query executed successfully");
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $expires = $user['reset_expires'];
            $current_time = date('Y-m-d H:i:s');
            
            error_log("Token expires: " . $expires);
            error_log("Current time: " . $current_time);
            
            // Check if token is still valid
            if (strtotime($expires) > strtotime($current_time)) {
                $validToken = true;
                $user_id = $user['id'];
                error_log("Token VALID for user ID: " . $user_id);
            } else {
                $error = "Token reset password sudah kadaluarsa!";
                error_log("Token EXPIRED");
            }
        } else {
            $error = "Token reset password tidak valid!";
            error_log("Token NOT FOUND in database");
        }
    } else {
        $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        error_log("QUERY FAILED");
    }
} else {
    $error = "Token reset password tidak ditemukan.";
    error_log("NO TOKEN PROVIDED");
}

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $validToken) {
    $newPassword = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $_SESSION['error'] = "Password dan konfirmasi password harus diisi!";
        header("Location: reset_password.php?token=$token");
        exit;
    }
    
    if ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = "Password dan konfirmasi password tidak cocok!";
        header("Location: reset_password.php?token=$token");
        exit;
    }
    
    if (strlen($newPassword) < 6) {
        $_SESSION['error'] = "Password minimal 6 karakter!";
        header("Location: reset_password.php?token=$token");
        exit;
    }
    
    // Hash password baru
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update password dan hapus token
    $updateQuery = "UPDATE registrasi SET password = '$hashedPassword', reset_token = NULL, reset_expires = NULL WHERE id = $user_id";
    $updateResult = dbQuery($updateQuery);
    
    if ($updateResult) {
        $_SESSION['success'] = "Password berhasil direset! Silakan login dengan password baru Anda.";
        header("Location: login.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal reset password. Silakan coba lagi.";
        header("Location: reset_password.php?token=$token");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reset Password - Batam Aerocity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
      .login-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        background: #eff6fd;
        padding: 20px;
      }
      .login-card {
        background: #ffffff;
        padding: 40px 30px;
        border-radius: 8px;
        box-shadow: 6px 6px 0px #1c5daa;
        width: 100%;
        max-width: 450px;
        text-align: center;
      }
      .login-card img {
        width: 180px;
        margin-bottom: 20px;
      }
      .login-card h4 {
        font-weight: bold;
        margin-bottom: 5px;
        color: #1c5daa;
      }
      .login-card .badge {
        background: #1c5daa;
        color: white;
        font-size: 0.8rem;
        padding: 4px 12px;
        border-radius: 20px;
      }
      .form-control {
        border-radius: 6px;
        padding-left: 35px;
      }
      .form-group {
        position: relative;
        margin-bottom: 15px;
      }
      .form-group i {
        position: absolute;
        top: 50%;
        left: 10px;
        transform: translateY(-50%);
        color: #999;
      }
      .btn-primary {
        background-color: #1c5daa !important;
        color: #ffffff !important;
        border-radius: 6px;
        padding: 8px 20px;
        transition: all 0.3s ease;
        border: none;
        font-size: 16px;
        font-weight: 500;
      }
      .btn-primary:hover {
        background-color: #15457d !important;
      }
      .link-secondary {
        color: #1c5daa;
        text-decoration: none;
        font-weight: 500;
      }
      .link-secondary:hover {
        color: #15457d;
        text-decoration: underline;
      }
      .alert {
        border-radius: 6px;
        padding: 10px 15px;
        margin-bottom: 15px;
      }
      .password-strength {
        margin-top: 5px;
        font-size: 0.8rem;
      }
      .strength-weak { color: #dc3545; }
      .strength-medium { color: #ffc107; }
      .strength-strong { color: #28a745; }
      .debug-info {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 6px;
        padding: 10px;
        margin: 10px 0;
        font-size: 0.8rem;
        color: #856404;
        display: none; /* Sembunyikan di production */
      }
    </style>
</head>
<body style="background-color: #eff6fd">
  <div class="login-wrapper">
    <div class="login-card">
      <img src="images/logo_BA2.png" alt="Logo Batam AeroCity" />
      <h4>Reset Password</h4>
      <span class="badge">Admin System</span>

      <!-- Debug Info (Hapus di production) -->
      <div class="debug-info">
        <strong>Debug Info:</strong><br>
        Token: <?php echo htmlspecialchars($token); ?><br>
        Valid: <?php echo $validToken ? 'YES' : 'NO'; ?><br>
        Error: <?php echo $error; ?>
      </div>

      <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger">
        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
      <div class="alert alert-danger">
        <?= $error ?>
        <div class="mt-2">
          <a href="lupa_password.php" class="btn btn-sm btn-outline-primary">Minta Link Baru</a>
        </div>
      </div>
      <?php elseif ($validToken): ?>
      
      <p class="text-muted">Masukkan password baru untuk akun admin</p>

      <form action="reset_password.php?token=<?= $token ?>" method="POST" id="resetForm">
        <div class="form-group">
          <i class="bi bi-lock"></i>
          <input type="password" class="form-control" name="password" id="password" placeholder="Password Baru" required minlength="6" />
          <div class="password-strength" id="passwordStrength"></div>
        </div>
        <div class="form-group">
          <i class="bi bi-lock-fill"></i>
          <input type="password" class="form-control" name="confirm_password" id="confirmPassword" placeholder="Konfirmasi Password Baru" required minlength="6" />
          <div class="password-strength" id="confirmMessage"></div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-4">
          <a href="login.php" class="link-secondary">
            <i class="bi bi-arrow-left"></i> Kembali ke Login
          </a>
          <button type="submit" class="btn btn-primary" id="submitBtn">Reset Password</button>
        </div>
      </form>
      
      <?php endif; ?>
    </div>
  </div>

  <script>
  // Password strength checker
  document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthText = document.getElementById('passwordStrength');
    let strength = '';
    let color = '';
    
    if (password.length === 0) {
      strength = '';
    } else if (password.length < 6) {
      strength = 'Lemah - minimal 6 karakter';
      color = 'strength-weak';
    } else if (password.length < 8) {
      strength = 'Sedang';
      color = 'strength-medium';
    } else {
      strength = 'Kuat';
      color = 'strength-strong';
    }
    
    strengthText.innerHTML = strength;
    strengthText.className = 'password-strength ' + color;
  });

  // Password confirmation checker
  document.getElementById('confirmPassword').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    const message = document.getElementById('confirmMessage');
    
    if (confirmPassword.length === 0) {
      message.innerHTML = '';
    } else if (password === confirmPassword) {
      message.innerHTML = '✓ Password cocok';
      message.className = 'password-strength strength-strong';
    } else {
      message.innerHTML = '✗ Password tidak cocok';
      message.className = 'password-strength strength-weak';
    }
  });

  // Form validation
  document.getElementById('resetForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (password !== confirmPassword) {
      e.preventDefault();
      alert('Password dan konfirmasi password tidak cocok!');
      return false;
    }
    
    if (password.length < 6) {
      e.preventDefault();
      alert('Password minimal 6 karakter!');
      return false;
    }
    
    return true;
  });
  </script>
</body>
</html>