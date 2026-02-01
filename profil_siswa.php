<?php
session_start();

// Cek apakah user sudah login sebagai siswa
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'siswa') {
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

$id_siswa = $_SESSION['user_id'];
$error = "";
$success = "";

// Ambil data siswa
$querySiswa = "SELECT * FROM siswa WHERE id_siswa = $id_siswa";
$resultSiswa = mysqli_query($conn, $querySiswa);
$siswa = mysqli_fetch_assoc($resultSiswa);

// Proses form edit profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        // Update data siswa
        $query = "UPDATE siswa SET 
                  no_hp = '$no_hp',
                  email = '$email',
                  alamat = '$alamat'
                  WHERE id_siswa = $id_siswa";
        
        if (mysqli_query($conn, $query)) {
            $success = "Profil berhasil diperbarui!";
            // Update data yang ditampilkan
            $siswa['no_hp'] = $no_hp;
            $siswa['email'] = $email;
            $siswa['alamat'] = $alamat;
        } else {
            $error = "Gagal memperbarui profil: " . mysqli_error($conn);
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
    <title>Edit Profil - Siswa</title>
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
            background: linear-gradient(135deg, #7209b7 0%, #4361ee 100%);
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
        
        .form-container {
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
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus, 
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
            text-decoration: none;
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
        
        .info-item {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #7209b7;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        
        .info-value {
            color: #333;
            font-size: 16px;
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
        <a href="dashboard_siswa.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        
        <div class="header">
            <h1><i class="fas fa-user-edit"></i> Edit Profil Siswa</h1>
            <p>Perbarui informasi pribadi Anda</p>
        </div>
        
        <div class="form-container">
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <!-- Informasi yang tidak bisa diubah -->
            <div class="info-item">
                <div class="info-label">NIS</div>
                <div class="info-value"><?php echo htmlspecialchars($siswa['nis']); ?></div>
            </div>
            
            <div class="info-item">
                <div class="info-label">Nama Lengkap</div>
                <div class="info-value"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
            </div>
            
            <div class="form-row">
                <div class="info-item" style="flex: 1;">
                    <div class="info-label">Kelas</div>
                    <div class="info-value"><?php echo htmlspecialchars($siswa['kelas']); ?></div>
                </div>
                
                <div class="info-item" style="flex: 1;">
                    <div class="info-label">Jurusan</div>
                    <div class="info-value"><?php echo htmlspecialchars($siswa['jurusan']); ?></div>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-label">Tanggal Lahir</div>
                <div class="info-value"><?php echo date('d F Y', strtotime($siswa['tanggal_lahir'])); ?></div>
            </div>
            
            <hr style="margin: 25px 0; border: none; border-top: 1px solid #eee;">
            
            <!-- Form edit data yang bisa diubah -->
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp"><i class="fas fa-phone"></i> No. HP *</label>
                        <input type="text" id="no_hp" name="no_hp" 
                               value="<?php echo htmlspecialchars($siswa['no_hp']); ?>" 
                               placeholder="0812-3456-7890" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($siswa['email']); ?>" 
                               placeholder="siswa@email.com" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat *</label>
                    <textarea id="alamat" name="alamat" rows="3" 
                              placeholder="Alamat lengkap siswa" required><?php echo htmlspecialchars($siswa['alamat']); ?></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="dashboard_siswa.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Format input no HP
        document.getElementById('no_hp').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 3 && value.length <= 6) {
                value = value.replace(/(\d{3})(\d+)/, '$1-$2');
            } else if (value.length > 6 && value.length <= 9) {
                value = value.replace(/(\d{3})(\d{3})(\d+)/, '$1-$2-$3');
            } else if (value.length > 9) {
                value = value.replace(/(\d{3})(\d{3})(\d{3})(\d+)/, '$1-$2-$3-$4');
            }
            e.target.value = value;
        });
    </script>
</body>
</html>