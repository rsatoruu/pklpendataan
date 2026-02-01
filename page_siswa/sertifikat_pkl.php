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

// Ambil data siswa yang login
$id_siswa = $_SESSION['user_id'];

// Cek apakah siswa memiliki PKL yang aktif
$queryPKL = "SELECT p.*, pr.nama_perusahaan, g.nama_guru 
             FROM pkl p
             LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
             LEFT JOIN guru_pembimbing g ON p.id_guru = g.id_guru
             WHERE p.id_siswa = $id_siswa AND p.status = 'berjalan'
             ORDER BY p.tanggal_mulai DESC LIMIT 1";

$resultPKL = mysqli_query($conn, $queryPKL);

if (mysqli_num_rows($resultPKL) == 0) {
    header("Location: dashboard.php");
    exit();
}

$pkl = mysqli_fetch_assoc($resultPKL);
$id_pkl = $pkl['id_pkl'];

// Cek apakah PKL sudah mendekati akhir (kurang dari 7 hari)
$tanggal_selesai = new DateTime($pkl['tanggal_selesai']);
$today = new DateTime();
$interval = $today->diff($tanggal_selesai);
$hari_tersisa = $interval->days;

// Siswa hanya bisa upload sertifikat jika PKL sudah berjalan minimal 80% atau kurang dari 7 hari
$tanggal_mulai = new DateTime($pkl['tanggal_mulai']);
$total_hari = $tanggal_mulai->diff($tanggal_selesai)->days;
$hari_berjalan = $tanggal_mulai->diff(new DateTime())->days;
$progress_pkl = ($total_hari > 0) ? ($hari_berjalan / $total_hari) * 100 : 0;

$bisa_upload_sertifikat = false;
if ($progress_pkl >= 80 || $hari_tersisa <= 7) {
    $bisa_upload_sertifikat = true;
}

// Cek apakah sudah ada sertifikat yang diupload
$querySertifikat = "SELECT * FROM sertifikat_pkl WHERE id_pkl = $id_pkl ORDER BY tanggal_upload DESC LIMIT 1";
$resultSertifikat = mysqli_query($conn, $querySertifikat);
$sertifikat = mysqli_num_rows($resultSertifikat) > 0 ? mysqli_fetch_assoc($resultSertifikat) : null;

