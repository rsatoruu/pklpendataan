<?php
session_start();

// Cek apakah user sudah login sebagai admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../index.php");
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

// Proses form tambah siswa
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama_siswa = mysqli_real_escape_string($conn, $_POST['nama_siswa']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $jurusan = mysqli_real_escape_string($conn, $_POST['jurusan']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    
    // Validasi NIS unik
    $checkQuery = "SELECT id_siswa FROM siswa WHERE nis = '$nis'";
    $checkResult = mysqli_query($conn, $checkQuery);
    
    if (mysqli_num_rows($checkResult) > 0) {
        $error = "NIS sudah terdaftar!";
    } else {
        // Query untuk insert data siswa
        $query = "INSERT INTO siswa (nis, nama_siswa, kelas, jurusan, alamat, no_hp, email, tanggal_lahir) 
                  VALUES ('$nis', '$nama_siswa', '$kelas', '$jurusan', '$alamat', '$no_hp', '$email', '$tanggal_lahir')";
        
        if (mysqli_query($conn, $query)) {
            $success = "Data siswa berhasil ditambahkan!";
            $_POST = array(); // Kosongkan form
        } else {
            $error = "Gagal menambahkan data: " . mysqli_error($conn);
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
    <title>Tambah Data Siswa</title>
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
            <h1><i class="fas fa-plus-circle"></i> Tambah Data Siswa</h1>
            <p>Isi form berikut untuk menambahkan data siswa peserta PKL</p>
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
                        <label for="nis"><i class="fas fa-id-card"></i> NIS *</label>
                        <input type="text" id="nis" name="nis" 
                               value="<?php echo isset($_POST['nis']) ? htmlspecialchars($_POST['nis']) : ''; ?>" 
                               placeholder="Masukkan NIS" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nama_siswa"><i class="fas fa-user"></i> Nama Siswa *</label>
                        <input type="text" id="nama_siswa" name="nama_siswa" 
                               value="<?php echo isset($_POST['nama_siswa']) ? htmlspecialchars($_POST['nama_siswa']) : ''; ?>" 
                               placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="kelas"><i class="fas fa-users"></i> Kelas *</label>
                        <input type="text" id="kelas" name="kelas" 
                               value="<?php echo isset($_POST['kelas']) ? htmlspecialchars($_POST['kelas']) : ''; ?>" 
                               placeholder="Contoh: XI RPL 1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="jurusan"><i class="fas fa-graduation-cap"></i> Jurusan *</label>
                        <select id="jurusan" name="jurusan" required>
                            <option value="">Pilih Jurusan</option>
                            <option value="RPL" <?php echo (isset($_POST['jurusan']) && $_POST['jurusan'] == 'RPL') ? 'selected' : ''; ?>>RPL (Rekayasa Perangkat Lunak)</option>
                            <option value="TKJ" <?php echo (isset($_POST['jurusan']) && $_POST['jurusan'] == 'TKJ') ? 'selected' : ''; ?>>TKJ (Teknik Komputer dan Jaringan)</option>
                            <option value="MM" <?php echo (isset($_POST['jurusan']) && $_POST['jurusan'] == 'MM') ? 'selected' : ''; ?>>MM (Multimedia)</option>
                            <option value="AKL" <?php echo (isset($_POST['jurusan']) && $_POST['jurusan'] == 'AKL') ? 'selected' : ''; ?>>AKL (Akuntansi Keuangan Lembaga)</option>
                            <option value="OTKP" <?php echo (isset($_POST['jurusan']) && $_POST['jurusan'] == 'OTKP') ? 'selected' : ''; ?>>OTKP (Otomatisasi Tata Kelola Perkantoran)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat *</label>
                    <textarea id="alamat" name="alamat" rows="3" 
                              placeholder="Alamat lengkap siswa" required><?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp"><i class="fas fa-phone"></i> No. HP *</label>
                        <input type="text" id="no_hp" name="no_hp" 
                               value="<?php echo isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : ''; ?>" 
                               placeholder="0812-3456-7890" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               placeholder="siswa@email.com" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="tanggal_lahir"><i class="fas fa-calendar-alt"></i> Tanggal Lahir *</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" 
                           value="<?php echo isset($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : ''; ?>" 
                           required>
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
    
    <script>
        // Set batas tanggal lahir (siswa usia 15-25 tahun)
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 25, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 15, today.getMonth(), today.getDate());
            
            document.getElementById('tanggal_lahir').min = minDate.toISOString().split('T')[0];
            document.getElementById('tanggal_lahir').max = maxDate.toISOString().split('T')[0];
        });
        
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