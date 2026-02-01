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

// Fungsi untuk menghitung jumlah data
function countData($conn, $table) {
    $query = "SELECT COUNT(*) as total FROM $table";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// Fungsi untuk menghitung PKL berjalan
function countPKLBerjalan($conn) {
    $query = "SELECT COUNT(*) as total FROM pkl WHERE status = 'berjalan'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// Fungsi untuk menghitung pengajuan pending
function countPengajuanPending($conn) {
    $query = "SELECT COUNT(*) as total FROM pengajuan_pkl WHERE status_pengajuan = 'pending'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// Fungsi untuk menghitung laporan pending
function countLaporanPending($conn) {
    $query = "SELECT COUNT(*) as total FROM laporan_pkl WHERE status_laporan = 'proses'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// Fungsi untuk menghitung sertifikat pending
function countSertifikatPending($conn) {
    $query = "SELECT COUNT(*) as total FROM sertifikat_pkl WHERE status_verifikasi = 'pending'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    return $data['total'];
}

// Ambil data dari database
$totalPKLBerjalan = countPKLBerjalan($conn);
$totalGuru = countData($conn, "guru_pembimbing");
$totalPerusahaan = countData($conn, "perusahaan");
$totalPengajuanPending = countPengajuanPending($conn);
$totalSiswa = countData($conn, "siswa");
$totalLaporanPending = countLaporanPending($conn);
$totalSertifikatPending = countSertifikatPending($conn);

// Ambil data siswa
$querySiswa = "SELECT * FROM siswa ORDER BY nama_siswa";
$resultSiswa = mysqli_query($conn, $querySiswa);

// Ambil data PKL dengan join table
$queryPKL = "SELECT p.*, s.nama_siswa, g.nama_guru, pr.nama_perusahaan 
             FROM pkl p
             LEFT JOIN siswa s ON p.id_siswa = s.id_siswa
             LEFT JOIN guru_pembimbing g ON p.id_guru = g.id_guru
             LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
             ORDER BY p.tanggal_mulai DESC";
$resultPKL = mysqli_query($conn, $queryPKL);

// Ambil data guru pembimbing
$queryGuru = "SELECT * FROM guru_pembimbing ORDER BY nama_guru";
$resultGuru = mysqli_query($conn, $queryGuru);

// Ambil data perusahaan
$queryPerusahaan = "SELECT * FROM perusahaan ORDER BY nama_perusahaan";
$resultPerusahaan = mysqli_query($conn, $queryPerusahaan);

// Ambil data pengajuan PKL dengan join table
$queryPengajuan = "SELECT pp.*, s.nama_siswa, s.nis 
                   FROM pengajuan_pkl pp
                   LEFT JOIN siswa s ON pp.id_siswa = s.id_siswa
                   ORDER BY pp.tanggal_pengajuan DESC";
$resultPengajuan = mysqli_query($conn, $queryPengajuan);

// Ambil data laporan PKL dengan join table
$queryLaporan = "SELECT l.*, s.nama_siswa, s.nis, p.nama_perusahaan 
                FROM laporan_pkl l
                LEFT JOIN pkl pk ON l.id_pkl = pk.id_pkl
                LEFT JOIN siswa s ON pk.id_siswa = s.id_siswa
                LEFT JOIN perusahaan p ON pk.id_perusahaan = p.id_perusahaan
                WHERE l.status_laporan = 'proses'
                ORDER BY l.tanggal_upload DESC";
$resultLaporan = mysqli_query($conn, $queryLaporan);

// Ambil data sertifikat PKL dengan join table
$querySertifikat = "SELECT sp.*, s.nama_siswa, s.nis, p.nama_perusahaan 
                   FROM sertifikat_pkl sp
                   LEFT JOIN pkl pk ON sp.id_pkl = pk.id_pkl
                   LEFT JOIN siswa s ON pk.id_siswa = s.id_siswa
                   LEFT JOIN perusahaan p ON pk.id_perusahaan = p.id_perusahaan
                   WHERE sp.status_verifikasi = 'pending'
                   ORDER BY sp.tanggal_upload DESC";
$resultSertifikat = mysqli_query($conn, $querySertifikat);

// Tutup koneksi
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Manajemen Data PKL</title>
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

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            transition: transform 0.3s;
            cursor: pointer;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-size: 24px;
            color: white;
        }

        .card-info h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .card-info p {
            color: var(--gray);
            font-size: 14px;
        }

        /* Table Container */
        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-header h3 {
            font-size: 20px;
            color: var(--dark);
        }

        .table-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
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

        .btn-warning {
            background-color: var(--warning);
            color: white;
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-info {
            background-color: var(--info);
            color: white;
        }

        .btn-info:hover {
            background-color: #5a0a8a;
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

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background-color: var(--light-gray);
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--light-gray);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        tr:hover {
            background-color: #f9f9f9;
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

        .status-diterima {
            background-color: rgba(40, 167, 69, 0.2);
            color: #155724;
        }

        .status-ditolak {
            background-color: rgba(220, 53, 69, 0.2);
            color: #721c24;
        }

        .status-proses {
            background-color: rgba(108, 117, 125, 0.2);
            color: #343a40;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }

        .edit-btn {
            background-color: rgba(76, 201, 240, 0.2);
            color: var(--success);
        }

        .delete-btn {
            background-color: rgba(247, 37, 133, 0.2);
            color: var(--danger);
        }

        .view-btn {
            background-color: rgba(114, 9, 183, 0.2);
            color: var(--info);
        }

        .approve-btn {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .reject-btn {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        .edit-btn:hover {
            background-color: var(--success);
            color: white;
        }

        .delete-btn:hover {
            background-color: var(--danger);
            color: white;
        }

        .view-btn:hover {
            background-color: var(--info);
            color: white;
        }

        .approve-btn:hover {
            background-color: #28a745;
            color: white;
        }

        .reject-btn:hover {
            background-color: #dc3545;
            color: white;
        }

        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--light-gray);
            margin-bottom: 20px;
            overflow-x: auto;
            white-space: nowrap;
        }

        .tab {
            padding: 15px 25px;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            flex-shrink: 0;
        }

        .tab.active {
            color: var(--primary);
            border-bottom: 3px solid var(--primary);
        }

        .tab:hover:not(.active) {
            background-color: var(--light-gray);
        }

        /* Badge */
        .badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-notification {
            background-color: var(--warning);
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 11px;
            margin-left: 5px;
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
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }

            .table-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .table-actions {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <i class="fas fa-chart-line"></i>
                <h2>Admin PKL</h2>
            </div>

            <div class="menu-item active" data-tab="dashboard">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            
            <div class="menu-item" data-tab="siswa">
                <i class="fas fa-user-graduate"></i>
                <span>Data Siswa</span>
            </div>
            
            <div class="menu-item" data-tab="pkl">
                <i class="fas fa-briefcase"></i>
                <span>Data PKL</span>
            </div>
            
            <div class="menu-item" data-tab="guru">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Guru Pembimbing</span>
            </div>
            
            <div class="menu-item" data-tab="perusahaan">
                <i class="fas fa-building"></i>
                <span>Perusahaan</span>
            </div>
            
            <div class="menu-item" data-tab="pengajuan">
                <i class="fas fa-file-alt"></i>
                <span>Pengajuan PKL</span>
                <?php if ($totalPengajuanPending > 0): ?>
                <span class="badge-notification"><?php echo $totalPengajuanPending; ?></span>
                <?php endif; ?>
            </div>
            
            <div class="menu-item" data-tab="laporan">
                <i class="fas fa-file-pdf"></i>
                <span>Verifikasi Laporan</span>
                <?php if ($totalLaporanPending > 0): ?>
                <span class="badge-notification"><?php echo $totalLaporanPending; ?></span>
                <?php endif; ?>
            </div>
            
            <div class="menu-item" data-tab="sertifikat">
                <i class="fas fa-certificate"></i>
                <span>Verifikasi Sertifikat</span>
                <?php if ($totalSertifikatPending > 0): ?>
                <span class="badge-notification"><?php echo $totalSertifikatPending; ?></span>
                <?php endif; ?>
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
                    <h1>Dashboard Admin PKL</h1>
                    <p>Manajemen Data Praktek Kerja Lapangan</p>
                </div>
                
                <div class="user-info">
                    <div>
                        <h4><?php echo htmlspecialchars($_SESSION['nama']); ?></h4>
                        <p>Administrator</p>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['nama']); ?>&background=4361ee&color=fff&bold=true" alt="Admin">
                </div>
            </header>

            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card" onclick="showTable('pkl')">
                    <div class="card-icon" style="background-color: var(--primary);">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalPKLBerjalan; ?></h3>
                        <p>Total PKL Berjalan</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('siswa')">
                    <div class="card-icon" style="background-color: var(--info);">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalSiswa; ?></h3>
                        <p>Total Siswa</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('guru')">
                    <div class="card-icon" style="background-color: var(--success);">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalGuru; ?></h3>
                        <p>Guru Pembimbing</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('perusahaan')">
                    <div class="card-icon" style="background-color: var(--warning);">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalPerusahaan; ?></h3>
                        <p>Perusahaan Mitra</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('pengajuan')">
                    <div class="card-icon" style="background-color: var(--secondary);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalPengajuanPending; ?></h3>
                        <p>Pengajuan Pending</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('laporan')">
                    <div class="card-icon" style="background-color: #ff6b6b;">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalLaporanPending; ?></h3>
                        <p>Laporan Pending</p>
                    </div>
                </div>
                
                <div class="card" onclick="showTable('sertifikat')">
                    <div class="card-icon" style="background-color: #ff9e6d;">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $totalSertifikatPending; ?></h3>
                        <p>Sertifikat Pending</p>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="tabs">
                <div class="tab" data-tab="siswa">Data Siswa</div>
                <div class="tab" data-tab="pkl">Data PKL</div>
                <div class="tab" data-tab="guru">Guru Pembimbing</div>
                <div class="tab" data-tab="perusahaan">Perusahaan</div>
                <div class="tab" data-tab="pengajuan">Pengajuan PKL</div>
                <div class="tab" data-tab="laporan">Verifikasi Laporan</div>
                <div class="tab" data-tab="sertifikat">Verifikasi Sertifikat</div>
            </div>

            <!-- Data Siswa Table -->
            <div class="table-container" id="siswa-table">
                <div class="table-header">
                    <h3>Data Siswa</h3>
                    <div class="table-actions">
                        <a href="page_admin/tambah_siswa.php" class="btn btn-info">
                            <i class="fas fa-plus"></i> Tambah Siswa
                        </a>
                        <button class="btn btn-outline" onclick="filterTable('siswa')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('siswa')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Jurusan</th>
                            <th>No. HP</th>
                            <th>Email</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultSiswa) > 0): ?>
                            <?php mysqli_data_seek($resultSiswa, 0); ?>
                            <?php while ($siswa = mysqli_fetch_assoc($resultSiswa)): ?>
                                <tr>
                                    <td>SIS<?php echo str_pad($siswa['id_siswa'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['nis']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['nama_siswa']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['kelas']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['jurusan']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['no_hp']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['email']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewDetail('siswa', <?php echo $siswa['id_siswa']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn edit-btn" onclick="editData('siswa', <?php echo $siswa['id_siswa']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="deleteData('siswa', <?php echo $siswa['id_siswa']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">Tidak ada data siswa</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Data PKL Table -->
            <div class="table-container" id="pkl-table" style="display: none;">
                <div class="table-header">
                    <h3>Data PKL</h3>
                    <div class="table-actions">
                        <a href="page_admin/tambah_pkl.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Data
                        </a>
                        <button class="btn btn-outline" onclick="filterTable('pkl')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('pkl')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID PKL</th>
                            <th>Siswa</th>
                            <th>Guru Pembimbing</th>
                            <th>Perusahaan</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultPKL) > 0): ?>
                            <?php mysqli_data_seek($resultPKL, 0); ?>
                            <?php while ($pkl = mysqli_fetch_assoc($resultPKL)): ?>
                                <tr>
                                    <td>PKL<?php echo str_pad($pkl['id_pkl'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($pkl['nama_siswa'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($pkl['nama_guru'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($pkl['nama_perusahaan'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($pkl['tanggal_mulai'])); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($pkl['tanggal_selesai'])); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $pkl['status']; ?>">
                                            <?php echo $pkl['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewDetail('pkl', <?php echo $pkl['id_pkl']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn edit-btn" onclick="editData('pkl', <?php echo $pkl['id_pkl']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="deleteData('pkl', <?php echo $pkl['id_pkl']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">Tidak ada data PKL</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Guru Pembimbing Table -->
            <div class="table-container" id="guru-table" style="display: none;">
                <div class="table-header">
                    <h3>Data Guru Pembimbing</h3>
                    <div class="table-actions">
                        <a href="page_admin/tambah_guru.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Guru
                        </a>
                        <button class="btn btn-outline" onclick="filterTable('guru')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('guru')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID Guru</th>
                            <th>NIP</th>
                            <th>Nama Guru</th>
                            <th>Mata Pelajaran</th>
                            <th>No. HP</th>
                            <th>Email</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultGuru) > 0): ?>
                            <?php mysqli_data_seek($resultGuru, 0); ?>
                            <?php while ($guru = mysqli_fetch_assoc($resultGuru)): ?>
                                <tr>
                                    <td>GUR<?php echo str_pad($guru['id_guru'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($guru['nip']); ?></td>
                                    <td><?php echo htmlspecialchars($guru['nama_guru']); ?></td>
                                    <td><?php echo htmlspecialchars($guru['mata_pelajaran']); ?></td>
                                    <td><?php echo htmlspecialchars($guru['no_hp']); ?></td>
                                    <td><?php echo htmlspecialchars($guru['email']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewDetail('guru', <?php echo $guru['id_guru']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn edit-btn" onclick="editData('guru', <?php echo $guru['id_guru']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="deleteData('guru', <?php echo $guru['id_guru']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Tidak ada data guru</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Perusahaan Table -->
            <div class="table-container" id="perusahaan-table" style="display: none;">
                <div class="table-header">
                    <h3>Data Perusahaan</h3>
                    <div class="table-actions">
                        <a href="page_admin/tambah_perusahaan.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Perusahaan
                        </a>
                        <button class="btn btn-outline" onclick="filterTable('perusahaan')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('perusahaan')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID Perusahaan</th>
                            <th>Nama Perusahaan</th>
                            <th>Alamat</th>
                            <th>Bidang Usaha</th>
                            <th>Pembimbing Industri</th>
                            <th>No. HP</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultPerusahaan) > 0): ?>
                            <?php mysqli_data_seek($resultPerusahaan, 0); ?>
                            <?php while ($perusahaan = mysqli_fetch_assoc($resultPerusahaan)): ?>
                                <tr>
                                    <td>PER<?php echo str_pad($perusahaan['id_perusahaan'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($perusahaan['nama_perusahaan']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($perusahaan['alamat_perusahaan'], 0, 50)); ?>...</td>
                                    <td><?php echo htmlspecialchars($perusahaan['bidang_usaha']); ?></td>
                                    <td><?php echo htmlspecialchars($perusahaan['pembimbing_industri']); ?></td>
                                    <td><?php echo htmlspecialchars($perusahaan['no_hp_industri']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewDetail('perusahaan', <?php echo $perusahaan['id_perusahaan']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn edit-btn" onclick="editData('perusahaan', <?php echo $perusahaan['id_perusahaan']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="deleteData('perusahaan', <?php echo $perusahaan['id_perusahaan']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Tidak ada data perusahaan</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pengajuan PKL Table -->
            <div class="table-container" id="pengajuan-table" style="display: none;">
                <div class="table-header">
                    <h3>Data Pengajuan PKL</h3>
                    <div class="table-actions">
                        <button class="btn btn-outline" onclick="filterTable('pengajuan')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('pengajuan')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID Pengajuan</th>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Nama Perusahaan</th>
                            <th>Alamat Perusahaan</th>
                            <th>Bidang Usaha</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultPengajuan) > 0): ?>
                            <?php mysqli_data_seek($resultPengajuan, 0); ?>
                            <?php while ($pengajuan = mysqli_fetch_assoc($resultPengajuan)): ?>
                                <tr>
                                    <td>PEN<?php echo str_pad($pengajuan['id_pengajuan'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($pengajuan['nama_siswa']); ?></td>
                                    <td><?php echo htmlspecialchars($pengajuan['nis']); ?></td>
                                    <td><?php echo htmlspecialchars($pengajuan['nama_perusahaan']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($pengajuan['alamat_perusahaan'], 0, 50)); ?>...</td>
                                    <td><?php echo htmlspecialchars($pengajuan['bidang_usaha']); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $pengajuan['status_pengajuan']; ?>">
                                            <?php 
                                            $status_text = ucfirst($pengajuan['status_pengajuan']);
                                            if ($pengajuan['status_pengajuan'] == 'pending') $status_text = 'Menunggu';
                                            echo $status_text; 
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewDetail('pengajuan', <?php echo $pengajuan['id_pengajuan']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($pengajuan['status_pengajuan'] == 'pending'): ?>
                                                <button class="action-btn approve-btn" onclick="approvePengajuan(<?php echo $pengajuan['id_pengajuan']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="action-btn reject-btn" onclick="rejectPengajuan(<?php echo $pengajuan['id_pengajuan']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center;">Tidak ada data pengajuan</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Verifikasi Laporan Table -->
            <div class="table-container" id="laporan-table" style="display: none;">
                <div class="table-header">
                    <h3>Verifikasi Laporan PKL</h3>
                    <div class="table-actions">
                        <button class="btn btn-outline" onclick="filterTable('laporan')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('laporan')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID Laporan</th>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Perusahaan</th>
                            <th>Judul Laporan</th>
                            <th>Tanggal Upload</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultLaporan) > 0): ?>
                            <?php mysqli_data_seek($resultLaporan, 0); ?>
                            <?php while ($laporan = mysqli_fetch_assoc($resultLaporan)): ?>
                                <tr>
                                    <td>LAP<?php echo str_pad($laporan['id_laporan'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['nama_siswa']); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['nis']); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['nama_perusahaan']); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['judul_laporan']); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($laporan['tanggal_upload'])); ?></td>
                                    <td>
                                        <span class="status status-proses">
                                            <?php 
                                            $status_text = 'Proses Verifikasi';
                                            echo $status_text; 
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewLaporan(<?php echo $laporan['id_laporan']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn approve-btn" onclick="approveLaporan(<?php echo $laporan['id_laporan']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="action-btn reject-btn" onclick="rejectLaporan(<?php echo $laporan['id_laporan']; ?>)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">Tidak ada laporan yang perlu diverifikasi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Verifikasi Sertifikat Table -->
            <div class="table-container" id="sertifikat-table" style="display: none;">
                <div class="table-header">
                    <h3>Verifikasi Sertifikat PKL</h3>
                    <div class="table-actions">
                        <button class="btn btn-outline" onclick="filterTable('sertifikat')">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button class="btn btn-outline" onclick="exportData('sertifikat')">
                            <i class="fas fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID Sertifikat</th>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Perusahaan</th>
                            <th>Nama Sertifikat</th>
                            <th>Tanggal Upload</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultSertifikat) > 0): ?>
                            <?php mysqli_data_seek($resultSertifikat, 0); ?>
                            <?php while ($sertifikat = mysqli_fetch_assoc($resultSertifikat)): ?>
                                <tr>
                                    <td>SER<?php echo str_pad($sertifikat['id_sertifikat'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($sertifikat['nama_siswa']); ?></td>
                                    <td><?php echo htmlspecialchars($sertifikat['nis']); ?></td>
                                    <td><?php echo htmlspecialchars($sertifikat['nama_perusahaan']); ?></td>
                                    <td><?php echo htmlspecialchars($sertifikat['nama_sertifikat']); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($sertifikat['tanggal_upload'])); ?></td>
                                    <td>
                                        <span class="status status-pending">
                                            Menunggu Verifikasi
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewSertifikat(<?php echo $sertifikat['id_sertifikat']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn approve-btn" onclick="approveSertifikat(<?php echo $sertifikat['id_sertifikat']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="action-btn reject-btn" onclick="rejectSertifikat(<?php echo $sertifikat['id_sertifikat']; ?>)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">Tidak ada sertifikat yang perlu diverifikasi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Tab navigation functionality
        document.querySelectorAll('.tab, .menu-item').forEach(item => {
            item.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Handle menu items
                if (this.classList.contains('menu-item')) {
                    // Update active menu item
                    document.querySelectorAll('.menu-item').forEach(menuItem => {
                        menuItem.classList.remove('active');
                    });
                    this.classList.add('active');
                    
                    // If clicked on dashboard menu, show dashboard
                    if (tabId === 'dashboard') {
                        document.querySelector('.header-title h1').textContent = 'Dashboard Admin PKL';
                        document.querySelector('.header-title p').textContent = 'Manajemen Data Praktek Kerja Lapangan';
                        document.querySelectorAll('.table-container').forEach(table => {
                            table.style.display = 'none';
                        });
                        document.querySelectorAll('.tab').forEach(tab => {
                            tab.classList.remove('active');
                        });
                        return;
                    }
                    
                    // Handle other menu items
                    if (tabId !== 'dashboard') {
                        showTable(tabId);
                    }
                }
                
                // Handle tabs
                if (tabId) {
                    showTable(tabId);
                }
            });
        });

        // Function to show specific table
        function showTable(tableId) {
            // Update active tab
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
                if (tab.getAttribute('data-tab') === tableId) {
                    tab.classList.add('active');
                }
            });
            
            // Update header title based on tab
            let title = '';
            let subtitle = '';
            
            switch(tableId) {
                case 'siswa':
                    title = 'Data Siswa';
                    subtitle = 'Kelola data siswa peserta PKL';
                    break;
                case 'pkl':
                    title = 'Data PKL';
                    subtitle = 'Kelola data Praktek Kerja Lapangan';
                    break;
                case 'guru':
                    title = 'Data Guru Pembimbing';
                    subtitle = 'Kelola data guru pembimbing PKL';
                    break;
                case 'perusahaan':
                    title = 'Data Perusahaan';
                    subtitle = 'Kelola data perusahaan mitra PKL';
                    break;
                case 'pengajuan':
                    title = 'Data Pengajuan PKL';
                    subtitle = 'Kelola pengajuan PKL siswa';
                    break;
                case 'laporan':
                    title = 'Verifikasi Laporan PKL';
                    subtitle = 'Verifikasi laporan PKL yang diupload siswa';
                    break;
                case 'sertifikat':
                    title = 'Verifikasi Sertifikat PKL';
                    subtitle = 'Verifikasi sertifikat PKL yang diupload siswa';
                    break;
            }
            
            document.querySelector('.header-title h1').textContent = title;
            document.querySelector('.header-title p').textContent = subtitle;
            
            // Show the corresponding table
            document.querySelectorAll('.table-container').forEach(table => {
                table.style.display = 'none';
            });
            
            const tableElement = document.getElementById(tableId + '-table');
            if (tableElement) {
                tableElement.style.display = 'block';
            }
        }

        // Function definitions for actions
        function viewDetail(type, id) {
            window.location.href = `page_admin/detail_${type}.php?id=${id}`;
        }

        function editData(type, id) {
            if (confirm('Apakah Anda ingin mengedit data ini?')) {
                window.location.href = `page_admin/edit_${type}.php?id=${id}`;
            }
        }

        function deleteData(type, id) {
            if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                window.location.href = `page_admin/hapus_${type}.php?id=${id}`;
            }
        }

        function approvePengajuan(id) {
            if (confirm('Apakah Anda yakin ingin menyetujui pengajuan ini?')) {
                window.location.href = `page_admin/approve_pengajuan.php?id=${id}`;
            }
        }

        function rejectPengajuan(id) {
            const reason = prompt('Masukkan alasan penolakan:');
            if (reason !== null && reason.trim() !== '') {
                window.location.href = `page_admin/reject_pengajuan.php?id=${id}&reason=${encodeURIComponent(reason)}`;
            }
        }

        function viewLaporan(id) {
            window.location.href = `page_admin/detail_laporan.php?id=${id}`;
        }

        function approveLaporan(id) {
            if (confirm('Apakah Anda yakin ingin menyetujui laporan ini?')) {
                window.location.href = `page_admin/approve_laporan.php?id=${id}`;
            }
        }

        function rejectLaporan(id) {
            const reason = prompt('Masukkan alasan penolakan:');
            if (reason !== null && reason.trim() !== '') {
                window.location.href = `page_admin/reject_laporan.php?id=${id}&reason=${encodeURIComponent(reason)}`;
            }
        }

        function viewSertifikat(id) {
            window.location.href = `page_admin/detail_sertifikat.php?id=${id}`;
        }

        function approveSertifikat(id) {
            if (confirm('Apakah Anda yakin ingin menyetujui sertifikat ini?')) {
                window.location.href = `page_admin/approve_sertifikat.php?id=${id}`;
            }
        }

        function rejectSertifikat(id) {
            const reason = prompt('Masukkan alasan penolakan:');
            if (reason !== null && reason.trim() !== '') {
                window.location.href = `page_admin/reject_sertifikat.php?id=${id}&reason=${encodeURIComponent(reason)}`;
            }
        }

        function filterTable(type) {
            alert('Fitur filter untuk ' + type + ' akan ditampilkan di sini.');
        }

        function exportData(type) {
            alert('Mengekspor data ' + type + '...');
            // Implementasi ekspor ke Excel/CSV
        }

        // Auto refresh for verification tables
        setInterval(() => {
            const currentTable = document.querySelector('.table-container[style="display: block;"]');
            if (currentTable && (currentTable.id.includes('laporan') || currentTable.id.includes('sertifikat') || currentTable.id.includes('pengajuan'))) {
                location.reload();
            }
        }, 30000); // Refresh setiap 30 detik untuk tabel verifikasi
    </script>
</body>
</html>