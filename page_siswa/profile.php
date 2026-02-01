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
$queryPKL = "SELECT p.*, pr.nama_perusahaan 
             FROM pkl p
             LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
             WHERE p.id_siswa = $id_siswa AND p.status = 'berjalan'
             ORDER BY p.tanggal_mulai DESC LIMIT 1";

$resultPKL = mysqli_query($conn, $queryPKL);
$pkl = mysqli_num_rows($resultPKL) > 0 ? mysqli_fetch_assoc($resultPKL) : null;

// Cek apakah ada pengajuan PKL
$queryPengajuan = "SELECT * FROM pengajuan_pkl WHERE id_siswa = $id_siswa ORDER BY tanggal_pengajuan DESC LIMIT 1";
$resultPengajuan = mysqli_query($conn, $queryPengajuan);
$pengajuan = mysqli_num_rows($resultPengajuan) > 0 ? mysqli_fetch_assoc($resultPengajuan) : null;

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Siswa - Sistem PKL</title>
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

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .alert-info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }

        /* Profile Container */
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }

        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            text-align: center;
        }

        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--light-gray);
            margin: 0 auto 20px;
            display: block;
        }

        .profile-name {
            font-size: 24px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .profile-nis {
            color: var(--gray);
            font-size: 16px;
            margin-bottom: 20px;
        }

        .profile-status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .status-aktif {
            background-color: rgba(76, 201, 240, 0.2);
            color: #0c5460;
        }

        .status-nonaktif {
            background-color: rgba(108, 117, 125, 0.2);
            color: #343a40;
        }

        .profile-info {
            text-align: left;
            margin-top: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--light-gray);
        }

        .info-label {
            color: var(--gray);
            font-weight: 500;
        }

        .info-value {
            color: var(--dark);
            font-weight: 600;
            text-align: right;
            max-width: 200px;
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
        }

        .form-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .form-icon {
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

        .form-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-subtitle {
            color: var(--gray);
            font-size: 14px;
        }

        /* Data Display Styles */
        .data-display {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
        }

        .data-group {
            margin-bottom: 25px;
        }

        .data-group h3 {
            font-size: 18px;
            color: var(--primary);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-gray);
        }

        .data-item {
            display: flex;
            margin-bottom: 15px;
            padding: 12px;
            background-color: var(--light-gray);
            border-radius: 8px;
        }

        .data-label {
            flex: 0 0 150px;
            color: var(--gray);
            font-weight: 500;
        }

        .data-value {
            flex: 1;
            color: var(--dark);
            font-weight: 600;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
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

        /* Tab Navigation */
        .tab-navigation {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--light-gray);
            padding-bottom: 10px;
        }

        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-size: 16px;
            font-weight: 500;
            color: var(--gray);
            cursor: pointer;
            transition: all 0.3s;
        }

        .tab-btn:hover {
            color: var(--primary);
        }

        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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

        @media (max-width: 768px) {
            .tab-navigation {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .data-item {
                flex-direction: column;
            }
            
            .data-label {
                flex: none;
                margin-bottom: 5px;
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
            
            <?php if ($pkl): ?>
            
            <div class="menu-item" onclick="location.href='laporan_pkl.php'">
                <i class="fas fa-file-alt"></i>
                <span>Laporan PKL</span>
            </div>

            <div class="menu-item" onclick="location.href='sertifikat_pkl.php'">
                <i class="fas fa-certificate"></i>
                <span>Sertifikat PKL</span>
            </div>
            <?php endif; ?>
            
            <div class="menu-item active">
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
                    <h1>Profil Siswa</h1>
                    <p>Informasi data pribadi dan status PKL Anda</p>
                </div>
                
                <div class="user-info">
                    <div>
                        <h4><?php echo htmlspecialchars($siswa['nama_siswa']); ?></h4>
                        <p>NIS: <?php echo htmlspecialchars($siswa['nis']); ?></p>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($siswa['nama_siswa']); ?>&background=4361ee&color=fff&bold=true&size=128" alt="Siswa">
                </div>
            </header>

            <!-- Informasi Penting -->
            <div class="alert alert-info">
                <i class="fas fa-info-circle fa-lg"></i>
                <div>
                    <strong>Perhatian:</strong> Anda tidak dapat mengubah data pribadi sendiri. 
                    Jika ada kesalahan data, silakan hubungi administrator sekolah untuk perbaikan.
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <button class="tab-btn active" onclick="bukaTab('tab-profil')">
                    <i class="fas fa-user-circle"></i> Informasi Profil
                </button>
                <button class="tab-btn" onclick="bukaTab('tab-pkl')">
                    <i class="fas fa-briefcase"></i> Informasi PKL
                </button>
            </div>

            <!-- Tab Content: Profil -->
            <div id="tab-profil" class="tab-content active">
                <div class="profile-container">
                    <!-- Profile Card -->
                    <div class="profile-card">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($siswa['nama_siswa']); ?>&background=4361ee&color=fff&bold=true&size=150" alt="Foto Profil" class="profile-image">
                        
                        <h2 class="profile-name"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></h2>
                        <p class="profile-nis">NIS: <?php echo htmlspecialchars($siswa['nis']); ?></p>
                        
                        <span class="profile-status <?php echo $pkl ? 'status-aktif' : 'status-nonaktif'; ?>">
                            <?php echo $pkl ? 'Sedang PKL' : 'Belum PKL'; ?>
                        </span>
                        
                        <div class="profile-info">
                            <div class="info-item">
                                <span class="info-label">Kelas</span>
                                <span class="info-value"><?php echo htmlspecialchars($siswa['kelas']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Jurusan</span>
                                <span class="info-value"><?php echo htmlspecialchars($siswa['jurusan']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tanggal Lahir</span>
                                <span class="info-value"><?php echo date('d-m-Y', strtotime($siswa['tanggal_lahir'])); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Display -->
                    <div class="data-display">
                        <div class="form-header">
                            <div class="form-icon" style="background-color: var(--primary);">
                                <i class="fas fa-id-card"></i>
                            </div>
                            <div>
                                <div class="form-title">Data Pribadi Lengkap</div>
                                <div class="form-subtitle">Informasi data diri Anda</div>
                            </div>
                        </div>
                        
                        <div class="data-group">
                            <h3>Informasi Pribadi</h3>
                            <div class="data-item">
                                <div class="data-label">Nama Lengkap</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">NIS</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['nis']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Kelas</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['kelas']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Jurusan</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['jurusan']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Tanggal Lahir</div>
                                <div class="data-value"><?php echo date('d-m-Y', strtotime($siswa['tanggal_lahir'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="data-group">
                            <h3>Kontak & Alamat</h3>
                            <div class="data-item">
                                <div class="data-label">Alamat Lengkap</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['alamat']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Email</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['email']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Nomor HP</div>
                                <div class="data-value"><?php echo htmlspecialchars($siswa['no_hp']); ?></div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button class="btn btn-outline" onclick="printData()">
                                <i class="fas fa-print"></i> Cetak Data
                            </button>
                            <a href="../dashboard_siswa.php" class="btn btn-primary">
                                <i class="fas fa-home"></i> Kembali ke Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Content: PKL -->
            <div id="tab-pkl" class="tab-content">
                <div class="profile-container">
                    <!-- Status PKL -->
                    <div class="data-display">
                        <div class="form-header">
                            <div class="form-icon" style="background-color: var(--success);">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <div>
                                <div class="form-title">Status PKL</div>
                                <div class="form-subtitle">Informasi Praktik Kerja Lapangan Anda</div>
                            </div>
                        </div>
                        
                        <?php if ($pkl): ?>
                        <div class="data-group">
                            <h3>Informasi PKL</h3>
                            <div class="data-item">
                                <div class="data-label">Status PKL</div>
                                <div class="data-value">
                                    <span style="color: var(--success); font-weight: 600;"><?php echo ucfirst($pkl['status']); ?></span>
                                </div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Perusahaan</div>
                                <div class="data-value"><?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Tanggal Mulai</div>
                                <div class="data-value"><?php echo date('d-m-Y', strtotime($pkl['tanggal_mulai'])); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Tanggal Selesai</div>
                                <div class="data-value"><?php echo date('d-m-Y', strtotime($pkl['tanggal_selesai'])); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Durasi</div>
                                <div class="data-value">
                                    <?php 
                                    $tgl_mulai = new DateTime($pkl['tanggal_mulai']);
                                    $tgl_selesai = new DateTime($pkl['tanggal_selesai']);
                                    $interval = $tgl_mulai->diff($tgl_selesai);
                                    echo $interval->m . ' bulan ' . $interval->d . ' hari';
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="data_pkl.php" class="btn btn-outline">
                                <i class="fas fa-info-circle"></i> Detail PKL
                            </a>
                            <a href="laporan_pkl.php" class="btn btn-primary">
                                <i class="fas fa-file-alt"></i> Lihat Laporan
                            </a>
                        </div>
                        <?php elseif ($pengajuan): ?>
                        <div class="data-group">
                            <h3>Status Pengajuan PKL</h3>
                            <div class="data-item">
                                <div class="data-label">Status Pengajuan</div>
                                <div class="data-value">
                                    <?php 
                                    $status_class = '';
                                    $status_text = ucfirst($pengajuan['status_pengajuan']);
                                    if ($pengajuan['status_pengajuan'] == 'pending') {
                                        $status_class = 'status-pending';
                                        $status_text = 'Menunggu Persetujuan';
                                    } elseif ($pengajuan['status_pengajuan'] == 'diterima') {
                                        $status_class = 'status-diterima';
                                        $status_text = 'Diterima';
                                    } else {
                                        $status_class = 'status-ditolak';
                                        $status_text = 'Ditolak';
                                    }
                                    ?>
                                    <span style="padding: 4px 12px; border-radius: 20px; background-color: <?php 
                                        echo $status_class == 'status-pending' ? 'rgba(255, 193, 7, 0.2)' : 
                                               ($status_class == 'status-diterima' ? 'rgba(40, 167, 69, 0.2)' : 
                                               'rgba(220, 53, 69, 0.2)'); 
                                    ?>; color: <?php 
                                        echo $status_class == 'status-pending' ? '#856404' : 
                                               ($status_class == 'status-diterima' ? '#155724' : 
                                               '#721c24'); 
                                    ?>; font-weight: 600;">
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Perusahaan</div>
                                <div class="data-value"><?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Bidang Usaha</div>
                                <div class="data-value"><?php echo htmlspecialchars($pengajuan['bidang_usaha']); ?></div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Tanggal Pengajuan</div>
                                <div class="data-value"><?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></div>
                            </div>
                            <?php if ($pengajuan['status_pengajuan'] == 'ditolak'): ?>
                            <div class="data-item">
                                <div class="data-label">Catatan</div>
                                <div class="data-value" style="color: var(--danger);">
                                    Pengajuan Anda ditolak. Silakan ajukan ulang dengan data yang lebih lengkap.
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="action-buttons">
                            <?php if ($pengajuan['status_pengajuan'] == 'ditolak'): ?>
                            <a href="pengajuan_pkl.php" class="btn btn-warning">
                                <i class="fas fa-redo"></i> Ajukan Ulang PKL
                            </a>
                            <?php endif; ?>
                            <a href="../dashboard_siswa.php" class="btn btn-outline">
                                <i class="fas fa-home"></i> Kembali ke Dashboard
                            </a>
                        </div>
                        <?php else: ?>
                        <div style="text-align: center; padding: 40px 20px;">
                            <i class="fas fa-briefcase fa-3x" style="color: var(--gray); margin-bottom: 20px;"></i>
                            <h3 style="margin-bottom: 10px;">Belum Ada PKL</h3>
                            <p style="color: var(--gray); margin-bottom: 20px;">
                                Anda belum memiliki kegiatan PKL. Ajukan PKL untuk memulai.
                            </p>
                            <div class="action-buttons" style="justify-content: center;">
                                <a href="pengajuan_pkl.php" class="btn btn-primary">
                                    <i class="fas fa-file-upload"></i> Ajukan PKL
                                </a>
                                <a href="../dashboard_siswa.php" class="btn btn-outline">
                                    <i class="fas fa-home"></i> Kembali ke Dashboard
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Informasi Penting -->
                    <div class="data-display">
                        <div class="form-header">
                            <div class="form-icon" style="background-color: var(--info);">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div>
                                <div class="form-title">Informasi Penting</div>
                                <div class="form-subtitle">Panduan dan kontak bantuan</div>
                            </div>
                        </div>
                        
                        <div class="data-group">
                            <h3><i class="fas fa-phone-alt"></i> Kontak Bantuan</h3>
                            <div class="data-item">
                                <div class="data-label">Admin PKL</div>
                                <div class="data-value">admin@pkl.sch.id</div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Telepon</div>
                                <div class="data-value">(021) 1234-5678</div>
                            </div>
                        </div>
                        
                        <div class="data-group">
                            <h3><i class="fas fa-calendar-alt"></i> Jadwal Penting</h3>
                            <div class="data-item">
                                <div class="data-label">Pendaftaran PKL</div>
                                <div class="data-value">Januari - Februari</div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Pelaksanaan PKL</div>
                                <div class="data-value">Maret - Agustus</div>
                            </div>
                            <div class="data-item">
                                <div class="data-label">Pengumpulan Laporan</div>
                                <div class="data-value">September</div>
                            </div>
                        </div>
                        
                        <div class="data-group">
                            <h3><i class="fas fa-exclamation-triangle"></i> Catatan</h3>
                            <div class="data-item">
                                <div class="data-value" style="color: var(--gray);">
                                    Jika ada kesalahan data pribadi, segera hubungi administrator sekolah untuk perbaikan. 
                                    Data yang akurat penting untuk kelancaran proses administrasi PKL.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab Navigation
        function bukaTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab-btn');
            tabButtons.forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.currentTarget.classList.add('active');
        }
        
        // Print Data Function
        function printData() {
            const printContent = `
                <html>
                <head>
                    <title>Data Profil Siswa - <?php echo htmlspecialchars($siswa['nama_siswa']); ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1 { color: #333; border-bottom: 2px solid #4361ee; padding-bottom: 10px; }
                        .data-group { margin-bottom: 20px; }
                        .data-item { display: flex; margin-bottom: 10px; }
                        .data-label { flex: 0 0 150px; font-weight: bold; color: #666; }
                        .data-value { flex: 1; }
                        .header { text-align: center; margin-bottom: 30px; }
                        .logo { font-size: 24px; font-weight: bold; color: #4361ee; margin-bottom: 10px; }
                        @media print { 
                            .no-print { display: none; }
                            body { margin: 0; padding: 10px; }
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div class="logo">SISTEM PKL SEKOLAH</div>
                        <h1>Data Profil Siswa</h1>
                        <p>Dicetak pada: ${new Date().toLocaleDateString('id-ID')}</p>
                    </div>
                    
                    <div class="data-group">
                        <h2>Informasi Pribadi</h2>
                        <div class="data-item">
                            <div class="data-label">Nama Lengkap:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">NIS:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['nis']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Kelas:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['kelas']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Jurusan:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['jurusan']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Tanggal Lahir:</div>
                            <div class="data-value"><?php echo date('d-m-Y', strtotime($siswa['tanggal_lahir'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="data-group">
                        <h2>Kontak & Alamat</h2>
                        <div class="data-item">
                            <div class="data-label">Alamat:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['alamat']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Email:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['email']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Nomor HP:</div>
                            <div class="data-value"><?php echo htmlspecialchars($siswa['no_hp']); ?></div>
                        </div>
                    </div>
                    
                    <?php if ($pkl): ?>
                    <div class="data-group">
                        <h2>Informasi PKL</h2>
                        <div class="data-item">
                            <div class="data-label">Status PKL:</div>
                            <div class="data-value"><?php echo ucfirst($pkl['status']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Perusahaan:</div>
                            <div class="data-value"><?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Tanggal Mulai:</div>
                            <div class="data-value"><?php echo date('d-m-Y', strtotime($pkl['tanggal_mulai'])); ?></div>
                        </div>
                        <div class="data-item">
                            <div class="data-label">Tanggal Selesai:</div>
                            <div class="data-value"><?php echo date('d-m-Y', strtotime($pkl['tanggal_selesai'])); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="no-print" style="margin-top: 30px; text-align: center; font-style: italic; color: #666;">
                        <p>Dokumen ini dicetak dari Sistem PKL Sekolah</p>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(printContent);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 500);
        }
    </script>
</body>
</html>