// Proses upload sertifikat
$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_sertifikat'])) {
    if (!$bisa_upload_sertifikat) {
        $pesan_error = "Anda belum bisa mengupload sertifikat. Sertifikat hanya bisa diupload ketika PKL sudah berjalan minimal 80% atau kurang dari 7 hari lagi.";
    } else {
        $nama_sertifikat = mysqli_real_escape_string($conn, $_POST['nama_sertifikat']);
        $tanggal_upload = date('Y-m-d H:i:s');
        
        // Handle file upload
        if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] == 0) {
            $file_name = $_FILES['file_sertifikat']['name'];
            $file_tmp = $_FILES['file_sertifikat']['tmp_name'];
            $file_size = $_FILES['file_sertifikat']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validasi ekstensi file
            $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($file_ext, $allowed_ext)) {
                $pesan_error = "Format file tidak didukung. Hanya PDF, JPG, JPEG, dan PNG yang diperbolehkan.";
            }
            // Validasi ukuran file (max 5MB)
            elseif ($file_size > 5 * 1024 * 1024) {
                $pesan_error = "Ukuran file terlalu besar. Maksimal 5MB.";
            } else {
                // Generate unique filename
                $new_filename = "sertifikat_" . $id_siswa . "_" . time() . "." . $file_ext;
                $upload_dir = "../uploads/sertifikat/"; // PATH: ../uploads/sertifikat/ (naik ke root lalu ke uploads/sertifikat)
                $upload_path = $upload_dir . $new_filename;
                $db_file_path = "uploads/sertifikat/" . $new_filename; // Path untuk database
                
                // Create directory if not exists
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Move uploaded file
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // PERBAIKAN: Jika sudah ada sertifikat (ditolak), update data
                    if ($sertifikat && $sertifikat['status_verifikasi'] == 'ditolak') {
                        // Hapus file lama jika ada
                        $old_file = "../" . $sertifikat['file_sertifikat'];
                        if (file_exists($old_file) && $old_file != "../" . $db_file_path) {
                            unlink($old_file);
                        }
                        
                        // Update data sertifikat yang ada
                        $queryUpdate = "UPDATE sertifikat_pkl SET 
                                       nama_sertifikat = '$nama_sertifikat',
                                       file_sertifikat = '$db_file_path',
                                       tanggal_upload = '$tanggal_upload',
                                       status_verifikasi = 'pending',
                                       catatan_admin = NULL,
                                       tanggal_diverifikasi = NULL
                                       WHERE id_sertifikat = " . $sertifikat['id_sertifikat'];
                        
                        if (mysqli_query($conn, $queryUpdate)) {
                            $pesan_sukses = "Sertifikat berhasil diupload ulang! Tunggu verifikasi dari admin.";
                            
                            // Refresh data sertifikat
                            $resultSertifikat = mysqli_query($conn, $querySertifikat);
                            $sertifikat = mysqli_fetch_assoc($resultSertifikat);
                        } else {
                            $pesan_error = "Gagal mengupdate data sertifikat: " . mysqli_error($conn);
                        }
                    } else {
                        // Insert new record jika belum ada atau bukan status ditolak
                        $queryInsert = "INSERT INTO sertifikat_pkl (id_pkl, nama_sertifikat, file_sertifikat, tanggal_upload, status_verifikasi) 
                                        VALUES ($id_pkl, '$nama_sertifikat', '$db_file_path', '$tanggal_upload', 'pending')";
                        
                        if (mysqli_query($conn, $queryInsert)) {
                            $pesan_sukses = "Sertifikat berhasil diupload! Tunggu verifikasi dari admin.";
                            
                            // Refresh data sertifikat
                            $resultSertifikat = mysqli_query($conn, $querySertifikat);
                            $sertifikat = mysqli_fetch_assoc($resultSertifikat);
                        } else {
                            $pesan_error = "Gagal menyimpan data sertifikat: " . mysqli_error($conn);
                        }
                    }
                } else {
                    $pesan_error = "Gagal mengupload file. Coba lagi.";
                }
            }
        } else {
            $pesan_error = "Silakan pilih file sertifikat.";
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
    <title>Sertifikat PKL - Sistem PKL</title>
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
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            color: white;
            padding: 25px 0;
            box-shadow: var(--box-shadow);
            transition: all 0.3s ease;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            padding: 0 25px;
            margin-bottom: 30px;
        }

        .logo i {
            font-size: 28px;
            margin-right: 10px;
        }

        .logo h2 {
            font-size: 22px;
            font-weight: 600;
        }

        .menu-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid var(--success);
        }

        .menu-item.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-left: 4px solid var(--success);
        }

        .menu-item i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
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

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .alert-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }

        .alert-info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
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
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }

        .card-subtitle {
            color: var(--gray);
            font-size: 14px;
        }

        .card-body {
            margin-top: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }

        .info-label {
            color: var(--gray);
            font-weight: 500;
        }

        .info-value {
            color: var(--dark);
            font-weight: 600;
        }

        /* Progress Bar */
        .progress-container {
            margin-top: 20px;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .progress-bar {
            height: 10px;
            background-color: var(--light-gray);
            border-radius: 5px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(to right, var(--primary), var(--success));
            border-radius: 5px;
            transition: width 0.3s;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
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

        .btn-success {
            background-color: var(--success);
            color: white;
        }

        .btn-success:hover {
            background-color: #3bb5d8;
        }

        .btn-warning {
            background-color: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background-color: #e01c72;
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

        /* Status Badges */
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

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Sertifikat Display */
        .sertifikat-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .sertifikat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .sertifikat-header h3 {
            font-size: 22px;
            color: var(--dark);
        }

        .sertifikat-details {
            padding: 20px;
            background-color: var(--light-gray);
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }

        .file-preview {
            margin-top: 20px;
            text-align: center;
        }

        .file-preview img {
            max-width: 100%;
            max-height: 300px;
            border-radius: var(--border-radius);
            border: 1px solid var(--light-gray);
        }

        .file-preview .file-icon {
            font-size: 80px;
            color: var(--primary);
            margin-bottom: 15px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .sidebar {
                width: 80px;
            }

            .sidebar .menu-item span {
                display: none;
            }

            .sidebar .logo h2 {
                display: none;
            }

            .sidebar .logo {
                justify-content: center;
                padding: 0 10px;
            }

            .sidebar .logo i {
                margin-right: 0;
            }

            .main-content {
                margin-left: 80px;
            }

            .menu-item {
                justify-content: center;
                padding: 15px 10px;
            }

            .menu-item i {
                margin-right: 0;
            }
        }

        @media (max-width: 992px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .sertifikat-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <i class="fas fa-user-graduate"></i>
                <h2>Siswa PKL</h2>
            </div>

            <div class="menu-item" onclick="location.href='../dashboard_siswa.php'">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            
            <div class="menu-item" onclick="location.href='laporan_pkl.php'">
                <i class="fas fa-file-alt"></i>
                <span>Laporan PKL</span>
            </div>
            
            <div class="menu-item active">
                <i class="fas fa-certificate"></i>
                <span>Sertifikat PKL</span>
            </div>
            
            <div class="menu-item" onclick="location.href='profile.php'">
                <i class="fas fa-user"></i>
                <span>Profil</span>
            </div>
            
            <div class="menu-item" onclick="location.href='../logout.php'">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <div class="header-title">
                    <h1>Sertifikat PKL</h1>
                    <p>Upload sertifikat PKL Anda di <?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></p>
                </div>
            </header>

            <!-- Alert Messages -->
            <?php if ($pesan_sukses): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?php echo $pesan_sukses; ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($pesan_error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <div><?php echo $pesan_error; ?></div>
            </div>
            <?php endif; ?>

            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <!-- Card 1: Status PKL -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--primary);">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div>
                            <div class="card-title">Status PKL</div>
                            <div class="card-subtitle">Informasi PKL Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <span class="info-label">Perusahaan</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Guru Pembimbing</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['nama_guru']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tanggal Mulai</span>
                            <span class="info-value"><?php echo date('d M Y', strtotime($pkl['tanggal_mulai'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tanggal Selesai</span>
                            <span class="info-value"><?php echo date('d M Y', strtotime($pkl['tanggal_selesai'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Hari Tersisa</span>
                            <span class="info-value"><?php echo $hari_tersisa; ?> hari</span>
                        </div>
                        <div class="progress-container">
                            <div class="progress-header">
                                <span class="info-label">Progress PKL</span>
                                <span class="info-value"><?php echo round($progress_pkl, 1); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $progress_pkl; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Status Upload -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--info);">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div>
                            <div class="card-title">Status Upload</div>
                            <div class="card-subtitle">Informasi upload sertifikat</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <span class="info-label">Status Upload</span>
                            <span class="info-value">
                                <?php if ($sertifikat): ?>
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
                                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                <?php else: ?>
                                    <?php if ($bisa_upload_sertifikat): ?>
                                        <span class="status-badge" style="background-color: rgba(67, 97, 238, 0.2); color: #4361ee;">Siap Upload</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">Belum Bisa Upload</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <?php if ($sertifikat): ?>
                        <div class="info-item">
                            <span class="info-label">Tanggal Upload</span>
                            <span class="info-value"><?php echo date('d-m-Y H:i', strtotime($sertifikat['tanggal_upload'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Nama Sertifikat</span>
                            <span class="info-value"><?php echo htmlspecialchars($sertifikat['nama_sertifikat']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div style="margin-top: 20px; padding: 15px; background-color: var(--light-gray); border-radius: 8px;">
                            <strong>Syarat Upload:</strong>
                            <ul style="margin-top: 8px; padding-left: 20px; font-size: 14px;">
                                <li>PKL sudah berjalan minimal 80% <strong>(<?php echo round($progress_pkl, 1); ?>%)</strong></li>
                                <li>Atau PKL kurang dari 7 hari lagi <strong>(<?php echo $hari_tersisa; ?> hari)</strong></li>
                                <li>Format file: PDF, JPG, JPEG, PNG</li>
                                <li>Maksimal ukuran: 5MB</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Panduan Sertifikat -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--success);">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div>
                            <div class="card-title">Panduan Sertifikat</div>
                            <div class="card-subtitle">Informasi penting tentang sertifikat</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-clock"></i> Waktu Upload</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Sertifikat hanya bisa diupload di akhir masa PKL (80% progres atau 7 hari terakhir).</p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-check-circle"></i> Verifikasi</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Sertifikat akan diverifikasi oleh admin. Proses ini membutuhkan waktu 3-5 hari kerja.</p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-exclamation-triangle"></i> Jika Ditolak</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Upload ulang sertifikat yang sesuai dengan format yang ditentukan.</p>
                        </div>
                        <div>
                            <strong><i class="fas fa-download"></i> Download</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Sertifikat yang sudah disetujui bisa didownload dari halaman ini.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sertifikat Container -->
            <div class="sertifikat-container">
                <?php if ($sertifikat): ?>
                <div class="sertifikat-header">
                    <h3>Detail Sertifikat</h3>
                    <div class="action-buttons">
                        <?php if ($sertifikat['status_verifikasi'] == 'disetujui'): ?>
                        <a href="../<?php echo htmlspecialchars($sertifikat['file_sertifikat']); ?>" class="btn btn-success" download>
                            <i class="fas fa-download"></i> Download Sertifikat
                        </a>
                        <?php elseif ($sertifikat['status_verifikasi'] == 'ditolak' && $bisa_upload_sertifikat): ?>
                        <button class="btn btn-warning" onclick="bukaModalUpload()">
                            <i class="fas fa-redo"></i> Upload Ulang
                        </button>
                        <?php endif; ?>
                        <a href="dashboard.php" class="btn btn-outline">
                            <i class="fas fa-home"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
                
                <div class="sertifikat-details">
                    <div class="info-item">
                        <span class="info-label">Nama Sertifikat</span>
                        <span class="info-value"><?php echo htmlspecialchars($sertifikat['nama_sertifikat']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Upload</span>
                        <span class="info-value"><?php echo date('d-m-Y H:i', strtotime($sertifikat['tanggal_upload'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status Verifikasi</span>
                        <span class="info-value">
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
                            <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                        </span>
                    </div>
                    
                    <?php if ($sertifikat['catatan_admin']): ?>
                    <div class="info-item">
                        <span class="info-label">Catatan Admin</span>
                        <span class="info-value"><?php echo htmlspecialchars($sertifikat['catatan_admin']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($sertifikat['tanggal_diverifikasi']): ?>
                    <div class="info-item">
                        <span class="info-label">Tanggal Verifikasi</span>
                        <span class="info-value"><?php echo date('d-m-Y', strtotime($sertifikat['tanggal_diverifikasi'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="file-preview">
                    <?php 
                    $file_ext = strtolower(pathinfo($sertifikat['file_sertifikat'], PATHINFO_EXTENSION));
                    if (in_array($file_ext, ['jpg', 'jpeg', 'png'])): 
                    ?>
                        <img src="../<?php echo htmlspecialchars($sertifikat['file_sertifikat']); ?>" alt="Preview Sertifikat">
                    <?php else: ?>
                        <div class="file-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <p>File PDF - <a href="../<?php echo htmlspecialchars($sertifikat['file_sertifikat']); ?>" target="_blank">Lihat Sertifikat</a></p>
                    <?php endif; ?>
                </div>
                <?php elseif ($bisa_upload_sertifikat): ?>
                <div class="sertifikat-header">
                    <h3>Upload Sertifikat PKL</h3>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                    <div class="form-group">
                        <label for="nama_sertifikat">Nama Sertifikat *</label>
                        <input type="text" id="nama_sertifikat" name="nama_sertifikat" class="form-control" required 
                               placeholder="Contoh: Sertifikat PKL PT Contoh" 
                               value="Sertifikat PKL <?php echo htmlspecialchars($pkl['nama_perusahaan']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="file_sertifikat">File Sertifikat (PDF/JPG/JPEG/PNG) *</label>
                        <input type="file" id="file_sertifikat" name="file_sertifikat" class="form-control" required 
                               accept=".pdf,.jpg,.jpeg,.png" onchange="previewFile()">
                        <small style="color: var(--gray);">Maksimal ukuran file: 5MB</small>
                    </div>
                    
                    <div id="filePreview" style="display: none; margin-bottom: 20px;">
                        <strong>Preview:</strong>
                        <div id="previewContent" style="margin-top: 10px;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Catatan Penting:</label>
                        <div style="background-color: var(--light-gray); padding: 15px; border-radius: 8px; margin-top: 10px;">
                            <ul style="padding-left: 20px; margin-bottom: 0;">
                                <li>Pastikan sertifikat sudah diterima dari perusahaan</li>
                                <li>Sertifikat harus asli dan dapat dibaca dengan jelas</li>
                                <li>Format file yang diterima: PDF, JPG, JPEG, PNG</li>
                                <li>Proses verifikasi membutuhkan waktu 3-5 hari kerja</li>
                                <li>Setelah disetujui, sertifikat tidak bisa diganti</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" name="upload_sertifikat" class="btn btn-success">
                            <i class="fas fa-upload"></i> Upload Sertifikat
                        </button>
                        <a href="dashboard.php" class="btn btn-outline">
                            <i class="fas fa-home"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </form>
                <?php else: ?>
                <div class="sertifikat-header">
                    <h3>Upload Sertifikat PKL</h3>
                </div>
                
                <div style="text-align: center; padding: 40px 20px;">
                    <i class="fas fa-clock fa-3x" style="color: var(--warning); margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 10px;">Belum Bisa Upload</h3>
                    <p style="color: var(--gray); margin-bottom: 20px;">
                        Anda belum bisa mengupload sertifikat PKL. Sertifikat hanya bisa diupload ketika:
                    </p>
                    <div style="background-color: var(--light-gray); padding: 20px; border-radius: 8px; text-align: left; margin-bottom: 30px;">
                        <ul style="padding-left: 20px; margin-bottom: 0;">
                            <li>PKL sudah berjalan minimal <strong>80%</strong> (Saat ini: <?php echo round($progress_pkl, 1); ?>%)</li>
                            <li>Atau PKL kurang dari <strong>7 hari</strong> lagi (Saat ini: <?php echo $hari_tersisa; ?> hari)</li>
                        </ul>
                    </div>
                    <div class="action-buttons" style="justify-content: center;">
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="fas fa-home"></i> Kembali ke Dashboard
                        </a>
                        <a href="laporan_pkl.php" class="btn btn-outline">
                            <i class="fas fa-file-alt"></i> Lihat Laporan PKL
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal for Upload -->
    <div id="modalUpload" class="modal">
        <div class="modal-content">
            <div class="sertifikat-header" style="border-bottom: none; margin-bottom: 20px;">
                <h3><?php echo $sertifikat ? 'Upload Ulang' : 'Upload'; ?> Sertifikat</h3>
                <button onclick="tutupModalUpload()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--gray);">&times;</button>
            </div>
            
            <?php if ($sertifikat && $sertifikat['catatan_admin']): ?>
            <div style="background-color: #f8d7da; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <h4 style="margin-top: 0; color: #721c24;"><i class="fas fa-exclamation-triangle"></i> Catatan Penolakan:</h4>
                <p style="margin: 0; color: #721c24;"><?php echo htmlspecialchars($sertifikat['catatan_admin']); ?></p>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data" id="modalUploadForm">
                <div class="form-group">
                    <label for="modal_nama_sertifikat">Nama Sertifikat *</label>
                    <input type="text" id="modal_nama_sertifikat" name="nama_sertifikat" class="form-control" required 
                           value="<?php echo $sertifikat ? htmlspecialchars($sertifikat['nama_sertifikat']) : 'Sertifikat PKL ' . htmlspecialchars($pkl['nama_perusahaan']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="modal_file_sertifikat">File Sertifikat (PDF/JPG/JPEG/PNG) *</label>
                    <input type="file" id="modal_file_sertifikat" name="file_sertifikat" class="form-control" required 
                           accept=".pdf,.jpg,.jpeg,.png">
                    <small style="color: var(--gray);">Maksimal ukuran file: 5MB</small>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="upload_sertifikat" class="btn btn-success">
                        <i class="fas fa-upload"></i> <?php echo $sertifikat ? 'Upload Ulang' : 'Upload'; ?> Sertifikat
                    </button>
                    <button type="button" class="btn btn-outline" onclick="tutupModalUpload()">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // File preview function
        function previewFile() {
            const fileInput = document.getElementById('file_sertifikat');
            const preview = document.getElementById('filePreview');
            const previewContent = document.getElementById('previewContent');
            
            if (fileInput.files && fileInput.files[0]) {
                const file = fileInput.files[0];
                const fileType = file.type;
                const fileSize = file.size;
                
                // Check file size (max 5MB)
                if (fileSize > 5 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar. Maksimal 5MB.');
                    fileInput.value = '';
                    preview.style.display = 'none';
                    return;
                }
                
                preview.style.display = 'block';
                
                if (fileType.startsWith('image/')) {
                    // Image preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewContent.innerHTML = `
                            <img src="${e.target.result}" alt="Preview" style="max-width: 100%; max-height: 200px; border-radius: 8px;">
                            <p style="margin-top: 10px; color: var(--gray);">
                                ${file.name} (${(file.size / 1024).toFixed(2)} KB)
                            </p>
                        `;
                    };
                    reader.readAsDataURL(file);
                } else if (fileType === 'application/pdf') {
                    // PDF preview
                    previewContent.innerHTML = `
                        <div style="text-align: center;">
                            <i class="fas fa-file-pdf fa-3x" style="color: var(--danger); margin-bottom: 10px;"></i>
                            <p style="color: var(--gray);">
                                ${file.name} (${(file.size / 1024).toFixed(2)} KB)
                            </p>
                            <p style="color: var(--gray); font-size: 14px;">
                                File PDF akan diverifikasi oleh admin
                            </p>
                        </div>
                    `;
                } else {
                    previewContent.innerHTML = `
                        <p style="color: var(--gray);">
                            ${file.name} (${(file.size / 1024).toFixed(2)} KB)
                        </p>
                    `;
                }
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Modal functions
        function bukaModalUpload() {
            document.getElementById('modalUpload').style.display = 'flex';
        }
        
        function tutupModalUpload() {
            document.getElementById('modalUpload').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('modalUpload');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const uploadForm = document.getElementById('uploadForm');
            if (uploadForm) {
                uploadForm.addEventListener('submit', function(e) {
                    const fileInput = document.getElementById('file_sertifikat');
                    if (fileInput.files.length === 0) {
                        e.preventDefault();
                        alert('Silakan pilih file sertifikat terlebih dahulu.');
                        return false;
                    }
                    
                    const file = fileInput.files[0];
                    const fileSize = file.size;
                    
                    if (fileSize > 5 * 1024 * 1024) {
                        e.preventDefault();
                        alert('Ukuran file terlalu besar. Maksimal 5MB.');
                        return false;
                    }
                    
                    return true;
                });
            }
            
            const modalForm = document.getElementById('modalUploadForm');
            if (modalForm) {
                modalForm.addEventListener('submit', function(e) {
                    const fileInput = document.getElementById('modal_file_sertifikat');
                    if (fileInput.files.length === 0) {
                        e.preventDefault();
                        alert('Silakan pilih file sertifikat terlebih dahulu.');
                        return false;
                    }
                    
                    const file = fileInput.files[0];
                    const fileSize = file.size;
                    
                    if (fileSize > 5 * 1024 * 1024) {
                        e.preventDefault();
                        alert('Ukuran file terlalu besar. Maksimal 5MB.');
                        return false;
                    }
                    
                    return true;
                });
            }
        });
        
        // Auto-check progress every minute if not able to upload yet
        <?php if (!$bisa_upload_sertifikat && !$sertifikat): ?>
        setTimeout(function() {
            window.location.reload();
        }, 60000); // 60 seconds
        <?php endif; ?>
    </script>
</body>
</html>