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

// Ambil ID perusahaan dari parameter URL
$id_perusahaan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_perusahaan == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$error = "";
$success = "";

// Ambil data perusahaan yang akan diedit
$queryPerusahaan = "SELECT * FROM perusahaan WHERE id_perusahaan = $id_perusahaan";
$resultPerusahaan = mysqli_query($conn, $queryPerusahaan);

if (mysqli_num_rows($resultPerusahaan) == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$perusahaan = mysqli_fetch_assoc($resultPerusahaan);

// Proses form edit perusahaan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_perusahaan = mysqli_real_escape_string($conn, $_POST['nama_perusahaan']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $bidang_usaha = mysqli_real_escape_string($conn, $_POST['bidang_usaha']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $pembimbing_industri = mysqli_real_escape_string($conn, $_POST['pembimbing_industri']);
    
    // Validasi input
    if (empty($nama_perusahaan) || empty($alamat) || empty($bidang_usaha)) {
        $error = "Harap isi semua field yang wajib diisi!";
    } else {
        // Query untuk update data perusahaan
        $query = "UPDATE perusahaan SET 
                  nama_perusahaan = '$nama_perusahaan',
                  alamat = '$alamat',
                  bidang_usaha = '$bidang_usaha',
                  no_hp = '$no_hp',
                  pembimbing_industri = '$pembimbing_industri'
                  WHERE id_perusahaan = $id_perusahaan";
        
        if (mysqli_query($conn, $query)) {
            $success = "Data perusahaan berhasil diperbarui!";
            // Update data yang ditampilkan
            $perusahaan['nama_perusahaan'] = $nama_perusahaan;
            $perusahaan['alamat'] = $alamat;
            $perusahaan['bidang_usaha'] = $bidang_usaha;
            $perusahaan['no_hp'] = $no_hp;
            $perusahaan['pembimbing_industri'] = $pembimbing_industri;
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
    <title>Edit Data Perusahaan</title>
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
        
        .required::after {
            content: " *";
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .container {
                padding: 10px;
            }
            
            .btn-group {
                flex-direction: column;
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
            <h1><i class="fas fa-edit"></i> Edit Data Perusahaan</h1>
            <p>Perbarui data perusahaan mitra PKL</p>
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
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama_perusahaan" class="required">
                        <i class="fas fa-building"></i> Nama Perusahaan
                    </label>
                    <input type="text" id="nama_perusahaan" name="nama_perusahaan" 
                           value="<?php echo htmlspecialchars($perusahaan['nama_perusahaan']); ?>" 
                           placeholder="PT. Nama Perusahaan" required>
                </div>
                
                <div class="form-group">
                    <label for="alamat" class="required">
                        <i class="fas fa-map-marker-alt"></i> Alamat
                    </label>
                    <textarea id="alamat" name="alamat" rows="3" 
                              placeholder="Jl. Nama Jalan No. XX, Kota" required><?php echo htmlspecialchars($perusahaan['alamat']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="bidang_usaha" class="required">
                            <i class="fas fa-industry"></i> Bidang Usaha
                        </label>
                        <input type="text" id="bidang_usaha" name="bidang_usaha" 
                               value="<?php echo htmlspecialchars($perusahaan['bidang_usaha']); ?>" 
                               placeholder="Contoh: IT, Manufaktur, Retail" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="no_hp">
                            <i class="fas fa-phone"></i> No. HP/Telepon
                        </label>
                        <input type="text" id="no_hp" name="no_hp" 
                               value="<?php echo htmlspecialchars($perusahaan['no_hp']); ?>" 
                               placeholder="021-1234567 atau 0812-3456-7890">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="pembimbing_industri" class="required">
                        <i class="fas fa-user-tie"></i> Pembimbing Industri
                    </label>
                    <input type="text" id="pembimbing_industri" name="pembimbing_industri" 
                           value="<?php echo htmlspecialchars($perusahaan['pembimbing_industri']); ?>" 
                           placeholder="Nama pembimbing dari perusahaan" required>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Data
                    </button>
                    <a href="hapus_perusahaan.php?id=<?php echo $id_perusahaan; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('Apakah Anda yakin ingin menghapus data perusahaan ini? Semua data PKL yang terkait juga akan dihapus.')">
                        <i class="fas fa-trash"></i> Hapus Data
                    </a>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset Form
                    </button>
                </div>
            </form>
            
            <!-- Informasi tambahan -->
            <div style="margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-radius: 6px; border-left: 4px solid #4361ee;">
                <h4 style="color: #4361ee; margin-bottom: 10px;">
                    <i class="fas fa-info-circle"></i> Informasi Perusahaan
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <div>
                        <strong>ID Perusahaan:</strong><br>
                        PER<?php echo str_pad($perusahaan['id_perusahaan'], 3, '0', STR_PAD_LEFT); ?>
                    </div>
                    <div>
                        <strong>Status:</strong><br>
                        <span style="color: #28a745;">
                            <?php 
                            // Cek apakah perusahaan sedang digunakan di PKL
                            if (!$conn) {
                                $conn_temp = mysqli_connect($host, $username, $password, $database);
                                if ($conn_temp) {
                                    $checkQuery = "SELECT COUNT(*) as total FROM pkl WHERE id_perusahaan = $id_perusahaan";
                                    $checkResult = mysqli_query($conn_temp, $checkQuery);
                                    $checkData = mysqli_fetch_assoc($checkResult);
                                    mysqli_close($conn_temp);
                                    
                                    if ($checkData['total'] > 0) {
                                        echo "Aktif (Digunakan di " . $checkData['total'] . " PKL)";
                                    } else {
                                        echo "Aktif (Belum digunakan)";
                                    }
                                }
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Format input no HP
        document.getElementById('no_hp').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            // Format untuk nomor telepon (minimal 7 digit)
            if (value.length >= 7) {
                // Format untuk nomor telepon rumah (021-xxxxxxx)
                if (value.startsWith('0') && value.length <= 11) {
                    if (value.length > 3 && value.length <= 6) {
                        value = value.replace(/(\d{3})(\d+)/, '$1-$2');
                    } else if (value.length > 6) {
                        value = value.replace(/(\d{3})(\d{3})(\d+)/, '$1-$2-$3');
                    }
                } 
                // Format untuk nomor HP (08xx-xxxx-xxxx)
                else if (value.startsWith('08') || value.startsWith('628')) {
                    if (value.length > 4 && value.length <= 8) {
                        value = value.replace(/(\d{4})(\d+)/, '$1-$2');
                    } else if (value.length > 8) {
                        value = value.replace(/(\d{4})(\d{4})(\d+)/, '$1-$2-$3');
                    }
                }
            }
            
            e.target.value = value;
        });
        
        // Validasi form sebelum submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const namaPerusahaan = document.getElementById('nama_perusahaan').value.trim();
            const alamat = document.getElementById('alamat').value.trim();
            const bidangUsaha = document.getElementById('bidang_usaha').value.trim();
            const pembimbing = document.getElementById('pembimbing_industri').value.trim();
            
            if (!namaPerusahaan || !alamat || !bidangUsaha || !pembimbing) {
                e.preventDefault();
                alert('Harap isi semua field yang wajib diisi (bertanda *)!');
                return false;
            }
            
            if (namaPerusahaan.length < 3) {
                e.preventDefault();
                alert('Nama perusahaan minimal 3 karakter!');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>