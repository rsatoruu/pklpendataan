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

// Ambil ID PKL dari parameter URL
$id_pkl = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pkl == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$error = "";
$success = "";

// Ambil data siswa, guru, dan perusahaan untuk dropdown
$querySiswa = "SELECT id_siswa, nis, nama_siswa FROM siswa ORDER BY nama_siswa";
$resultSiswa = mysqli_query($conn, $querySiswa);

$queryGuru = "SELECT id_guru, nip, nama_guru FROM guru_pembimbing ORDER BY nama_guru";
$resultGuru = mysqli_query($conn, $queryGuru);

$queryPerusahaan = "SELECT id_perusahaan, nama_perusahaan FROM perusahaan ORDER BY nama_perusahaan";
$resultPerusahaan = mysqli_query($conn, $queryPerusahaan);

// Ambil data PKL yang akan diedit
$queryPKL = "SELECT * FROM pkl WHERE id_pkl = $id_pkl";
$resultPKL = mysqli_query($conn, $queryPKL);

if (mysqli_num_rows($resultPKL) == 0) {
    header("Location: dashboard_admin.php");
    exit();
}

$pkl = mysqli_fetch_assoc($resultPKL);

// Proses form edit PKL
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_siswa = mysqli_real_escape_string($conn, $_POST['id_siswa']);
    $id_guru = mysqli_real_escape_string($conn, $_POST['id_guru']);
    $id_perusahaan = mysqli_real_escape_string($conn, $_POST['id_perusahaan']);
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $tanggal_selesai = $_POST['tanggal_selesai'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Validasi tanggal
    if ($tanggal_mulai > $tanggal_selesai) {
        $error = "Tanggal mulai tidak boleh lebih besar dari tanggal selesai!";
    } else {
        // Query untuk update data PKL
        $query = "UPDATE pkl SET 
                  id_siswa = '$id_siswa',
                  id_guru = '$id_guru',
                  id_perusahaan = '$id_perusahaan',
                  tanggal_mulai = '$tanggal_mulai',
                  tanggal_selesai = '$tanggal_selesai',
                  status = '$status'
                  WHERE id_pkl = $id_pkl";
        
        if (mysqli_query($conn, $query)) {
            $success = "Data PKL berhasil diperbarui!";
            // Update data yang ditampilkan
            $pkl['id_siswa'] = $id_siswa;
            $pkl['id_guru'] = $id_guru;
            $pkl['id_perusahaan'] = $id_perusahaan;
            $pkl['tanggal_mulai'] = $tanggal_mulai;
            $pkl['tanggal_selesai'] = $tanggal_selesai;
            $pkl['status'] = $status;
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
    <title>Edit Data PKL</title>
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
            <h1><i class="fas fa-edit"></i> Edit Data PKL</h1>
            <p>Perbarui data Praktek Kerja Lapangan</p>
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
                        <label for="id_siswa"><i class="fas fa-user-graduate"></i> Siswa *</label>
                        <select id="id_siswa" name="id_siswa" required>
                            <option value="">Pilih Siswa</option>
                            <?php 
                            // Reset pointer resultSiswa
                            mysqli_data_seek($resultSiswa, 0);
                            while ($siswa = mysqli_fetch_assoc($resultSiswa)): ?>
                                <option value="<?php echo $siswa['id_siswa']; ?>" 
                                    <?php echo ($pkl['id_siswa'] == $siswa['id_siswa']) ? 'selected' : ''; ?>>
                                    <?php echo $siswa['nis'] . ' - ' . $siswa['nama_siswa']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="id_guru"><i class="fas fa-chalkboard-teacher"></i> Guru Pembimbing *</label>
                        <select id="id_guru" name="id_guru" required>
                            <option value="">Pilih Guru</option>
                            <?php 
                            mysqli_data_seek($resultGuru, 0);
                            while ($guru = mysqli_fetch_assoc($resultGuru)): ?>
                                <option value="<?php echo $guru['id_guru']; ?>"
                                    <?php echo ($pkl['id_guru'] == $guru['id_guru']) ? 'selected' : ''; ?>>
                                    <?php echo $guru['nip'] . ' - ' . $guru['nama_guru']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="id_perusahaan"><i class="fas fa-building"></i> Perusahaan *</label>
                    <select id="id_perusahaan" name="id_perusahaan" required>
                        <option value="">Pilih Perusahaan</option>
                        <?php 
                        mysqli_data_seek($resultPerusahaan, 0);
                        while ($perusahaan = mysqli_fetch_assoc($resultPerusahaan)): ?>
                            <option value="<?php echo $perusahaan['id_perusahaan']; ?>"
                                <?php echo ($pkl['id_perusahaan'] == $perusahaan['id_perusahaan']) ? 'selected' : ''; ?>>
                                <?php echo $perusahaan['nama_perusahaan']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="tanggal_mulai"><i class="fas fa-calendar-alt"></i> Tanggal Mulai *</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" 
                               value="<?php echo $pkl['tanggal_mulai']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tanggal_selesai"><i class="fas fa-calendar-check"></i> Tanggal Selesai *</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" 
                               value="<?php echo $pkl['tanggal_selesai']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status"><i class="fas fa-chart-line"></i> Status *</label>
                    <select id="status" name="status" required>
                        <option value="berjalan" <?php echo ($pkl['status'] == 'berjalan') ? 'selected' : ''; ?>>Berjalan</option>
                        <option value="selesai" <?php echo ($pkl['status'] == 'selesai') ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Data
                    </button>
                    <a href="hapus_pkl.php?id=<?php echo $id_pkl; ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                        <i class="fas fa-trash"></i> Hapus Data
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Update tanggal selesai minimum berdasarkan tanggal mulai
        document.getElementById('tanggal_mulai').addEventListener('change', function() {
            document.getElementById('tanggal_selesai').min = this.value;
        });
        
        // Set min untuk tanggal selesai saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const tanggalMulai = document.getElementById('tanggal_mulai').value;
            if (tanggalMulai) {
                document.getElementById('tanggal_selesai').min = tanggalMulai;
            }
        });
    </script>
</body>
</html>