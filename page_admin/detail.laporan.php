<?php
session_start();

// Cek apakah user sudah login sebagai admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: ../dashboard_admin.php");
    exit();
}

$id_laporan = $_GET['id'];

$host = "localhost";
$username = "root";
$password = "";
$database = "databasel_pkl";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Ambil data laporan dengan join
$query = "SELECT l.*, s.nama_siswa, s.nis, s.kelas, s.jurusan, 
                 p.nama_perusahaan, p.alamat_perusahaan, p.bidang_usaha,
                 pk.tanggal_mulai, pk.tanggal_selesai,
                 g.nama_guru as guru_pembimbing
          FROM laporan_pkl l
          LEFT JOIN pkl pk ON l.id_pkl = pk.id_pkl
          LEFT JOIN siswa s ON pk.id_siswa = s.id_siswa
          LEFT JOIN perusahaan p ON pk.id_perusahaan = p.id_perusahaan
          LEFT JOIN guru_pembimbing g ON pk.id_guru = g.id_guru
          WHERE l.id_laporan = $id_laporan";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

$laporan = mysqli_fetch_assoc($result);
$file_path = $laporan['file_laporan'];
$file_ext = pathinfo($file_path, PATHINFO_EXTENSION);

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan PKL - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f72585;
            --danger: #f72585;
            --info: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 12px;
            --box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        body {
            background-color: #f5f7fb;
            color: var(--dark);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }

        .header-title h1 {
            font-size: 28px;
            color: var(--primary);
            font-weight: 700;
        }

        .header-title p {
            color: var(--gray);
            font-size: 14px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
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
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--secondary);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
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

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 22px;
            color: white;
            background-color: var(--primary);
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }

        .card-subtitle {
            color: var(--gray);
            font-size: 14px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            display: flex;
            margin-bottom: 15px;
        }

        .info-label {
            flex: 0 0 150px;
            color: var(--gray);
            font-weight: 500;
        }

        .info-value {
            flex: 1;
            color: var(--dark);
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-proses {
            background-color: rgba(255, 193, 7, 0.2);
            color: #856404;
        }

        .status-selesai {
            background-color: rgba(40, 167, 69, 0.2);
            color: #155724;
        }

        .file-preview {
            margin-top: 20px;
            text-align: center;
        }

        .file-preview img {
            max-width: 100%;
            max-height: 400px;
            border-radius: var(--border-radius);
            border: 1px solid var(--light-gray);
        }

        .file-preview .file-icon {
            font-size: 100px;
            color: var(--danger);
            margin-bottom: 15px;
        }

        .preview-container {
            background-color: var(--light-gray);
            border-radius: var(--border-radius);
            padding: 30px;
            text-align: center;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
            }
            
            .info-item {
                flex-direction: column;
            }
            
            .info-label {
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-title">
                <h1>Detail Laporan PKL</h1>
                <p>Informasi lengkap dan verifikasi laporan</p>
            </div>
            <a href="../dashboard_admin.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </header>

        <!-- Informasi Laporan -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div>
                    <div class="card-title">Informasi Laporan</div>
                    <div class="card-subtitle">Detail laporan PKL siswa</div>
                </div>
            </div>
            
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">ID Laporan</div>
                        <div class="info-value">LAP<?php echo str_pad($laporan['id_laporan'], 3, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Judul Laporan</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['judul_laporan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Upload</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($laporan['tanggal_upload'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $laporan['status_laporan'] == 'selesai' ? 'status-selesai' : 'status-proses'; ?>">
                                <?php 
                                $status_text = $laporan['status_laporan'] == 'selesai' ? 'Disetujui' : 'Proses Verifikasi';
                                echo $status_text;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="info-item">
                        <div class="info-label">Nama Siswa</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['nama_siswa']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">NIS</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['nis']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kelas / Jurusan</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['kelas']) . ' / ' . htmlspecialchars($laporan['jurusan']); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informasi PKL -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--info);">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div>
                    <div class="card-title">Informasi PKL</div>
                    <div class="card-subtitle">Detail tempat PKL siswa</div>
                </div>
            </div>
            
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">Perusahaan</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['nama_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Alamat</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['alamat_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Bidang Usaha</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['bidang_usaha']); ?></div>
                    </div>
                </div>
                
                <div>
                    <div class="info-item">
                        <div class="info-label">Guru Pembimbing</div>
                        <div class="info-value"><?php echo htmlspecialchars($laporan['guru_pembimbing']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Mulai</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($laporan['tanggal_mulai'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Selesai</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($laporan['tanggal_selesai'])); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Preview Laporan -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--warning);">
                    <i class="fas fa-eye"></i>
                </div>
                <div>
                    <div class="card-title">Preview Laporan</div>
                    <div class="card-subtitle">Lihat isi laporan yang diupload</div>
                </div>
            </div>
            
            <div class="file-preview">
                <?php if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                    <img src="../../<?php echo htmlspecialchars($file_path); ?>" alt="Preview Laporan">
                <?php elseif (strtolower($file_ext) == 'pdf'): ?>
                    <div class="preview-container">
                        <div class="file-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h3 style="margin-bottom: 10px;">File PDF</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Laporan dalam format PDF. Silakan download untuk melihat isi lengkap.
                        </p>
                        <a href="../../<?php echo htmlspecialchars($file_path); ?>" class="btn btn-primary" target="_blank">
                            <i class="fas fa-download"></i> Download Laporan
                        </a>
                    </div>
                <?php elseif (in_array(strtolower($file_ext), ['doc', 'docx'])): ?>
                    <div class="preview-container">
                        <div class="file-icon">
                            <i class="fas fa-file-word"></i>
                        </div>
                        <h3 style="margin-bottom: 10px;">File Word Document</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Laporan dalam format Microsoft Word.
                        </p>
                        <a href="../../<?php echo htmlspecialchars($file_path); ?>" class="btn btn-primary" download>
                            <i class="fas fa-download"></i> Download Laporan
                        </a>
                    </div>
                <?php else: ?>
                    <div class="preview-container">
                        <div class="file-icon">
                            <i class="fas fa-file"></i>
                        </div>
                        <h3 style="margin-bottom: 10px;">File Laporan</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Format file: <?php echo strtoupper($file_ext); ?>
                        </p>
                        <a href="../../<?php echo htmlspecialchars($file_path); ?>" class="btn btn-primary" download>
                            <i class="fas fa-download"></i> Download Laporan
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catatan Admin -->
        <?php if ($laporan['catatan_admin']): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--gray);">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div>
                    <div class="card-title">Catatan Admin</div>
                    <div class="card-subtitle">Catatan dari proses verifikasi</div>
                </div>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-gray); border-radius: 8px;">
                <?php echo nl2br(htmlspecialchars($laporan['catatan_admin'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Aksi Verifikasi -->
        <?php if ($laporan['status_laporan'] == 'proses'): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="card-title">Verifikasi Laporan</div>
                    <div class="card-subtitle">Setujui atau tolak laporan ini</div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="approve_laporan.php?id=<?php echo $id_laporan; ?>" class="btn btn-success" onclick="return confirm('Apakah Anda yakin ingin menyetujui laporan ini?')">
                    <i class="fas fa-check"></i> Setujui Laporan
                </a>
                <a href="reject_laporan.php?id=<?php echo $id_laporan; ?>" class="btn btn-danger">
                    <i class="fas fa-times"></i> Tolak Laporan
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>