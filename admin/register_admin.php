<?php
require_once 'includes/auth-check.php';
require_once '../koneksi.php';

$page_title = "Registrasi Admin Baru - Batam Aerocity";

// PROSES REGISTRASI JIKA ADA POST REQUEST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil dan bersihkan input
    $username = trim(dbEscape($_POST['username']));
    $email = trim(dbEscape($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $no_hp = trim(dbEscape($_POST['no_hp']));

    // ==== VALIDASI INPUT ====
    $errors = [];

    // Validasi field wajib
    if (empty($username)) {
        $errors[] = "Username wajib diisi!";
    }
    if (empty($email)) {
        $errors[] = "Email wajib diisi!";
    }
    if (empty($password)) {
        $errors[] = "Password wajib diisi!";
    }

    // Validasi username (hanya jika tidak kosong)
    if (!empty($username) && (strlen($username) < 3 || strlen($username) > 50)) {
        $errors[] = "Username harus 3-50 karakter!";
    }

    // Validasi email (hanya jika tidak kosong)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid!";
    }

    // Validasi nomor HP (opsional)
    if (!empty($no_hp) && !preg_match('/^[0-9]{10,13}$/', $no_hp)) {
        $errors[] = "Format nomor HP tidak valid! (10-13 digit angka)";
    }

    // ==== VALIDASI PASSWORD ====
    if (!empty($password)) {
        if ($password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak sesuai!";
        }

        // Minimal 6 karakter, maksimal 8 karakter
        if (strlen($password) < 6) {
            $errors[] = "Password harus minimal 6 karakter!";
        }
        if (strlen($password) > 8) {
            $errors[] = "Password maksimal 8 karakter!";
        }

        // Validasi simbol
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "Password harus mengandung minimal 1 simbol (!@#$% dll)!";
        }
    }

    // ==== CEK USERNAME / EMAIL SUDAH ADA ====
    if (empty($errors) && !empty($username) && !empty($email)) {
        $check_query = "SELECT id FROM registrasi WHERE (username = '$username' OR email = '$email') AND is_deleted = 0";
        $check_result = dbQuery($check_query);

        if ($check_result && $check_result->num_rows > 0) {
            $errors[] = "Username atau email sudah terdaftar!";
        }
    }

    // ==== SIMPAN DATA BARU - ROLE ADMIN ====
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // PASTIKAN role selalu 'admin' untuk registrasi melalui form ini
        $role = 'admin';
        $is_deleted = 0;

        $insert_query = "INSERT INTO registrasi (username, email, password, no_hp, role, is_deleted, created_at)
                         VALUES ('$username', '$email', '$hashed_password', '$no_hp', '$role', $is_deleted, NOW())";

        $insert_result = dbQuery($insert_query);

        if ($insert_result) {
            $_SESSION['swal'] = [
                'title' => 'Berhasil!',
                'text' => 'Admin baru berhasil didaftarkan! Role otomatis sebagai ADMIN.',
                'icon' => 'success'
            ];
            header("Location: register_admin.php");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data. Silakan coba lagi.";
        }
    }

    // Jika ada error, simpan ke session untuk ditampilkan
    if (!empty($errors)) {
        $_SESSION['swal'] = [
            'title' => 'Error!',
            'text' => implode("<br>", $errors),
            'icon' => 'error'
        ];
    }
}

// Handle session messages for SweetAlert
if (isset($_SESSION['swal'])) {
    $swal_data = $_SESSION['swal'];
    unset($_SESSION['swal']);
}

include 'includes/header.php';
?>

<!-- Include SweetAlert CSS & JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Include Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
:root {
    --primary-blue: #1c5daa;
    --primary-blue-dark: #144a8c;
    --accent-yellow: #f8a01c;
    --accent-yellow-light: #ffb74d;
}

.register-admin-container {
    padding: 20px;
    width: 100%;
    margin: 0;
    box-sizing: border-box;
}

.register-admin-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    background: white;
}

.register-admin-card .card-header {
    background: #1c5daa; /* BIRU SOLID */
    border-bottom: none;
    padding: 20px 25px;
    position: relative;
    overflow: hidden;
}

