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

// Proses form tambah perusahaan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_perusahaan = mysqli_real_escape_string($conn, $_POST['nama_perusahaan']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $bidang_usaha = mysqli_real_escape_string($conn, $_POST['bidang_usaha']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $pembimbing_industri = mysqli_real_escape_string($conn, $_POST['pembimbing_industri']);
    
    // Query untuk insert data perusahaan
    $query = "INSERT INTO perusahaan (nama_perusahaan, alamat, bidang_usaha, no_hp, pembimbing_industri) 
              VALUES ('$nama_perusahaan', '$alamat', '$bidang_usaha', '$no_hp', '$pembimbing_industri')";
    
    if (mysqli_query($conn, $query)) {
        $success = "Data perusahaan berhasil ditambahkan!";
        $_POST = array(); // Kosongkan form
    } else {
        $error = "Gagal menambahkan data: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Perusahaan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Gunakan style yang sama seperti tambah_pkl.php */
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
            background: linear-gradient(135deg, #f72585 0%, #4361ee 100%);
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
            <h1><i class="fas fa-plus-circle"></i> Tambah Data Perusahaan</h1>
            <p>Isi form berikut untuk menambahkan data perusahaan mitra</p>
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
                <div class="form-group">
                    <label for="nama_perusahaan"><i class="fas fa-building"></i> Nama Perusahaan *</label>
                    <input type="text" id="nama_perusahaan" name="nama_perusahaan" 
                           value="<?php echo isset($_POST['nama_perusahaan']) ? htmlspecialchars($_POST['nama_perusahaan']) : ''; ?>" 
                           placeholder="PT. Nama Perusahaan" required>
                </div>
                
                <div class="form-group">
                    <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat *</label>
                    <textarea id="alamat" name="alamat" rows="3" 
                              placeholder="Jl. Nama Jalan No. XX, Kota" required><?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="bidang_usaha"><i class="fas fa-industry"></i> Bidang Usaha *</label>
                        <input type="text" id="bidang_usaha" name="bidang_usaha" 
                               value="<?php echo isset($_POST['bidang_usaha']) ? htmlspecialchars($_POST['bidang_usaha']) : ''; ?>" 
                               placeholder="Contoh: IT, Manufaktur, Retail" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="no_hp"><i class="fas fa-phone"></i> No. HP/Telepon *</label>
                        <input type="text" id="no_hp" name="no_hp" 
                               value="<?php echo isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : ''; ?>" 
                               placeholder="021-1234567 atau 0812-3456-7890" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="pembimbing_industri"><i class="fas fa-user-tie"></i> Pembimbing Industri *</label>
                    <input type="text" id="pembimbing_industri" name="pembimbing_industri" 
                           value="<?php echo isset($_POST['pembimbing_industri']) ? htmlspecialchars($_POST['pembimbing_industri']) : ''; ?>" 
                           placeholder="Nama pembimbing dari perusahaan" required>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Data
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset Form
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>