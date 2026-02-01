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

// Ambil ID pengajuan dari parameter URL
$id_pengajuan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pengajuan == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

// Ambil data pengajuan dengan join table
$query = "SELECT pp.*, s.nama_siswa, s.nis, s.kelas, s.jurusan, s.no_hp as hp_siswa
          FROM pengajuan_pkl pp
          LEFT JOIN siswa s ON pp.id_siswa = s.id_siswa
          WHERE pp.id_pengajuan = $id_pengajuan";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

$pengajuan = mysqli_fetch_assoc($result);
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengajuan PKL</title>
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
            max-width: 1000px;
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
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-diterima {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-ditolak {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .detail-container {
            background: white;
            padding: 30px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 20px;
            color: #4361ee;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 10px;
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
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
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
        
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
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
        
        .bukti-section {
            text-align: center;
            margin-top: 20px;
        }
        
        .bukti-preview {
            max-width: 300px;
            margin: 20px auto;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .bukti-preview img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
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
            <h1>
                <i class="fas fa-file-alt"></i> Detail Pengajuan PKL
                <span class="status-badge status-<?php echo $pengajuan['status_pengajuan']; ?>">
                    <?php echo ucfirst($pengajuan['status_pengajuan']); ?>
                </span>
            </h1>
            <p>Informasi lengkap pengajuan Praktek Kerja Lapangan</p>
        </div>
        
        <div class="detail-container">
            <div class="section">
                <h2 class="section-title"><i class="fas fa-user-graduate"></i> Data Siswa</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nama Siswa</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['nama_siswa']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">NIS</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['nis']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kelas</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['kelas']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Jurusan</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['jurusan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">No. HP</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['hp_siswa']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-building"></i> Data Perusahaan</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nama Perusahaan</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Alamat Perusahaan</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['alamat_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Bidang Usaha</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['bidang_usaha']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Pembimbing Industri</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['pembimbing_industri']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">No. HP Industri</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengajuan['no_hp_industri']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-info-circle"></i> Informasi Pengajuan</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">ID Pengajuan</div>
                        <div class="info-value">PEN<?php echo str_pad($pengajuan['id_pengajuan'], 3, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Pengajuan</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $pengajuan['status_pengajuan']; ?>">
                                <?php echo ucfirst($pengajuan['status_pengajuan']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($pengajuan['bukti_pengajuan'])): ?>
            <div class="section">
                <h2 class="section-title"><i class="fas fa-file-upload"></i> Bukti Pengajuan</h2>
                <div class="bukti-section">
                    <p>File: <?php echo htmlspecialchars($pengajuan['bukti_pengajuan']); ?></p>
                    <div class="bukti-preview">
                        <?php 
                        $file_ext = strtolower(pathinfo($pengajuan['bukti_pengajuan'], PATHINFO_EXTENSION));
                        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): 
                        ?>
                            <img src="uploads/<?php echo htmlspecialchars($pengajuan['bukti_pengajuan']); ?>" 
                                 alt="Bukti Pengajuan" onerror="this.src='https://via.placeholder.com/300x200?text=Gambar+Tidak+Tersedia'">
                        <?php else: ?>
                            <div style="padding: 50px; text-align: center; background-color: #f8f9fa;">
                                <i class="fas fa-file-pdf fa-3x" style="color: #e74c3c;"></i>
                                <p style="margin-top: 10px;"><?php echo htmlspecialchars($pengajuan['bukti_pengajuan']); ?></p>
                                <a href="uploads/<?php echo htmlspecialchars($pengajuan['bukti_pengajuan']); ?>" 
                                   target="_blank" class="btn btn-secondary" style="margin-top: 10px;">
                                    <i class="fas fa-download"></i> Download File
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($pengajuan['status_pengajuan'] == 'pending'): ?>
            <div class="action-buttons">
                <a href="approve_pengajuan.php?id=<?php echo $id_pengajuan; ?>" 
                   class="btn btn-success" 
                   onclick="return confirm('Apakah Anda yakin ingin menyetujui pengajuan ini?')">
                    <i class="fas fa-check"></i> Setujui Pengajuan
                </a>
                <a href="reject_pengajuan.php?id=<?php echo $id_pengajuan; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Apakah Anda yakin ingin menolak pengajuan ini?')">
                    <i class="fas fa-times"></i> Tolak Pengajuan
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>