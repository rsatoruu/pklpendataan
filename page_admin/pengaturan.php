<?php
session_start();

// Cek apakah user sudah login sebagai admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Koneksi ke database
$host = "localhost";
$username = "root";
$password = "";
$database = "databasel_pkl";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

$error = "";
$success = "";

// Ambil data admin saat ini
$nia = $_SESSION['nia'];
$queryAdmin = "SELECT * FROM admin WHERE Nia = '$nia'";
$resultAdmin = mysqli_query($conn, $queryAdmin);
$admin = mysqli_fetch_assoc($resultAdmin);

// Proses form ubah password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ubah_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    // Validasi password lama
    if ($admin['password'] != $password_lama) {
        $error = "Password lama salah!";
    } elseif ($password_baru != $konfirmasi_password) {
        $error = "Password baru dan konfirmasi password tidak cocok!";
    } elseif (strlen($password_baru) < 6) {
        $error = "Password baru minimal 6 karakter!";
    } else {
        // Update password
        $query = "UPDATE admin SET password = '$password_baru' WHERE id_admin = " . $admin['id_admin'];
        
        if (mysqli_query($conn, $query)) {
            $success = "Password berhasil diubah!";
        } else {
            $error = "Gagal mengubah password: " . mysqli_error($conn);
        }
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fb;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
            color: white;
            padding: 25px;
            border-radius: 10px 10px 0 0;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .setting-container {
            background: white;
            padding: 30px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }
        
        .error {
            background-color: #ffeaea;
            color: #d63031;
            border: 1px solid #ffcccc;
        }
        
        .success {
            background-color: #eaffea;
            color: #27ae60;
            border: 1px solid #ccffcc;
        }
        
        .setting-section {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .setting-section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 20px;
            color: #4361ee;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #333;
            padding: 8px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #4361ee;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #444;
            font-weight: 500;
        }
        
        .form-group input, 
        .form-group select, 
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            outline: none;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: #4361ee;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #3a56d4;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .btn-back {
            background-color: #e9ecef;
            color: #495057;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .btn-back:hover {
            background-color: #dee2e6;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .container {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../dashboard_admin.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        
        <div class="header">
            <h1><i class="fas fa-cog"></i> Pengaturan Sistem</h1>
            <p>Kelola pengaturan akun dan sistem</p>
        </div>
        
        <div class="setting-container">
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <div class="setting-section">
                <h2 class="section-title">
                    <i class="fas fa-user-shield"></i> Informasi Akun
                </h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">NIA</div>
                        <div class="info-value"><?php echo htmlspecialchars($admin['Nia']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Hak Akses</div>
                        <div class="info-value">Administrator</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Terakhir Login</div>
                        <div class="info-value"><?php echo date('d F Y H:i:s'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="setting-section">
                <h2 class="section-title">
                    <i class="fas fa-key"></i> Ubah Password
                </h2>
                <form method="POST" action="">
                    <input type="hidden" name="ubah_password" value="1">
                    
                    <div class="form-group">
                        <label for="password_lama"><i class="fas fa-lock"></i> Password Lama *</label>
                        <input type="password" id="password_lama" name="password_lama" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password_baru"><i class="fas fa-lock"></i> Password Baru *</label>
                            <input type="password" id="password_baru" name="password_baru" required 
                                   minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="konfirmasi_password"><i class="fas fa-lock"></i> Konfirmasi Password *</label>
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" required>
                        </div>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="setting-section">
                <h2 class="section-title">
                    <i class="fas fa-info-circle"></i> Informasi Sistem
                </h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nama Sistem</div>
                        <div class="info-value">Sistem Pendataan PKL</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Versi</div>
                        <div class="info-value">1.0.0</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Developer</div>
                        <div class="info-value">Tim Pengembangan Sekolah</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tahun</div>
                        <div class="info-value"><?php echo date('Y'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Validasi password
        document.querySelector('form').addEventListener('submit', function(e) {
            const passwordBaru = document.getElementById('password_baru').value;
            const konfirmasiPassword = document.getElementById('konfirmasi_password').value;
            
            if (passwordBaru !== konfirmasiPassword) {
                e.preventDefault();
                alert('Password baru dan konfirmasi password tidak cocok!');
                return false;
            }
            
            if (passwordBaru.length < 6) {
                e.preventDefault();
                alert('Password baru minimal 6 karakter!');
                return false;
            }
        });
    </script>
</body>
</html>