<?php
// Start session dengan error handling
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Load koneksi database - PASTIKAN PATH BENAR
$koneksi_path = 'koneksi.php';
if (!file_exists($koneksi_path)) {
    die("File koneksi.php tidak ditemukan! Path: " . realpath($koneksi_path));
}

require_once $koneksi_path;

// Test koneksi database
if (!isDBConnected()) {
    $_SESSION['error'] = "Database connection failed. System maintenance in progress.";
    header("Location: login.php");
    exit;
}

// --------------------
// 🔁 REDIRECT OTOMATIS JIKA SUDAH LOGIN
// --------------------
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    if (basename($_SERVER['PHP_SELF']) != 'dashboard.php' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: admin/dashboard.php");
        exit();
    }
}

// --------------------
// 🔐 PROSES LOGIN - FIXED VERSION DENGAN FOTO
// --------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi input
    if (empty($_POST['username']) || empty($_POST['password'])) {
        $_SESSION['error'] = "Username dan password harus diisi!";
        header("Location: login.php");
        exit;
    }

    $username = dbEscape($_POST['username']);
    $password = $_POST['password'];

    // Query user - HANYA ADMIN
    $query = "SELECT * FROM registrasi WHERE username = '$username' AND role = 'admin' AND is_deleted = 0";
    $result = dbQuery($query);

    if ($result === false) {
        $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
        header("Location: login.php");
        exit;
    }

    // Handle result object
    if (is_object($result)) {
        if (dbNumRows($result) == 1) {
            $user = dbFetchArray($result);
            
            // Cek password hash
            if (password_verify($password, $user['password'])) {
                // SET SESSION DATA FIRST dengan session_regenerate_id untuk security
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                
                // FIX: Set foto from database saat login
                $_SESSION['foto'] = $user['foto'];
                $_SESSION['avatar_timestamp'] = time();
                
                $_SESSION['login_success'] = true;
                $_SESSION['last_activity'] = time();
                $_SESSION['created'] = time();
                
                // Commit session data
                session_write_close();

                // Redirect ke dashboard admin
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $_SESSION['error'] = "Password salah!";
                header("Location: login.php");
                exit;
            }
        } else {
            $_SESSION['error'] = "Username tidak ditemukan atau bukan admin!";
            header("Location: login.php");
            exit;
        }
    } else {
        $_SESSION['error'] = "Format data tidak valid!";
        header("Location: login.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login Admin - Batam Aerocity</title>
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
        max-width: 400px;
        text-align: center;
      }
      .login-card img {
        width: 200px;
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
      .btn-login {
        background-color: #1c5daa !important;
        color: #ffffff !important;
        border-radius: 6px;
        padding: 8px 20px;
        transition: all 0.3s ease;
        border: none;
        font-size: 16px;
        font-weight: 500;
      }
      .btn-login:hover {
        background-color: #15457d !important;
      }
      .alert {
        border-radius: 6px;
        padding: 10px 15px;
        margin-bottom: 15px;
      }
    </style>
</head>
<body style="background-color: #eff6fd">
  <div class="login-wrapper">
    <div class="login-card">
      <img src="images/logo_BA2.png" alt="Logo Batam AeroCity" />
      <h4>Login Admin</h4>
      <span class="badge">Administrator System</span>
      <p class="text-muted mt-2">Masukkan kredensial admin</p>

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

      <form action="login.php" method="POST">
        <div class="form-group">
          <i class="bi bi-person"></i>
          <input type="text" class="form-control" name="username" placeholder="Username Admin" required />
        </div>
        <div class="form-group">
          <i class="bi bi-lock"></i>
          <input type="password" class="form-control" name="password" placeholder="Password" required />
        </div>
        
        <div class="d-flex justify-content-end gap-2 mt-3">
          <a href="index.php" class="btn btn-secondary">Kembali</a>
          <button type="submit" class="btn btn-login">Masuk</button>
        </div>
      </form>

      <div class="text-center mt-4">
        <a href="lupa_password.php" class="text-decoration-none small">
          <i class="bi bi-question-circle"></i> Lupa Password?
        </a>
      </div>
    </div>
  </div>
</body>
</html>