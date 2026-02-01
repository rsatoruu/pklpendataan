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

// Ambil ID guru dari parameter URL
$id_guru = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_guru == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$error = "";
$success = "";

// Ambil data guru yang akan diedit
$queryGuru = "SELECT * FROM guru_pembimbing WHERE id_guru = $id_guru";
$resultGuru = mysqli_query($conn, $queryGuru);

if (mysqli_num_rows($resultGuru) == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$guru = mysqli_fetch_assoc($resultGuru);

// Proses form edit guru
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama_guru = mysqli_real_escape_string($conn, $_POST['nama_guru']);
    $mata_pelajaran = mysqli_real_escape_string($conn, $_POST['mata_pelajaran']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Validasi NIP unik (kecuali untuk diri sendiri)
    $checkQuery = "SELECT id_guru FROM guru_pembimbing WHERE nip = '$nip' AND id_guru != $id_guru";
    $checkResult = mysqli_query($conn, $checkQuery);
    
    if (mysqli_num_rows($checkResult) > 0) {
        $error = "NIP sudah digunakan oleh guru lain!";
    } else {
        // Query untuk update data guru
        $query = "UPDATE guru_pembimbing SET 
                  nip = '$nip',
                  nama_guru = '$nama_guru',
                  mata_pelajaran = '$mata_pelajaran',
                  no_hp = '$no_hp',
                  email = '$email'
                  WHERE id_guru = $id_guru";
        
        if (mysqli_query($conn, $query)) {
            $success = "Data guru berhasil diperbarui!";
            // Update data yang ditampilkan
            $guru['nip'] = $nip;
            $guru['nama_guru'] = $nama_guru;
            $guru['mata_pelajaran'] = $mata_pelajaran;
            $guru['no_hp'] = $no_hp;
            $guru['email'] = $email;
        } else {
            $error = "Gagal memperbarui data: " . mysqli_error($conn);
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
    <title>Edit Data Guru</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Gunakan style yang sama seperti edit_pkl.php */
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
            background: linear-gradient(135deg, #4cc9f0 0%, #4361ee 100%);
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
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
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
            <h1><i class="fas fa-edit"></i> Edit Data Guru Pembimbing</h1>
            <p>Perbarui data guru pembimbing</p>
        </div>
        
        <div class="form-container">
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
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nip"><i class="fas fa-id-card"></i> NIP *</label>
                        <input type="text" id="nip" name="nip" 
                               value="<?php echo htmlspecialchars($guru['nip']); ?>" 
                               placeholder="Masukkan NIP" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nama_guru"><i class="fas fa-user"></i> Nama Guru *</label>
                        <input type="text" id="nama_guru" name="nama_guru" 
                               value="<?php echo htmlspecialchars($guru['nama_guru']); ?>" 
                               placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="mata_pelajaran"><i class="fas fa-book"></i> Mata Pelajaran *</label>
                    <input type="text" id="mata_pelajaran" name="mata_pelajaran" 
                           value="<?php echo htmlspecialchars($guru['mata_pelajaran']); ?>" 
                           placeholder="Contoh: Pemrograman Web, Basis Data" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp"><i class="fas fa-phone"></i> No. HP *</label>
                        <input type="text" id="no_hp" name="no_hp" 
                               value="<?php echo htmlspecialchars($guru['no_hp']); ?>" 
                               placeholder="0812-3456-7890" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($guru['email']); ?>" 
                               placeholder="guru@sekolah.sch.id" required>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Data
                    </button>
                    <a href="hapus_guru.php?id=<?php echo $id_guru; ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus data guru ini?')">
                        <i class="fas fa-trash"></i> Hapus Data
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