.register-admin-card .card-header::before {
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

.register-admin-card .card-body {
    padding: 25px;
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
    border-color: #1c5daa;
    box-shadow: 0 0 0 0.2rem rgba(28, 93, 170, 0.15);
    background: #ffffff;
}

/* HAPUS GARIS MERAH OTOMATIS */
/* .form-control:invalid {
    border-color: #dc3545;
} */

.form-label {
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    margin-bottom: 6px;
}

.password-requirements {
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    font-size: 12px;
    border-left: 4px solid #1c5daa;
}

.password-requirements ul {
    margin-bottom: 0;
    padding-left: 16px;
    font-size: 12px;
}

.password-requirements strong {
    color: #1c5daa;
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
    color: #1c5daa;
}

.btn-primary-custom {
    background: #1c5daa; /* BIRU SOLID */
    border: none;
    color: white;
    padding: 10px 25px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 14px;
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
    padding: 10px 20px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 14px;
}

.btn-secondary:hover {
    background: #5a6268;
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

.info-box {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    border-radius: 6px;
    padding: 15px;
    margin: 15px 0;
    text-align: left;
    font-size: 0.9rem;
}

.required-field::after {
    content: " *";
    color: #dc3545;
}

.field-error {
    color: #dc3545;
    font-size: 12px;
    margin-top: 5px;
    display: none;
}

/* Custom CSS untuk tombol SweetAlert di sebelah kiri */
.swal2-actions {
    flex-direction: row-reverse !important;
    gap: 10px;
}

.swal2-cancel {
    order: 2;
    margin-left: 0 !important;
    margin-right: 10px !important;
}

.swal2-confirm {
    order: 1;
}
</style>

<script>
// Fungsi untuk menampilkan notifikasi SweetAlert
function showAlert(title, text, icon) {
    Swal.fire({
        title: title,
        text: text,
        icon: icon,
        confirmButtonColor: '#1c5daa',
        timer: 4000,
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

<div class="register-admin-container">
    <div class="card register-admin-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="mb-1 text-white"><i class="fas fa-user-plus me-2"></i>Tambah Admin Baru</h4>
                    <p class="mb-0 text-white opacity-85 small">Daftarkan administrator baru untuk sistem Batam Aerocity</p>
                    <span class="header-badge">
                        <i class="fas fa-shield-alt me-1"></i>Administrator System 
                    </span>
                </div>
            </div>
            <div class="header-accent"></div>
        </div>
        <div class="card-body">
            <!-- Info Box -->
            <div class="info-box">
                <strong><i class="fas fa-info-circle me-1"></i> Informasi Penting:</strong><br>
                • Registrasi hanya untuk administrator sistem<br>
                • Pastikan data yang dimasukkan valid<br>
                • Password harus 6-8 karakter dengan simbol<br>
                • <strong><i class="fas fa-check-circle me-1"></i>Role akan OTOMATIS di-set sebagai ADMIN</strong>
            </div>

            <form method="POST" action="" id="registerForm">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="username" class="form-label required-field">
                            <i class="fas fa-user me-1"></i>Username
                        </label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="Masukkan username"
                            required
                            minlength="3"
                            maxlength="50"
                            value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                        />
                        <div class="field-error" id="usernameError"></div>
                        <small class="text-muted">3-50 karakter</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label required-field">
                            <i class="fas fa-envelope me-1"></i>Email
                        </label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Masukkan email"
                            required
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        />
                        <div class="field-error" id="emailError"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="no_hp" class="form-label">
                        <i class="fas fa-phone me-1"></i>Nomor HP (Opsional)
                    </label>
                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        class="form-control"
                        placeholder="Contoh: 081234567890"
                        pattern="[0-9]{10,13}"
                        title="10-13 digit angka"
                        value="<?php echo isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : ''; ?>"
                    />
                    <div class="field-error" id="phoneError"></div>
                    <small class="text-muted">Format: 10-13 digit angka</small>
                </div>

                <!-- Password Requirements -->
                <div class="password-requirements">
                    <strong><i class="fas fa-shield-alt me-1"></i>Requirements Password:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Minimal 6 karakter, maksimal 8 karakter</li>
                        <li>Harus mengandung minimal 1 simbol (!@#$%^&* dll)</li>
                        <li>Gunakan kombinasi huruf dan angka untuk keamanan lebih</li>
                        <li>Pastikan password dan konfirmasi password sama</li>
                    </ul>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label required-field">
                            <i class="fas fa-lock me-1"></i>Password
                        </label>
                        <div class="password-input-container">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Masukkan password"
                                required
                                minlength="6"
                                maxlength="8"
                            />
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="field-error" id="passwordError"></div>
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="confirm_password" class="form-label required-field">
                            <i class="fas fa-lock me-1"></i>Konfirmasi Password
                        </label>
                        <div class="password-input-container">
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                                placeholder="Konfirmasi password"
                                required
                                minlength="6"
                                maxlength="8"
                            />
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="field-error" id="confirmPasswordError"></div>
                        <div class="password-strength" id="confirmMessage"></div>
                    </div>
                </div>

                <div class="d-flex justify-content-between border-top pt-4 mt-3">
                    <a href="manajemen_user.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Kembali 
                    </a>
                    <button type="button" class="btn btn-primary-custom" onclick="validateForm()">
                        <i class="fas fa-user-plus me-1"></i>Tambah Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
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

// Validasi password strength (hanya untuk informasi, tidak untuk validasi)
function checkPasswordStrength() {
    const password = document.getElementById('password').value;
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

// Real-time password confirmation checker (hanya untuk informasi)
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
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

// Validasi form lengkap saat tombol ditekan
function validateForm() {
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const noHp = document.getElementById('no_hp').value.trim();
    
    let errors = [];
    
    // Validasi field wajib
    if (!username) {
        errors.push("Username wajib diisi!");
        document.getElementById('usernameError').textContent = 'Username wajib diisi!';
        document.getElementById('usernameError').style.display = 'block';
    } else if (username.length < 3) {
        errors.push("Username harus minimal 3 karakter!");
        document.getElementById('usernameError').textContent = 'Username harus minimal 3 karakter!';
        document.getElementById('usernameError').style.display = 'block';
    } else {
        document.getElementById('usernameError').style.display = 'none';
    }
    
    if (!email) {
        errors.push("Email wajib diisi!");
        document.getElementById('emailError').textContent = 'Email wajib diisi!';
        document.getElementById('emailError').style.display = 'block';
    } else {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            errors.push("Format email tidak valid!");
            document.getElementById('emailError').textContent = 'Format email tidak valid!';
            document.getElementById('emailError').style.display = 'block';
        } else {
            document.getElementById('emailError').style.display = 'none';
        }
    }
    
    if (!password) {
        errors.push("Password wajib diisi!");
        document.getElementById('passwordError').textContent = 'Password wajib diisi!';
        document.getElementById('passwordError').style.display = 'block';
    } else {
        document.getElementById('passwordError').style.display = 'none';
    }
    
    if (!confirmPassword) {
        errors.push("Konfirmasi password wajib diisi!");
        document.getElementById('confirmPasswordError').textContent = 'Konfirmasi password wajib diisi!';
        document.getElementById('confirmPasswordError').style.display = 'block';
    } else {
        document.getElementById('confirmPasswordError').style.display = 'none';
    }
    
    // Validasi password requirements
    if (password && confirmPassword) {
        if (password !== confirmPassword) {
            errors.push("Konfirmasi password tidak sesuai!");
            document.getElementById('confirmPasswordError').textContent = 'Konfirmasi password tidak sesuai!';
            document.getElementById('confirmPasswordError').style.display = 'block';
        }
        
        if (password.length < 6) {
            errors.push("Password harus minimal 6 karakter!");
            document.getElementById('passwordError').textContent = 'Password harus minimal 6 karakter!';
            document.getElementById('passwordError').style.display = 'block';
        }
        
        if (password.length > 8) {
            errors.push("Password maksimal 8 karakter!");
            document.getElementById('passwordError').textContent = 'Password maksimal 8 karakter!';
            document.getElementById('passwordError').style.display = 'block';
        }
        
        if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
            errors.push("Password harus mengandung minimal 1 simbol (!@#$% dll)!");
            document.getElementById('passwordError').textContent = 'Password harus mengandung minimal 1 simbol (!@#$% dll)!';
            document.getElementById('passwordError').style.display = 'block';
        }
    }
    
    // Validasi nomor HP
    if (noHp && !/^[0-9]{10,13}$/.test(noHp)) {
        errors.push("Format nomor HP tidak valid! (10-13 digit angka)");
        document.getElementById('phoneError').textContent = 'Format nomor HP tidak valid! (10-13 digit angka)';
        document.getElementById('phoneError').style.display = 'block';
    } else {
        document.getElementById('phoneError').style.display = 'none';
    }
    
    if (errors.length > 0) {
        Swal.fire({
            icon: 'error',
            title: 'Data Belum Lengkap',
            html: errors.join('<br>'),
            confirmButtonText: 'OK',
            confirmButtonColor: '#1c5daa'
        });
        return false;
    }
    
    // Konfirmasi registrasi
    Swal.fire({
        title: 'Tambah Admin?',
        text: 'Admin baru akan dibuat dengan role ADMIN. Pastikan data sudah benar!',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1c5daa',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Tambahkan!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('registerForm').submit();
        }
    });
}

// Auto-validate nomor HP saat ketik
document.getElementById('no_hp').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '');
});

// Handle form submission via Enter key
document.getElementById('registerForm').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        validateForm();
    }
});

// Real-time validation untuk password (hanya informasi)
document.getElementById('password').addEventListener('input', function() {
    checkPasswordStrength();
});
</script>

<?php include 'includes/footer.php'; ?>