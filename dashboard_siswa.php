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
$nis = $_SESSION['nis'];
$nama_siswa = $_SESSION['nama'];

// Ambil data lengkap siswa
$querySiswa = "SELECT * FROM siswa WHERE id_siswa = $id_siswa";
$resultSiswa = mysqli_query($conn, $querySiswa);
$siswa = mysqli_fetch_assoc($resultSiswa);

// Cek apakah siswa sudah memiliki PKL yang aktif
$queryPKL = "SELECT p.*, g.nama_guru, 
             pr.nama_perusahaan, 
             pr.alamat_perusahaan as alamat_perusahaan, 
             pr.bidang_usaha, 
             pr.pembimbing_industri, 
             pr.no_hp_industri as kontak_perusahaan
             FROM pkl p
             LEFT JOIN guru_pembimbing g ON p.id_guru = g.id_guru
             LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
             WHERE p.id_siswa = $id_siswa AND p.status = 'berjalan'
             ORDER BY p.tanggal_mulai DESC LIMIT 1";

$resultPKL = mysqli_query($conn, $queryPKL);
$pkl = mysqli_num_rows($resultPKL) > 0 ? mysqli_fetch_assoc($resultPKL) : null;

// Cek apakah siswa sudah memiliki pengajuan PKL
$queryPengajuan = "SELECT * FROM pengajuan_pkl WHERE id_siswa = $id_siswa ORDER BY tanggal_pengajuan DESC LIMIT 1";
$resultPengajuan = mysqli_query($conn, $queryPengajuan);
$pengajuan = mysqli_num_rows($resultPengajuan) > 0 ? mysqli_fetch_assoc($resultPengajuan) : null;

// Cek status pengajuan terakhir
$status_pengajuan = 'belum_ajukan';
if ($pengajuan) {
    $status_pengajuan = $pengajuan['status_pengajuan'];
    
    // Jika status diterima, cek apakah sudah ada PKL aktif
    if ($status_pengajuan == 'diterima' && !$pkl) {
        $status_pengajuan = 'diterima_tapi_belum_pkl';
    }
}

// ================================================
// LOGIC: Jika belum ada pengajuan sama sekali, redirect ke form pengajuan
// ================================================
if (!$pengajuan) {
    header("Location: pengajuan_pkl.php");
    exit();
}

// Jika ada pengajuan yang ditolak, tetap di dashboard untuk melihat status
// Jika ada pengajuan pending, tetap di dashboard untuk melihat status
// Jika ada PKL aktif, tampilkan dashboard lengkap

// Hitung hari tersisa PKL jika ada
$hari_tersisa = 0;
if ($pkl && $pkl['status'] == 'berjalan') {
    $tanggal_selesai = new DateTime($pkl['tanggal_selesai']);
    $today = new DateTime();
    if ($today <= $tanggal_selesai) {
        $interval = $today->diff($tanggal_selesai);
        $hari_tersisa = $interval->days;
    }
}

