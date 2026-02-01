<?php
session_start();

// Koneksi ke database
$host = "localhost";
$username = "root";
$password = "";
$database = "databasel_pkl";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Inisialisasi variabel
$error = "";
$success = "";
$login_type = isset($_POST['login_type']) ? $_POST['login_type'] : 'siswa';

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_type'])) {
    $login_type = $_POST['login_type'];
    
    if ($login_type == 'siswa') {
        // Validasi apakah input ada
        if (!isset($_POST['nis']) || empty($_POST['nis']) || !isset($_POST['tanggal_lahir']) || empty($_POST['tanggal_lahir'])) {
            $error = "Harap isi semua kolom!";
        } else {
            // Login siswa menggunakan NIS dan Tanggal Lahir
            $nis = mysqli_real_escape_string($conn, $_POST['nis']);
            $tanggal_lahir = $_POST['tanggal_lahir'];
            
            // Query untuk login siswa - PERBAIKAN: sesuaikan dengan nama kolom di database
            $query = "SELECT * FROM siswa WHERE nis = '$nis'"; // Nama kolom: 'nis' (huruf kecil)
            $result = mysqli_query($conn, $query);
            
            if (mysqli_num_rows($result) == 1) {
                $siswa = mysqli_fetch_assoc($result);
                
                // Verifikasi tanggal lahir (format: YYYY-MM-DD)
                // PERBAIKAN: sesuaikan dengan nama kolom di database
                if ($siswa['tanggal_lahir'] == $tanggal_lahir) {
                    $_SESSION['user_id'] = $siswa['id_siswa'];
                    $_SESSION['user_type'] = 'siswa';
                    $_SESSION['nama'] = $siswa['nama_siswa']; // Nama kolom: 'nama_siswa'
                    $_SESSION['nis'] = $siswa['nis'];
                    
                    $success = "Login berhasil! Redirecting...";
                    header("refresh:2; url=dashboard_siswa.php");
                    exit();
                } else {
                    $error = "Tanggal lahir tidak sesuai!";
                }
            } else {
                $error = "NIS tidak ditemukan!";
            }
        }
    } 
    elseif ($login_type == 'admin') {
        // Validasi apakah input ada
        if (!isset($_POST['nia']) || empty($_POST['nia']) || !isset($_POST['password']) || empty($_POST['password'])) {
            $error = "Harap isi semua kolom!";
        } else {
            // Login admin menggunakan NIA dan Password
            $nia = mysqli_real_escape_string($conn, $_POST['nia']);
            $password = $_POST['password'];
            
            // Query untuk login admin - PERBAIKAN: sesuaikan dengan nama kolom di database
            $query = "SELECT * FROM admin WHERE nia = '$nia'"; // Nama kolom: 'nia' (huruf kecil)
            $result = mysqli_query($conn, $query);
            
            if (mysqli_num_rows($result) == 1) {
                $admin = mysqli_fetch_assoc($result);
                
                // Verifikasi password - PERBAIKAN: sesuaikan dengan nama kolom di database
                if ($admin['password'] == $password) {
                    $_SESSION['user_id'] = $admin['id_admin'];
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['nama'] = 'Admin';
                    $_SESSION['nia'] = $admin['nia']; // Nama kolom: 'nia' (huruf kecil)
                    
                    $success = "Login berhasil! Redirecting...";
                    header("refresh:2; url=dashboard_admin.php");
                    exit();
                } else {
                    $error = "Password salah!";
                }
            } else {
                $error = "NIA tidak ditemukan!";
            }
        }
    }
}

