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

// Ambil ID siswa dari parameter URL
$id_siswa = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_siswa == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

// Ambil data siswa
$querySiswa = "SELECT * FROM siswa WHERE id_siswa = $id_siswa";
$resultSiswa = mysqli_query($conn, $querySiswa);

if (mysqli_num_rows($resultSiswa) == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

$siswa = mysqli_fetch_assoc($resultSiswa);

// Ambil data PKL siswa jika ada
$queryPKL = "SELECT p.*, g.nama_guru, pr.nama_perusahaan 
             FROM pkl p
             LEFT JOIN guru_pembimbing g ON p.id_guru = g.id_guru
             LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
             WHERE p.id_siswa = $id_siswa
             ORDER BY p.tanggal_mulai DESC";
$resultPKL = mysqli_query($conn, $queryPKL);

// Ambil data pengajuan siswa jika ada
$queryPengajuan = "SELECT * FROM pengajuan_pkl 
                   WHERE id_siswa = $id_siswa
                   ORDER BY tanggal_pengajuan DESC";
$resultPengajuan = mysqli_query($conn, $queryPengajuan);

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Data Siswa</title>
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .info-value {
            color: #333;
            padding: 8px 12px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #7209b7;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .badge-kelas {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-jurusan {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        
        .badge-rpl {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-tkj {
            background-color: #fff3e0;
            color: #ef6c00;
        }
        
        .badge-mm {
            background-color: #fce4ec;
            color: #c2185b;
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .status-berjalan {
            background-color: rgba(76, 201, 240, 0.2);
            color: #0c5460;
        }
        
        .status-selesai {
            background-color: rgba(40, 167, 69, 0.2);
            color: #155724;
        }
        
        .status-pending {
            background-color: rgba(255, 193, 7, 0.2);
            color: #856404;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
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
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .data-table tr:hover {
            background-color: #f9f9f9;
        }
        
        .empty-message {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-style: italic;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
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
                <i class="fas fa-user-graduate"></i> Detail Data Siswa
                <span style="font-size: 16px; opacity: 0.9;">(ID: SIS<?php echo str_pad($siswa['id_siswa'], 3, '0', STR_PAD_LEFT); ?>)</span>
            </h1>
            <p>Informasi lengkap data siswa peserta PKL</p>
        </div>
        
        <div class="detail-container">
            <div class="section">
                <h2 class="section-title"><i class="fas fa-info-circle"></i> Informasi Pribadi</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">NIS</div>
                        <div class="info-value"><?php echo htmlspecialchars($siswa['nis']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nama Lengkap</div>
                        <div class="info-value"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kelas</div>
                        <div class="info-value">
                            <span class="badge badge-kelas"><?php echo htmlspecialchars($siswa['kelas']); ?></span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Jurusan</div>
                        <div class="info-value">
                            <?php 
                            $jurusan = strtolower($siswa['jurusan']);
                            $badge_class = 'badge-jurusan';
                            if ($jurusan == 'rpl') {
                                $badge_class = 'badge-rpl';
                            } elseif ($jurusan == 'tkj') {
                                $badge_class = 'badge-tkj';
                            } elseif ($jurusan == 'mm' || $jurusan == 'multimedia') {
                                $badge_class = 'badge-mm';
                            }
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($siswa['jurusan']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Lahir</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($siswa['tanggal_lahir'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Umur</div>
                        <div class="info-value">
                            <?php 
                            $birthDate = new DateTime($siswa['tanggal_lahir']);
                            $today = new DateTime();
                            $age = $today->diff($birthDate)->y;
                            echo $age . ' tahun';
                            ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">No. HP</div>
                        <div class="info-value"><?php echo htmlspecialchars($siswa['no_hp']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($siswa['email']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-map-marker-alt"></i> Alamat</h2>
                <div class="info-item">
                    <div class="info-value" style="padding: 15px; white-space: pre-wrap;"><?php echo htmlspecialchars($siswa['alamat']); ?></div>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($resultPKL) > 0): ?>
            <div class="section">
                <h2 class="section-title"><i class="fas fa-briefcase"></i> Riwayat PKL</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID PKL</th>
                            <th>Guru Pembimbing</th>
                            <th>Perusahaan</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pkl = mysqli_fetch_assoc($resultPKL)): ?>
                            <tr>
                                <td>PKL<?php echo str_pad($pkl['id_pkl'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($pkl['nama_guru'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($pkl['nama_perusahaan'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($pkl['tanggal_mulai'])); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($pkl['tanggal_selesai'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $pkl['status']; ?>">
                                        <?php echo $pkl['status']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <?php if (mysqli_num_rows($resultPengajuan) > 0): ?>
            <div class="section">
                <h2 class="section-title"><i class="fas fa-file-alt"></i> Riwayat Pengajuan PKL</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Pengajuan</th>
                            <th>Nama Perusahaan</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pengajuan = mysqli_fetch_assoc($resultPengajuan)): ?>
                            <tr>
                                <td>PEN<?php echo str_pad($pengajuan['id_pengajuan'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $pengajuan['status_pengajuan']; ?>">
                                        <?php echo $pengajuan['status_pengajuan']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="edit_siswa.php?id=<?php echo $id_siswa; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Data
                </a>
                <a href="tambah_pkl.php?id_siswa=<?php echo $id_siswa; ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah PKL
                </a>
                <a href="../dashboard_admin.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</body>
</html>