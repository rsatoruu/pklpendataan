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

$id_sertifikat = $_GET['id'];

// Koneksi ke database
$host = "localhost";
$username = "root";
$password = "";
$database = "databasel_pkl";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Ambil data sertifikat dengan join
$query = "SELECT sp.*, s.nama_siswa, s.nis, s.kelas, s.jurusan, 
                 p.nama_perusahaan, p.alamat_perusahaan, p.bidang_usaha,
                 pk.tanggal_mulai, pk.tanggal_selesai,
                 g.nama_guru as guru_pembimbing
          FROM sertifikat_pkl sp
          LEFT JOIN pkl pk ON sp.id_pkl = pk.id_pkl
          LEFT JOIN siswa s ON pk.id_siswa = s.id_siswa
          LEFT JOIN perusahaan p ON pk.id_perusahaan = p.id_perusahaan
          LEFT JOIN guru_pembimbing g ON pk.id_guru = g.id_guru
          WHERE sp.id_sertifikat = $id_sertifikat";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: ../dashboard_admin.php");
    exit();
}

$sertifikat = mysqli_fetch_assoc($result);
$file_path = $sertifikat['file_sertifikat'];
$file_ext = pathinfo($file_path, PATHINFO_EXTENSION);

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Sertifikat PKL - Admin</title>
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
            background-color: #ff9e6d;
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

        .status-pending {
            background-color: rgba(255, 193, 7, 0.2);
            color: #856404;
        }

        .status-disetujui {
            background-color: rgba(40, 167, 69, 0.2);
            color: #155724;
        }

        .status-ditolak {
            background-color: rgba(220, 53, 69, 0.2);
            color: #721c24;
        }

        .file-preview {
            margin-top: 20px;
            text-align: center;
        }

        .file-preview img {
            max-width: 100%;
            max-height: 500px;
            border-radius: var(--border-radius);
            border: 1px solid var(--light-gray);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            object-fit: contain;
            background-color: #f8f9fa;
            padding: 10px;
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

        .image-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
            background-color: #f8f9fa;
            border-radius: var(--border-radius);
            border: 2px dashed var(--light-gray);
            padding: 20px;
            margin-bottom: 20px;
        }

        .image-container img {
            max-width: 90%;
            max-height: 400px;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .file-info {
            background-color: var(--light);
            padding: 15px;
            border-radius: var(--border-radius);
            margin-top: 15px;
            text-align: left;
        }

        .file-info-item {
            display: flex;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--light-gray);
        }

        .file-info-label {
            flex: 0 0 120px;
            color: var(--gray);
            font-weight: 500;
        }

        .file-info-value {
            flex: 1;
            color: var(--dark);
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
                flex: 1;
            }
            
            .image-container img {
                max-width: 95%;
                max-height: 300px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-title">
                <h1>Detail Sertifikat PKL</h1>
                <p>Informasi lengkap dan verifikasi sertifikat</p>
            </div>
            <a href="../dashboard_admin.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </header>

        <!-- Informasi Sertifikat -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-certificate"></i>
                </div>
                <div>
                    <div class="card-title">Informasi Sertifikat</div>
                    <div class="card-subtitle">Detail sertifikat PKL siswa</div>
                </div>
            </div>
            
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">ID Sertifikat</div>
                        <div class="info-value">SER<?php echo str_pad($sertifikat['id_sertifikat'], 3, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nama Sertifikat</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['nama_sertifikat']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Upload</div>
                        <div class="info-value"><?php echo date('d F Y H:i', strtotime($sertifikat['tanggal_upload'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <?php 
                            $status_class = '';
                            $status_text = '';
                            switch($sertifikat['status_verifikasi']) {
                                case 'pending':
                                    $status_class = 'status-pending';
                                    $status_text = 'Menunggu Verifikasi';
                                    break;
                                case 'disetujui':
                                    $status_class = 'status-disetujui';
                                    $status_text = 'Disetujui';
                                    break;
                                case 'ditolak':
                                    $status_class = 'status-ditolak';
                                    $status_text = 'Ditolak';
                                    break;
                            }
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo $status_text; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="info-item">
                        <div class="info-label">Nama Siswa</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['nama_siswa']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">NIS</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['nis']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kelas / Jurusan</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['kelas']) . ' / ' . htmlspecialchars($sertifikat['jurusan']); ?></div>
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
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['nama_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Alamat</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['alamat_perusahaan']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Bidang Usaha</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['bidang_usaha']); ?></div>
                    </div>
                </div>
                
                <div>
                    <div class="info-item">
                        <div class="info-label">Guru Pembimbing</div>
                        <div class="info-value"><?php echo htmlspecialchars($sertifikat['guru_pembimbing']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Mulai</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($sertifikat['tanggal_mulai'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Selesai</div>
                        <div class="info-value"><?php echo date('d F Y', strtotime($sertifikat['tanggal_selesai'])); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Preview Sertifikat -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--warning);">
                    <i class="fas fa-eye"></i>
                </div>
                <div>
                    <div class="card-title">Preview Sertifikat</div>
                    <div class="card-subtitle">Lihat sertifikat yang diupload</div>
                </div>
            </div>
            
            <div class="file-preview">
                <?php 
                // Debugging: Tampilkan path file untuk testing
                $full_path = "../" . $file_path;
                ?>
                
                <div class="file-info">
                    <div class="file-info-item">
                        <div class="file-info-label">Format:</div>
                        <div class="file-info-value"><?php echo strtoupper($file_ext); ?></div>
                    </div>
                </div>
                
                <?php if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                    <div class="image-container">
                        <?php
                        // Cek apakah file ada
                        if (file_exists($full_path)) {
                            echo '<img src="' . htmlspecialchars($full_path) . '" alt="Preview Sertifikat" onerror="this.onerror=null; this.src=\'https://via.placeholder.com/600x400?text=Gambar+Tidak+Ditemukan\';">';
                        } else {
                            echo '<div style="text-align: center; padding: 40px;">';
                            echo '<i class="fas fa-exclamation-triangle fa-3x" style="color: #ffc107; margin-bottom: 20px;"></i>';
                            echo '<h3 style="margin-bottom: 10px;">File Tidak Ditemukan</h3>';
                            echo '<p style="color: var(--gray);">Path: ' . htmlspecialchars($full_path) . '</p>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                    <div style="margin-top: 20px;">
                        <a href="<?php echo htmlspecialchars($full_path); ?>" class="btn btn-primary" target="_blank" download>
                            <i class="fas fa-download"></i> Download Gambar
                        </a>
                        <a href="<?php echo htmlspecialchars($full_path); ?>" class="btn btn-outline" target="_blank">
                            <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
                        </a>
                    </div>
                <?php elseif (strtolower($file_ext) == 'pdf'): ?>
                    <div class="preview-container">
                        <div class="file-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h3 style="margin-bottom: 10px;">Sertifikat PDF</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Sertifikat dalam format PDF. Silakan download untuk melihat isi lengkap.
                        </p>
                        <a href="<?php echo htmlspecialchars($full_path); ?>" class="btn btn-primary" target="_blank">
                            <i class="fas fa-download"></i> Download Sertifikat
                        </a>
                        <a href="<?php echo htmlspecialchars($full_path); ?>" class="btn btn-outline" target="_blank">
                            <i class="fas fa-external-link-alt"></i> Buka PDF
                        </a>
                    </div>
                <?php else: ?>
                    <div class="preview-container">
                        <div class="file-icon">
                            <i class="fas fa-file"></i>
                        </div>
                        <h3 style="margin-bottom: 10px;">File Sertifikat</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Format file: <?php echo strtoupper($file_ext); ?>
                        </p>
                        <a href="<?php echo htmlspecialchars($full_path); ?>" class="btn btn-primary" download>
                            <i class="fas fa-download"></i> Download Sertifikat
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catatan Admin -->
        <?php if ($sertifikat['catatan_admin']): ?>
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
                <?php echo nl2br(htmlspecialchars($sertifikat['catatan_admin'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Aksi Verifikasi -->
        <?php if ($sertifikat['status_verifikasi'] == 'pending'): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background-color: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="card-title">Verifikasi Sertifikat</div>
                    <div class="card-subtitle">Setujui atau tolak sertifikat ini</div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="approve_sertifikat.php?id=<?php echo $id_sertifikat; ?>" class="btn btn-success" onclick="return confirm('Apakah Anda yakin ingin menyetujui sertifikat ini?')">
                    <i class="fas fa-check"></i> Setujui Sertifikat
                </a>
                <a href="reject_sertifikat.php?id=<?php echo $id_sertifikat; ?>" class="btn btn-danger">
                    <i class="fas fa-times"></i> Tolak Sertifikat
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Fungsi untuk menampilkan gambar dengan ukuran yang sesuai
        function resizeImage(img) {
            const container = img.parentElement;
            const maxWidth = container.clientWidth - 40; // 20px padding di kiri dan kanan
            const maxHeight = 500;
            
            if (img.naturalWidth > maxWidth || img.naturalHeight > maxHeight) {
                const ratio = Math.min(maxWidth / img.naturalWidth, maxHeight / img.naturalHeight);
                img.style.width = (img.naturalWidth * ratio) + 'px';
                img.style.height = (img.naturalHeight * ratio) + 'px';
            }
        }
        
        // Handle error pada gambar
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('.image-container img');
            images.forEach(img => {
                img.onload = function() {
                    resizeImage(this);
                };
                
                img.onerror = function() {
                    this.src = 'https://via.placeholder.com/600x400?text=Gambar+Tidak+Dapat+Dimuat';
                    this.alt = 'Gagal memuat gambar';
                    this.style.border = '2px solid #ffc107';
                };
            });
        });
    </script>
</body>
</html>