// Tutup koneksi
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pendataan PKL - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .container {
            width: 100%;
            max-width: 450px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            opacity: 0.3;
            animation: float 20s linear infinite;
        }
        
        @keyframes float {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }
        
        .header p {
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .logo {
            font-size: 48px;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
            text-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        }
        
        .login-form {
            padding: 30px;
        }
        
        .user-type-selector {
            display: flex;
            margin-bottom: 25px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e9ecef;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .user-type-btn {
            flex: 1;
            padding: 14px;
            text-align: center;
            background-color: #f8f9fa;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        
        .user-type-btn:hover {
            background-color: #e9ecef;
        }
        
        .user-type-btn.active {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
        }
        
        .form-group {
            margin-bottom: 22px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background-color: #f8f9fa;
        }
        
        .form-group input:focus {
            border-color: #4361ee;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            outline: none;
        }
        
        .login-button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }
        
        .login-button:active {
            transform: translateY(0);
        }
        
        .login-button::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }
        
        .login-button:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }
        
        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }
            100% {
                transform: scale(40, 40);
                opacity: 0;
            }
        }
        
        .message {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 22px;
            text-align: center;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .error {
            background-color: #fee;
            color: #dc3545;
            border: 2px solid #f8d7da;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .footer {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
            font-size: 14px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }
        
        .footer p:first-child {
            margin-bottom: 5px;
        }
        
        .info-box {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid #4361ee;
        }
        
        .info-box h4 {
            color: #4361ee;
            margin-bottom: 8px;
            font-size: 15px;
        }
        
        .info-box ul {
            padding-left: 20px;
            color: #6c757d;
            font-size: 13px;
        }
        
        .info-box li {
            margin-bottom: 5px;
        }
        
        @media (max-width: 480px) {
            .container {
                max-width: 100%;
                margin: 10px;
            }
            
            .header, .login-form {
                padding: 25px 20px;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .logo {
                font-size: 40px;
            }
            
            .user-type-btn {
                padding: 12px;
                font-size: 14px;
            }
        }
        
        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Password toggle */
        .password-container {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            font-size: 18px;
        }
        
        .password-toggle:hover {
            color: #4361ee;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-briefcase"></i>
            </div>
            <h1>Sistem Pendataan PKL</h1>
            <p>Login untuk mengakses sistem</p>
        </div>
        
        <div class="login-form">
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success">
                    <div class="loading"></div>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <input type="hidden" name="login_type" id="login_type" value="<?php echo htmlspecialchars($login_type); ?>">
                
                <div class="user-type-selector">
                    <button type="button" class="user-type-btn <?php echo $login_type == 'siswa' ? 'active' : ''; ?>" onclick="setLoginType('siswa')">
                        <i class="fas fa-user-graduate"></i> Siswa
                    </button>
                    <button type="button" class="user-type-btn <?php echo $login_type == 'admin' ? 'active' : ''; ?>" onclick="setLoginType('admin')">
                        <i class="fas fa-user-shield"></i> Admin
                    </button>
                </div>
                
                <?php if ($login_type == 'siswa'): ?>
                    <div class="form-group">
                        <label for="nis"><i class="fas fa-id-card"></i> Nomor Induk Siswa (NIS)</label>
                        <input type="text" id="nis" name="nis" placeholder="Masukkan NIS" required 
                               value="<?php echo isset($_POST['nis']) ? htmlspecialchars($_POST['nis']) : ''; ?>"
                               oninput="this.value = this.value.toUpperCase()">
                    </div>
                    
                    <div class="form-group">
                        <label for="tanggal_lahir"><i class="fas fa-calendar-alt"></i> Tanggal Lahir</label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" required
                               value="<?php echo isset($_POST['tanggal_lahir']) ? htmlspecialchars($_POST['tanggal_lahir']) : ''; ?>">
                    </div>
                    
                <?php else: ?>
                    <div class="form-group">
                        <label for="nia"><i class="fas fa-id-card"></i> Nomor Induk Admin (NIA)</label>
                        <input type="text" id="nia" name="nia" placeholder="Masukkan NIA" required
                               value="<?php echo isset($_POST['nia']) ? htmlspecialchars($_POST['nia']) : ''; ?>"
                               oninput="this.value = this.value.toUpperCase()">
                    </div>
                    
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Password</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
                
                <button type="submit" class="login-button" id="submitBtn">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </form>
            
            <!-- Informasi Login -->
            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> Informasi Login:</h4>
                <?php if ($login_type == 'siswa'): ?>
                    <ul>
                        <li>Login menggunakan <strong>NIS</strong> dan <strong>Tanggal Lahir</strong></li>
                        <li>Format tanggal lahir: DD-MM-YYYY</li>
                        <li>Contoh NIS: 2023001, 2023002</li>
                        <li>Jika lupa NIS atau tanggal lahir, hubungi admin</li>
                    </ul>
                <?php else: ?>
                    <ul>
                        <li>Login menggunakan <strong>NIA</strong> dan <strong>Password</strong></li>
                        <li>Contoh NIA: admin01, admin02</li>
                        <li>Password default: admin123, admin456</li>
                        <li>Ganti password secara berkala untuk keamanan</li>
                    </ul>
                <?php endif; ?>
            </div>
            
            <div class="footer">
                <p>&copy; <?php echo date('Y'); ?> Sistem Pendataan PKL</p>
                <p>SMK Teknologi Informasi - Praktek Kerja Lapangan</p>
            </div>
        </div>
    </div>

    <script>
        // Fungsi untuk mengganti tipe login
        function setLoginType(type) {
            document.getElementById('login_type').value = type;
            
            // Update tampilan tombol
            document.querySelectorAll('.user-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            event.target.classList.add('active');
            
            // Submit form untuk reload dengan tipe login yang dipilih
            document.getElementById('loginForm').submit();
        }
        
        // Set tanggal minimum/maksimum untuk input tanggal lahir
        document.addEventListener('DOMContentLoaded', function() {
            const tanggalLahirInput = document.getElementById('tanggal_lahir');
            if (tanggalLahirInput) {
                // Set batas tanggal (siswa usia 15-25 tahun)
                const today = new Date();
                const minDate = new Date(today.getFullYear() - 25, today.getMonth(), today.getDate());
                const maxDate = new Date(today.getFullYear() - 15, today.getMonth(), today.getDate());
                
                tanggalLahirInput.min = minDate.toISOString().split('T')[0];
                tanggalLahirInput.max = maxDate.toISOString().split('T')[0];
                
                // Jika input kosong, set ke tanggal lahir rata-rata (usia 17 tahun)
                if (!tanggalLahirInput.value) {
                    const defaultDate = new Date(today.getFullYear() - 17, today.getMonth(), today.getDate());
                    tanggalLahirInput.value = defaultDate.toISOString().split('T')[0];
                }
            }
            
            // Cek jika ada error, fokus ke input pertama yang kosong
            const errorElement = document.querySelector('.error');
            if (errorElement) {
                const firstEmptyInput = document.querySelector('input:invalid, input[value=""]');
                if (firstEmptyInput) {
                    firstEmptyInput.focus();
                }
            }
            
            // Auto-hide success message after 5 seconds
            const successElement = document.querySelector('.success');
            if (successElement) {
                setTimeout(() => {
                    successElement.style.opacity = '0';
                    successElement.style.transform = 'translateY(-10px)';
                    setTimeout(() => successElement.remove(), 300);
                }, 5000);
            }
            
            // Form validation
            const form = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            
            form.addEventListener('submit', function(e) {
                // Basic validation
                const inputs = form.querySelectorAll('input[required]');
                let isValid = true;
                
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        isValid = false;
                        input.style.borderColor = '#dc3545';
                        input.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.1)';
                    } else {
                        input.style.borderColor = '#4361ee';
                        input.style.boxShadow = '0 0 0 3px rgba(67, 97, 238, 0.1)';
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Harap isi semua field yang diperlukan!');
                } else {
                    // Show loading state
                    submitBtn.innerHTML = '<div class="loading"></div> Memproses...';
                    submitBtn.disabled = true;
                }
            });
        });
        
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            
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
        
        // Format NIS/NIA to uppercase automatically
        document.addEventListener('input', function(e) {
            if (e.target.id === 'nis' || e.target.id === 'nia') {
                e.target.value = e.target.value.toUpperCase();
            }
        });
        
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
    
    <!-- Font Awesome untuk ikon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>