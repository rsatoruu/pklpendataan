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
    header("Location: ../dashboard_siswa.php");
    exit();
}

$pkl = mysqli_fetch_assoc($resultPKL);
$id_pkl = $pkl['id_pkl'];

// Proses form tambah kegiatan harian
$pesan_sukses = '';
$pesan_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kegiatan'])) {
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jam_mulai = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);
    $uraian_kegiatan = mysqli_real_escape_string($conn, $_POST['uraian_kegiatan']);
    $hasil_pencapaian = mysqli_real_escape_string($conn, $_POST['hasil_pencapaian']);
    $kendala = mysqli_real_escape_string($conn, $_POST['kendala']);
    $solusi = mysqli_real_escape_string($conn, $_POST['solusi']);
    
    // Konversi tanggal ke hari
    $hari_indonesia = array(
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    );
    $timestamp = strtotime($tanggal);
    $hari_inggris = date('l', $timestamp);
    $hari = $hari_indonesia[$hari_inggris];
    
    // Cek apakah sudah ada kegiatan untuk tanggal ini
    $queryCek = "SELECT id_kegiatan FROM kegiatan_harian WHERE id_pkl = $id_pkl AND tanggal = '$tanggal'";
    $resultCek = mysqli_query($conn, $queryCek);
    
    if (mysqli_num_rows($resultCek) > 0) {
        $pesan_error = "Anda sudah mengisi kegiatan untuk tanggal $tanggal.";
    } else {
        // Insert data kegiatan (tanpa status_verifikasi)
        $queryInsert = "INSERT INTO kegiatan_harian (id_pkl, tanggal, hari, jam_mulai, jam_selesai, uraian_kegiatan, hasil_pencapaian, kendala, solusi) 
                        VALUES ($id_pkl, '$tanggal', '$hari', '$jam_mulai', '$jam_selesai', '$uraian_kegiatan', '$hasil_pencapaian', '$kendala', '$solusi')";
        
        if (mysqli_query($conn, $queryInsert)) {
            $pesan_sukses = "Kegiatan harian berhasil ditambahkan!";
        } else {
            $pesan_error = "Gagal menambahkan kegiatan: " . mysqli_error($conn);
        }
    }
}

// Proses form edit kegiatan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_kegiatan'])) {
    $id_kegiatan = mysqli_real_escape_string($conn, $_POST['id_kegiatan']);
    $jam_mulai = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);
    $uraian_kegiatan = mysqli_real_escape_string($conn, $_POST['uraian_kegiatan']);
    $hasil_pencapaian = mysqli_real_escape_string($conn, $_POST['hasil_pencapaian']);
    $kendala = mysqli_real_escape_string($conn, $_POST['kendala']);
    $solusi = mysqli_real_escape_string($conn, $_POST['solusi']);
    
    $queryUpdate = "UPDATE kegiatan_harian SET 
                    jam_mulai = '$jam_mulai',
                    jam_selesai = '$jam_selesai',
                    uraian_kegiatan = '$uraian_kegiatan',
                    hasil_pencapaian = '$hasil_pencapaian',
                    kendala = '$kendala',
                    solusi = '$solusi'
                    WHERE id_kegiatan = $id_kegiatan AND id_pkl = $id_pkl";
    
    if (mysqli_query($conn, $queryUpdate)) {
        $pesan_sukses = "Kegiatan berhasil diperbarui!";
    } else {
        $pesan_error = "Gagal memperbarui kegiatan: " . mysqli_error($conn);
    }
}

// Proses hapus kegiatan
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id_kegiatan = $_GET['hapus'];
    
    $queryDelete = "DELETE FROM kegiatan_harian WHERE id_kegiatan = $id_kegiatan AND id_pkl = $id_pkl";
    
    if (mysqli_query($conn, $queryDelete)) {
        $pesan_sukses = "Kegiatan berhasil dihapus!";
    } else {
        $pesan_error = "Gagal menghapus kegiatan: " . mysqli_error($conn);
    }
}

// Ambil data kegiatan harian
$queryKegiatan = "SELECT * FROM kegiatan_harian 
                  WHERE id_pkl = $id_pkl 
                  ORDER BY tanggal DESC, jam_mulai DESC";
$resultKegiatan = mysqli_query($conn, $queryKegiatan);

