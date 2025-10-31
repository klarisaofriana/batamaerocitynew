<?php
session_start();
require_once 'koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['username']) && $_SESSION['role'] == 'admin') {
    header("Location: admin/dashboard.php");
    exit();
}

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = dbEscape($_POST['email']);
    
    if (empty($email)) {
        $_SESSION['error'] = "Email harus diisi!";
        header("Location: lupa_password.php");
        exit;
    }

    // Validasi format email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Format email tidak valid!";
        header("Location: lupa_password.php");
        exit;
    }

    // Cek apakah email terdaftar dan user adalah admin
    $query = "SELECT * FROM registrasi WHERE email = '$email' AND role = 'admin' AND is_deleted = 0";
    $result = dbQuery($query);

    // ⚠️ PERBAIKAN: Cek result dengan benar
    if ($result === false) {
        $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
        header("Location: lupa_password.php");
        exit;
    }

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Generate token reset password
        $token = bin2hex(random_bytes(16));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // DEBUG: Tampilkan data sebelum update
        error_log("DEBUG: Updating token for user ID: " . $user['id']);
        error_log("DEBUG: Token: " . $token);
        error_log("DEBUG: Expires: " . $expires);
        
        // Simpan token ke database
        $updateQuery = "UPDATE registrasi SET reset_token = '$token', reset_expires = '$expires' WHERE id = '{$user['id']}'";
        error_log("DEBUG: Update Query: " . $updateQuery);
        
        $updateResult = dbQuery($updateQuery);
        
        // DEBUG: Cek hasil update
        error_log("DEBUG: Update Result: " . ($updateResult ? "SUCCESS" : "FAILED"));
        
        if ($updateResult !== false) {
            // Verifikasi bahwa data benar-benar terupdate
            $verifyQuery = "SELECT reset_token, reset_expires FROM registrasi WHERE id = '{$user['id']}'";
            $verifyResult = dbQuery($verifyQuery);
            
            if ($verifyResult && $verifyResult->num_rows > 0) {
                $verified = $verifyResult->fetch_assoc();
                error_log("DEBUG: Verified Token: " . ($verified['reset_token'] ?? 'NULL'));
                error_log("DEBUG: Verified Expires: " . ($verified['reset_expires'] ?? 'NULL'));
                
                // Jika token berhasil disimpan, tampilkan link
                if ($verified['reset_token'] === $token) {
                    $base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
                    $resetLink = $base_url . "/reset_password.php?token=" . $token;
                    
                    $_SESSION['success'] = "Link reset password telah dibuat.<br><br>
                                          <strong>Link Reset Password:</strong><br>
                                          <input type='text' class='form-control mt-2' value='$resetLink' readonly onclick='this.select()' style='cursor: pointer;'><br>
                                          <small class='text-muted'>Klik link di atas untuk select, lalu copy. Link berlaku 1 jam.</small>";
                } else {
                    $_SESSION['error'] = "Gagal menyimpan token. Silakan coba lagi.";
                    error_log("ERROR: Token mismatch after update");
                }
            } else {
                $_SESSION['error'] = "Gagal verifikasi token. Silakan coba lagi.";
                error_log("ERROR: Verification query failed");
            }
        } else {
            $_SESSION['error'] = "Gagal membuat token reset. Silakan coba lagi.";
            error_log("ERROR: Failed to update reset token for user: " . $user['id']);
        }
        
    } else {
        $_SESSION['error'] = "Email tidak ditemukan atau bukan admin!";
    }
    
    header("Location: lupa_password.php");
    exit;
}
?>

<!-- HTML CODE TETAP SAMA -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Lupa Password - Batam Aerocity</title>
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
        max-width: 500px;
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
      .copy-link {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 8px;
        margin: 10px 0;
        font-size: 0.8rem;
        word-break: break-all;
        cursor: pointer;
      }
      .copy-link:hover {
        background: #e9ecef;
      }
      .info-box {
        background: #e7f3ff;
        border: 1px solid #b3d9ff;
        border-radius: 6px;
        padding: 15px;
        margin: 15px 0;
        text-align: left;
      }
      .info-box ul {
        margin-bottom: 0;
        padding-left: 20px;
      }
      .info-box li {
        margin-bottom: 5px;
        font-size: 0.9rem;
      }
    </style>
</head>
<body style="background-color: #eff6fd">
  <div class="login-wrapper">
    <div class="login-card">
      <img src="images/logo_BA2.png" alt="Logo Batam AeroCity" />
      <h4>Lupa Password</h4>
      <span class="badge">Admin System</span>
      <p class="text-muted mt-2">Masukkan email admin untuk reset password</p>

      <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger">
        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
      </div>
      <?php endif; ?>

      <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
      </div>
      <?php endif; ?>

      <form action="lupa_password.php" method="POST">
        <div class="form-group">
          <i class="bi bi-envelope"></i>
          <input type="email" class="form-control" name="email" placeholder="Email admin terdaftar" required />
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-4">
          <a href="login.php" class="link-secondary">
            <i class="bi bi-arrow-left"></i> Kembali ke Login
          </a>
          <button type="submit" class="btn btn-primary">Reset Password</button>
        </div>
      </form>

      <div class="info-box">
        <strong><i class="bi bi-info-circle"></i> Cara Reset Password:</strong>
        <ul>
          <li>Masukkan email admin yang terdaftar</li>
          <li>Klik tombol "Reset Password"</li>
          <li>Salin link yang muncul dan buka di browser</li>
          <li>Setel password baru Anda</li>
          <li>Login dengan password baru</li>
        </ul>
      </div>
    </div>
  </div>

  <script>
  // Auto-select link ketika diklik
  document.addEventListener('DOMContentLoaded', function() {
    const linkInputs = document.querySelectorAll('input[readonly]');
    linkInputs.forEach(input => {
      input.addEventListener('click', function() {
        this.select();
        document.execCommand('copy');
        // Tampilkan notifikasi copy
        const originalBorder = this.style.borderColor;
        this.style.borderColor = '#28a745';
        this.style.transition = 'border-color 0.3s';
        setTimeout(() => {
          this.style.borderColor = originalBorder;
        }, 1000);
      });
    });
  });
  </script>
</body>
</html>