// Hitung progress PKL jika ada
$progress_pkl = 0;
if ($pkl && $pkl['status'] == 'berjalan') {
    $tanggal_mulai = new DateTime($pkl['tanggal_mulai']);
    $tanggal_selesai = new DateTime($pkl['tanggal_selesai']);
    $total_hari = $tanggal_mulai->diff($tanggal_selesai)->days;
    
    if ($total_hari > 0) {
        $hari_berjalan = $tanggal_mulai->diff(new DateTime())->days;
        $progress_pkl = min(100, ($hari_berjalan / $total_hari) * 100);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - Sistem PKL</title>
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        /* Status Banner */
        .status-banner {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .status-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            color: white;
        }

        .status-content h3 {
            font-size: 20px;
            margin-bottom: 8px;
            color: var(--dark);
        }

        .status-content p {
            color: var(--gray);
            margin-bottom: 5px;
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

        .status-diterima {
            background-color: rgba(40, 167, 69, 0.2);
            color: #155724;
        }

        .status-ditolak {
            background-color: rgba(220, 53, 69, 0.2);
            color: #721c24;
        }

        .status-berjalan {
            background-color: rgba(76, 201, 240, 0.2);
            color: #0c5460;
        }

        .status-selesai {
            background-color: rgba(108, 117, 125, 0.2);
            color: #343a40;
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
            
            .status-banner {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
            }
        }

        /* Alert Message */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .alert-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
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

        .alert-info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        
        /* Log Activities Section */
        .log-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }
        
        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .log-header h3 {
            font-size: 20px;
            color: var(--dark);
        }
        
        .log-item {
            padding: 15px;
            border-left: 4px solid var(--primary);
            background-color: var(--light-gray);
            margin-bottom: 10px;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
        }
        
        .log-date {
            color: var(--gray);
            font-size: 12px;
            margin-bottom: 5px;
        }
        
        .log-content {
            color: var(--dark);
            font-weight: 500;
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

            <div class="menu-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            
            <?php if ($pkl): ?>
            
            <div class="menu-item" onclick="location.href='page_siswa/laporan_pkl.php'">
                <i class="fas fa-file-alt"></i>
                <span>Laporan PKL</span>
            </div>

            <div class="menu-item" onclick="location.href='page_siswa/sertifikat_pkl.php'">
                <i class="fas fa-certificate"></i>
                <span>Sertifikat PKL</span>
            </div>
            <?php endif; ?>
            
            <?php if (!$pkl && (!$pengajuan || $pengajuan['status_pengajuan'] == 'ditolak')): ?>
            <div class="menu-item" onclick="location.href='pengajuan_pkl.php'">
                <i class="fas fa-file-upload"></i>
                <span>Ajukan PKL</span>
            </div>
            <?php endif; ?>
            
            <div class="menu-item" onclick="location.href='page_siswa/profile.php'">
                <i class="fas fa-user"></i>
                <span>Profil</span>
            </div>
            
            <div class="menu-item" onclick="location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <div class="header-title">
                    <h1>Dashboard Siswa PKL</h1>
                    <p>Selamat datang, <?php echo htmlspecialchars($nama_siswa); ?>!</p>
                </div>
                
                <div class="user-info">
                    <div>
                        <h4><?php echo htmlspecialchars($nama_siswa); ?></h4>
                        <p>NIS: <?php echo htmlspecialchars($nis); ?></p>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama_siswa); ?>&background=4361ee&color=fff&bold=true" alt="Siswa">
                </div>
            </header>

            <!-- Status Banner -->
            <div class="status-banner">
                <?php if ($status_pengajuan == 'pending'): ?>
                <div class="status-icon" style="background-color: var(--warning);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="status-content">
                    <h3>Pengajuan Sedang Ditinjau</h3>
                    <p>Pengajuan PKL Anda sedang dalam proses peninjauan oleh admin.</p>
                    <p><strong>Perusahaan:</strong> <?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></p>
                    <p><strong>Tanggal Pengajuan:</strong> <?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></p>
                    <div class="action-buttons">
                        <span class="status-badge status-pending">Menunggu Persetujuan</span>
                    </div>
                </div>
                
                <?php elseif ($status_pengajuan == 'diterima_tapi_belum_pkl'): ?>
                <div class="status-icon" style="background-color: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="status-content">
                    <h3>Pengajuan Diterima!</h3>
                    <p>Pengajuan PKL Anda telah <strong>diterima</strong> oleh admin.</p>
                    <p><strong>Perusahaan:</strong> <?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></p>
                    <p><strong>Tanggal Pengajuan:</strong> <?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></p>
                    <p><strong>Status:</strong> Admin sedang mempersiapkan data PKL Anda.</p>
                    <div class="action-buttons">
                        <span class="status-badge status-diterima">Pengajuan Diterima</span>
                        <span class="status-badge status-pending">Menunggu PKL Aktif</span>
                    </div>
                </div>
                
                <?php elseif ($status_pengajuan == 'ditolak'): ?>
                <div class="status-icon" style="background-color: var(--danger);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="status-content">
                    <h3>Pengajuan Ditolak</h3>
                    <p>Pengajuan PKL Anda ditolak. Silakan ajukan kembali dengan data yang lebih lengkap.</p>
                    <?php if ($pengajuan): ?>
                    <p><strong>Perusahaan yang diajukan:</strong> <?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></p>
                    <p><strong>Tanggal Pengajuan:</strong> <?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></p>
                    <?php endif; ?>
                    <div class="action-buttons">
                        <a href="pengajuan_pkl.php" class="btn btn-warning">
                            <i class="fas fa-redo"></i> Ajukan Ulang PKL
                        </a>
                    </div>
                </div>
                
                <?php elseif ($pkl): ?>
                <div class="status-icon" style="background-color: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="status-content">
                    <h3>PKL Sedang Berjalan</h3>
                    <p>Anda sedang menjalani PKL di <strong><?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></strong></p>
                    <p><strong>Pembimbing Sekolah:</strong> <?php echo htmlspecialchars($pkl['nama_guru']); ?></p>
                    <p><strong>Periode:</strong> <?php echo date('d M Y', strtotime($pkl['tanggal_mulai'])); ?> - <?php echo date('d M Y', strtotime($pkl['tanggal_selesai'])); ?></p>
                    <div class="action-buttons">
                        <span class="status-badge status-berjalan">PKL Berjalan</span>
                        <span class="status-badge" style="background-color: rgba(114, 9, 183, 0.2); color: #7209b7;">
                            <?php echo $hari_tersisa; ?> Hari Tersisa
                        </span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Alert Messages -->
            <?php if ($status_pengajuan == 'pending'): ?>
            <div class="alert alert-warning">
                <i class="fas fa-info-circle fa-lg"></i>
                <div>
                    <strong>Informasi:</strong> Pengajuan PKL Anda sedang dalam proses peninjauan oleh admin. 
                    Proses ini biasanya memakan waktu 1-3 hari kerja. Anda akan mendapatkan notifikasi 
                    ketika pengajuan disetujui atau ditolak.
                </div>
            </div>
            
            <?php elseif ($status_pengajuan == 'diterima_tapi_belum_pkl'): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle fa-lg"></i>
                <div>
                    <strong>Informasi:</strong> Pengajuan Anda telah disetujui! Admin sedang mempersiapkan 
                    data PKL Anda. Dashboard PKL lengkap akan tersedia setelah admin menyelesaikan setup.
                    Silakan refresh halaman ini secara berkala.
                </div>
            </div>
            
            <?php elseif ($status_pengajuan == 'ditolak'): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle fa-lg"></i>
                <div>
                    <strong>Perhatian:</strong> Pengajuan PKL Anda ditolak oleh admin. 
                    Silakan periksa kembali data pengajuan dan ajukan ulang dengan data yang lebih lengkap 
                    atau pilih perusahaan lain.
                </div>
            </div>
            <?php endif; ?>

            <!-- Dashboard Cards (Only shown if PKL is active) -->
            <?php if ($pkl): ?>
            <div class="dashboard-cards">
                <!-- Card 1: Info PKL -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--primary);">
                            <i class="fas fa-building"></i>
                        </div>
                        <div>
                            <div class="card-title">Informasi PKL</div>
                            <div class="card-subtitle">Detail tempat PKL Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <span class="info-label">Perusahaan</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Bidang Usaha</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['bidang_usaha']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Alamat</span>
                            <span class="info-value"><?php echo htmlspecialchars(substr($pkl['alamat_perusahaan'], 0, 50)) . '...'; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Pembimbing Industri</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['pembimbing_industri']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Kontak Perusahaan</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['kontak_perusahaan']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Guru Pembimbing</span>
                            <span class="info-value"><?php echo htmlspecialchars($pkl['nama_guru']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Progress PKL -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--success);">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <div class="card-title">Progress PKL</div>
                            <div class="card-subtitle">Perkembangan PKL Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="progress-container">
                            <div class="progress-header">
                                <span class="info-label">Progress</span>
                                <span class="info-value"><?php echo round($progress_pkl, 1); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $progress_pkl; ?>%"></div>
                            </div>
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
                        <div class="action-buttons">
                            <a href="page_siswa/laporan_pkl.php" class="btn btn-primary">
                                <i class="fas fa-file-upload"></i> Upload Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Kegiatan Terbaru -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--info);">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div>
                            <div class="card-title">Kegiatan Terbaru</div>
                            <div class="card-subtitle">Aktivitas PKL Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <span class="info-label">Tanggal Hari Ini</span>
                            <span class="info-value"><?php echo date('d M Y'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Sisa Waktu PKL</span>
                            <span class="info-value">
                                <?php if ($hari_tersisa > 0): ?>
                                    <?php echo $hari_tersisa; ?> hari lagi
                                <?php else: ?>
                                    PKL telah berakhir
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status PKL</span>
                            <span class="info-value">
                                <span class="status-badge status-berjalan"><?php echo ucfirst($pkl['status']); ?></span>
                            </span>
                        </div>
                        <div style="margin-top: 20px; padding: 15px; background-color: var(--light-gray); border-radius: 8px;">
                            <strong>Catatan Penting:</strong>
                            <p style="font-size: 14px; margin-top: 8px;">
                                Pastikan laporan PKL Anda sudah diupload sebelum tanggal selesai. 
                                Jangan lupa untuk meminta tanda tangan pembimbing industri dan sekolah.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Log Activities Section -->
            <div class="log-section">
                <div class="log-header">
                    <h3>Aktivitas Terkini</h3>
                    <a href="aktivitas_pkl.php" class="btn btn-outline">
                        <i class="fas fa-history"></i> Lihat Semua
                    </a>
                </div>
                
                <div class="log-item">
                    <div class="log-date"><?php echo date('d M Y'); ?></div>
                    <div class="log-content">Dashboard PKL diakses</div>
                </div>
                
                <div class="log-item">
                    <div class="log-date"><?php echo date('d M Y', strtotime($pkl['tanggal_mulai'])); ?></div>
                    <div class="log-content">PKL dimulai di <?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></div>
                </div>
                
                <div class="log-item">
                    <div class="log-date"><?php echo date('d M Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></div>
                    <div class="log-content">Pengajuan PKL disetujui oleh admin</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Additional Information for Pending or No PKL -->
            <?php if (!$pkl): ?>
            <div class="dashboard-cards">
                <!-- Card: Informasi Siswa -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--info);">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <div class="card-title">Informasi Pribadi</div>
                            <div class="card-subtitle">Data diri Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <span class="info-label">NIS</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['nis']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Nama Lengkap</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Kelas</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['kelas']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Jurusan</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['jurusan']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">No. HP</span>
                            <span class="info-value"><?php echo htmlspecialchars($siswa['no_hp']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Card: Status Pengajuan -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--warning);">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div>
                            <div class="card-title">Status Pengajuan</div>
                            <div class="card-subtitle">Informasi pengajuan PKL Anda</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($pengajuan): ?>
                        <div class="info-item">
                            <span class="info-label">Status</span>
                            <span class="info-value">
                                <?php 
                                $status_class = '';
                                switch($pengajuan['status_pengajuan']) {
                                    case 'pending': $status_class = 'status-pending'; break;
                                    case 'diterima': $status_class = 'status-diterima'; break;
                                    case 'ditolak': $status_class = 'status-ditolak'; break;
                                }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php 
                                    $status_text = ucfirst($pengajuan['status_pengajuan']);
                                    if ($pengajuan['status_pengajuan'] == 'pending') $status_text = 'Menunggu';
                                    elseif ($pengajuan['status_pengajuan'] == 'diterima') $status_text = 'Diterima';
                                    elseif ($pengajuan['status_pengajuan'] == 'ditolak') $status_text = 'Ditolak';
                                    echo $status_text; 
                                    ?>
                                </span>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Perusahaan</span>
                            <span class="info-value"><?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Bidang Usaha</span>
                            <span class="info-value"><?php echo htmlspecialchars($pengajuan['bidang_usaha']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tanggal Pengajuan</span>
                            <span class="info-value"><?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></span>
                        </div>
                        <?php if ($pengajuan['status_pengajuan'] == 'ditolak'): ?>
                        <div class="action-buttons">
                            <a href="pengajuan_pkl.php" class="btn btn-warning">
                                <i class="fas fa-redo"></i> Ajukan Ulang PKL
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div style="text-align: center; padding: 20px; color: var(--gray);">
                            <i class="fas fa-file-alt fa-2x" style="margin-bottom: 10px;"></i>
                            <p>Belum ada pengajuan PKL</p>
                            <div class="action-buttons">
                                <a href="pengajuan_pkl.php" class="btn btn-primary">
                                    <i class="fas fa-file-upload"></i> Ajukan PKL
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card: Panduan PKL -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--primary);">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div>
                            <div class="card-title">Panduan & FAQ</div>
                            <div class="card-subtitle">Informasi penting tentang PKL</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-clock"></i> Waktu Proses</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Proses persetujuan biasanya memakan waktu 1-3 hari kerja.</p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-exclamation-triangle"></i> Jika Ditolak</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Ajukan ulang dengan data yang lebih lengkap dan valid.</p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong><i class="fas fa-check-circle"></i> Jika Diterima</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Dashboard PKL lengkap akan aktif setelah admin menyelesaikan setup.</p>
                        </div>
                        <div>
                            <strong><i class="fas fa-envelope"></i> Bantuan</strong><br>
                            <p style="font-size: 14px; margin-top: 5px;">Email: admin@pkl.sch.id<br>Telepon: (021) 1234-5678</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto refresh every 60 seconds to check for status updates (only if pending or diterima_tapi_belum_pkl)
        <?php if ($status_pengajuan == 'pending' || $status_pengajuan == 'diterima_tapi_belum_pkl'): ?>
        setTimeout(function() {
            window.location.reload();
        }, 60000); // 60 seconds
        <?php endif; ?>

        // Show refresh button for pending status
        <?php if ($status_pengajuan == 'pending' || $status_pengajuan == 'diterima_tapi_belum_pkl'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const actionButtons = document.querySelector('.action-buttons');
            if (actionButtons) {
                const refreshBtn = document.createElement('button');
                refreshBtn.className = 'btn btn-outline';
                refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh Status';
                refreshBtn.onclick = function() {
                    window.location.reload();
                };
                actionButtons.appendChild(refreshBtn);
            }
        });
        <?php endif; ?>
        
        // Add click event to sidebar menu items
        document.addEventListener('DOMContentLoaded', function() {
            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    // Remove active class from all items
                    menuItems.forEach(i => i.classList.remove('active'));
                    // Add active class to clicked item
                    this.classList.add('active');
                });
            });
        });
    </script>
</body>
</html>