// Hitung total kegiatan
$queryTotal = "SELECT COUNT(*) as total_kegiatan FROM kegiatan_harian WHERE id_pkl = $id_pkl";
$resultTotal = mysqli_query($conn, $queryTotal);
$total_kegiatan = mysqli_fetch_assoc($resultTotal)['total_kegiatan'];

// Cek apakah ada laporan akhir yang sudah diupload
$queryLaporan = "SELECT * FROM laporan_pkl WHERE id_pkl = $id_pkl LIMIT 1";
$resultLaporan = mysqli_query($conn, $queryLaporan);
$laporan = mysqli_num_rows($resultLaporan) > 0 ? mysqli_fetch_assoc($resultLaporan) : null;

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan PKL - Sistem PKL</title>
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

        .card-body {
            margin-top: 15px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 14px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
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

        /* Modal */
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
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            box-shadow: var(--box-shadow);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .modal-header h3 {
            font-size: 22px;
            color: var(--dark);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray);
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
            min-height: 120px;
            resize: vertical;
        }

        .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        /* Table Styles */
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

        /* Action Buttons in Table */
        .action-cell {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-cell {
                flex-direction: column;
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
                <i class="fas fa-user-graduate"></i>
                <h2>Siswa PKL</h2>
            </div>

            <div class="menu-item" onclick="location.href='../dashboard_siswa.php'">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            
            <div class="menu-item active">
                <i class="fas fa-file-alt"></i>
                <span>Laporan PKL</span>
            </div>

            <div class="menu-item" onclick="location.href='sertifikat_pkl.php'">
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
                    <h1>Laporan PKL Harian</h1>
                    <p>Catat kegiatan PKL Anda setiap hari di <?php echo htmlspecialchars($pkl['nama_perusahaan']); ?></p>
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

            <!-- Statistik Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background-color: var(--primary);">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>
                            <div class="card-title">Total Kegiatan</div>
                            <div class="card-subtitle">Kegiatan yang telah dicatat</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo $total_kegiatan; ?></div>
                        <div class="stat-label">kegiatan terdaftar</div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="bukaModalTambah()">
                    <i class="fas fa-plus-circle"></i> Tambah Kegiatan Harian
                </button>
            </div>

            <!-- Table Kegiatan Harian -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Daftar Kegiatan Harian</h3>
                    <div>
                        <input type="text" id="searchInput" class="form-control" style="width: 200px;" placeholder="Cari kegiatan...">
                    </div>
                </div>
                
                <table id="tableKegiatan">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Waktu</th>
                            <th>Uraian Kegiatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($resultKegiatan) > 0): ?>
                            <?php while ($kegiatan = mysqli_fetch_assoc($resultKegiatan)): ?>
                            <tr>
                                <td><?php echo date('d-m-Y', strtotime($kegiatan['tanggal'])); ?></td>
                                <td><?php echo $kegiatan['hari']; ?></td>
                                <td><?php echo date('H:i', strtotime($kegiatan['jam_mulai'])); ?> - <?php echo date('H:i', strtotime($kegiatan['jam_selesai'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($kegiatan['uraian_kegiatan'], 0, 100)); ?>...</td>
                                <td class="action-cell">
                                    <button class="btn btn-outline btn-sm" onclick="lihatDetail(<?php echo $kegiatan['id_kegiatan']; ?>)">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>
                                    <button class="btn btn-outline btn-sm" onclick="editKegiatan(<?php echo $kegiatan['id_kegiatan']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="?hapus=<?php echo $kegiatan['id_kegiatan']; ?>" class="btn btn-outline btn-sm" onclick="return confirm('Yakin ingin menghapus kegiatan ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-calendar-times fa-2x" style="color: var(--gray); margin-bottom: 10px;"></i>
                                    <p>Belum ada kegiatan yang dicatat</p>
                                    <p style="font-size: 14px; color: var(--gray);">Mulai catat kegiatan pertama Anda dengan klik tombol "Tambah Kegiatan Harian"</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Kegiatan -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Kegiatan Harian</h3>
                <button class="close-modal" onclick="tutupModal('modalTambah')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="row">
                    <div class="form-group">
                        <label for="tanggal">Tanggal *</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" required 
                               value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="jam_mulai">Jam Mulai *</label>
                        <input type="time" id="jam_mulai" name="jam_mulai" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="jam_selesai">Jam Selesai *</label>
                        <input type="time" id="jam_selesai" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="uraian_kegiatan">Uraian Kegiatan *</label>
                    <textarea id="uraian_kegiatan" name="uraian_kegiatan" class="form-control" required 
                              placeholder="Deskripsikan kegiatan yang Anda lakukan hari ini..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="hasil_pencapaian">Hasil Pencapaian</label>
                    <textarea id="hasil_pencapaian" name="hasil_pencapaian" class="form-control" 
                              placeholder="Apa yang berhasil Anda capai dari kegiatan ini?"></textarea>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label for="kendala">Kendala yang Dihadapi</label>
                        <textarea id="kendala" name="kendala" class="form-control" 
                                  placeholder="Apakah ada kendala?"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="solusi">Solusi yang Diberikan</label>
                        <textarea id="solusi" name="solusi" class="form-control" 
                                  placeholder="Bagaimana solusi untuk kendala tersebut?"></textarea>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="tambah_kegiatan" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Kegiatan
                    </button>
                    <button type="button" class="btn btn-outline" onclick="tutupModal('modalTambah')">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Kegiatan -->
    <div id="modalDetail" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detail Kegiatan</h3>
                <button class="close-modal" onclick="tutupModal('modalDetail')">&times;</button>
            </div>
            <div id="detailContent">
                <!-- Detail akan diisi oleh JavaScript -->
            </div>
        </div>
    </div>

    <!-- Modal Edit Kegiatan -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Kegiatan</h3>
                <button class="close-modal" onclick="tutupModal('modalEdit')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="edit_id_kegiatan" name="id_kegiatan">
                
                <div class="row">
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="text" id="edit_tanggal" class="form-control" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_jam_mulai">Jam Mulai *</label>
                        <input type="time" id="edit_jam_mulai" name="jam_mulai" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_jam_selesai">Jam Selesai *</label>
                        <input type="time" id="edit_jam_selesai" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_uraian_kegiatan">Uraian Kegiatan *</label>
                    <textarea id="edit_uraian_kegiatan" name="uraian_kegiatan" class="form-control" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_hasil_pencapaian">Hasil Pencapaian</label>
                    <textarea id="edit_hasil_pencapaian" name="hasil_pencapaian" class="form-control"></textarea>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label for="edit_kendala">Kendala yang Dihadapi</label>
                        <textarea id="edit_kendala" name="kendala" class="form-control"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_solusi">Solusi yang Diberikan</label>
                        <textarea id="edit_solusi" name="solusi" class="form-control"></textarea>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="edit_kegiatan" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Kegiatan
                    </button>
                    <button type="button" class="btn btn-outline" onclick="tutupModal('modalEdit')">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal Functions
        function bukaModalTambah() {
            document.getElementById('modalTambah').style.display = 'flex';
            // Set waktu default ke jam sekarang
            const now = new Date();
            const timeString = now.toTimeString().substring(0, 5);
            document.getElementById('jam_mulai').value = timeString;
            document.getElementById('jam_selesai').value = timeString;
        }
        
        function tutupModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Search Functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tableKegiatan tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
        
        // View Detail Function
        function lihatDetail(id) {
            // In production, this would fetch data via AJAX
            // For now, we'll use a placeholder
            document.getElementById('detailContent').innerHTML = `
                <div style="padding: 20px;">
                    <p>Loading detail kegiatan...</p>
                    <p>ID Kegiatan: ${id}</p>
                    <div class="action-buttons">
                        <button class="btn btn-outline" onclick="tutupModal('modalDetail')">
                            Tutup
                        </button>
                    </div>
                </div>
            `;
            document.getElementById('modalDetail').style.display = 'flex';
        }
        
        // Edit Function (placeholder - would need AJAX to fetch data)
        function editKegiatan(id) {
            // In production, fetch data via AJAX and populate form
            document.getElementById('edit_id_kegiatan').value = id;
            // Set default values (in real app, get from AJAX)
            document.getElementById('edit_tanggal').value = '2024-01-26';
            document.getElementById('edit_jam_mulai').value = '08:00';
            document.getElementById('edit_jam_selesai').value = '16:00';
            document.getElementById('edit_uraian_kegiatan').value = 'Kegiatan harian...';
            
            document.getElementById('modalEdit').style.display = 'flex';
        }
        
        // Set min date to today for new activities
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('tanggal').min = today;
            document.getElementById('tanggal').max = today;
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>