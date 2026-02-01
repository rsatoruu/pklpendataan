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

// Cek apakah sudah punya PKL aktif
$queryPKL = "SELECT * FROM pkl WHERE id_siswa = $id_siswa AND status = 'berjalan' LIMIT 1";
$resultPKL = mysqli_query($conn, $queryPKL);

// Jika sudah punya PKL aktif, redirect ke dashboard
if (mysqli_num_rows($resultPKL) > 0) {
    header("Location: dashboard_siswa.php");
    exit();
}

// Cek apakah sudah ada pengajuan pending atau diterima
$queryPengajuan = "SELECT * FROM pengajuan_pkl 
                 WHERE id_siswa = $id_siswa 
                 AND (status_pengajuan = 'pending' OR status_pengajuan = 'diterima')
                 ORDER BY tanggal_pengajuan DESC LIMIT 1";
$resultPengajuan = mysqli_query($conn, $queryPengajuan);
$pengajuan = mysqli_num_rows($resultPengajuan) > 0 ? mysqli_fetch_assoc($resultPengajuan) : null;

// Jika ada pengajuan pending atau diterima (tapi belum ada PKL), redirect ke dashboard
if ($pengajuan && $pengajuan['status_pengajuan'] != 'ditolak') {
    header("Location: dashboard_siswa.php");
    exit();
}

// Variabel untuk pesan
$message = '';
$message_type = '';

// Proses form pengajuan jika ada POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $nama_perusahaan = mysqli_real_escape_string($conn, $_POST['nama_perusahaan']);
    $alamat_perusahaan = mysqli_real_escape_string($conn, $_POST['alamat_perusahaan']);
    $bidang_usaha = mysqli_real_escape_string($conn, $_POST['bidang_usaha']);
    $pembimbing_industri = mysqli_real_escape_string($conn, $_POST['pembimbing_industri']);
    $no_hp_industri = mysqli_real_escape_string($conn, $_POST['no_hp_industri']);
    $tanggal_mulai = mysqli_real_escape_string($conn, $_POST['tanggal_mulai']);
    $tanggal_selesai = mysqli_real_escape_string($conn, $_POST['tanggal_selesai']);
    
    // Validasi data
    $errors = [];
    
    if (empty($nama_perusahaan)) $errors[] = "Nama perusahaan harus diisi";
    if (empty($alamat_perusahaan)) $errors[] = "Alamat perusahaan harus diisi";
    if (empty($bidang_usaha)) $errors[] = "Bidang usaha harus diisi";
    if (empty($pembimbing_industri)) $errors[] = "Nama pembimbing industri harus diisi";
    if (empty($no_hp_industri)) $errors[] = "No. HP industri harus diisi";
    if (empty($tanggal_mulai)) $errors[] = "Tanggal mulai harus diisi";
    if (empty($tanggal_selesai)) $errors[] = "Tanggal selesai harus diisi";
    
    // Validasi tanggal
    if (!empty($tanggal_mulai) && !empty($tanggal_selesai)) {
        if (strtotime($tanggal_mulai) > strtotime($tanggal_selesai)) {
            $errors[] = "Tanggal mulai tidak boleh lebih besar dari tanggal selesai";
        }
        
        // Validasi durasi PKL (maksimal 6 bulan)
        $startDate = new DateTime($tanggal_mulai);
        $endDate = new DateTime($tanggal_selesai);
        $interval = $startDate->diff($endDate);
        $months = ($interval->y * 12) + $interval->m;
        
        if ($months > 6) {
            $errors[] = "Durasi PKL maksimal 6 bulan";
        }
        
        // Validasi tanggal mulai tidak boleh di masa lalu
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        $startDateObj = new DateTime($tanggal_mulai);
        
        if ($startDateObj < $today) {
            $errors[] = "Tanggal mulai tidak boleh di masa lalu";
        }
    }
    
    // Validasi nomor HP
    if (!preg_match('/^[0-9]{10,13}$/', str_replace(['-', ' ', '+'], '', $no_hp_industri))) {
        $errors[] = "No. HP harus terdiri dari 10-13 angka";
    }
    
    // Handle upload file
    $bukti_pengajuan = '';
    if (isset($_FILES['bukti_pengajuan']) && $_FILES['bukti_pengajuan']['error'] == 0) {
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['bukti_pengajuan']['type'];
        $file_size = $_FILES['bukti_pengajuan']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Hanya file PDF, JPEG, PNG yang diperbolehkan";
        }
        
        if ($file_size > $max_size) {
            $errors[] = "Ukuran file maksimal 2MB";
        }
        
        if (empty($errors)) {
            $file_ext = pathinfo($_FILES['bukti_pengajuan']['name'], PATHINFO_EXTENSION);
            $new_filename = 'bukti_' . $id_siswa . '_' . time() . '.' . $file_ext;
            $upload_path = 'uploads/bukti_pkl/' . $new_filename;
            
            // Buat folder jika belum ada
            if (!is_dir('uploads/bukti_pkl')) {
                mkdir('uploads/bukti_pkl', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['bukti_pengajuan']['tmp_name'], $upload_path)) {
                $bukti_pengajuan = $upload_path;
            } else {
                $errors[] = "Gagal mengunggah file";
            }
        }
    } else {
        // File tidak diunggah
        $errors[] = "Bukti pengajuan harus diupload";
    }
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        // 1. Cek atau buat data perusahaan di tabel perusahaan
        $queryCekPerusahaan = "SELECT id_perusahaan FROM perusahaan 
                              WHERE nama_perusahaan = '$nama_perusahaan' 
                              AND pembimbing_industri = '$pembimbing_industri' 
                              LIMIT 1";
        $resultCekPerusahaan = mysqli_query($conn, $queryCekPerusahaan);
        
        if (mysqli_num_rows($resultCekPerusahaan) > 0) {
            // Perusahaan sudah ada, ambil ID-nya
            $perusahaan = mysqli_fetch_assoc($resultCekPerusahaan);
            $id_perusahaan = $perusahaan['id_perusahaan'];
        } else {
            // Perusahaan belum ada, insert baru ke tabel perusahaan
            $queryInsertPerusahaan = "INSERT INTO perusahaan 
                                     (nama_perusahaan, alamat_perusahaan, bidang_usaha, 
                                      pembimbing_industri, no_hp_industri) 
                                     VALUES 
                                     ('$nama_perusahaan', '$alamat_perusahaan', '$bidang_usaha',
                                      '$pembimbing_industri', '$no_hp_industri')";
            
            if (mysqli_query($conn, $queryInsertPerusahaan)) {
                $id_perusahaan = mysqli_insert_id($conn);
            } else {
                $errors[] = "Gagal menyimpan data perusahaan: " . mysqli_error($conn);
            }
        }
        
        if (empty($errors)) {
            // 2. Simpan pengajuan ke tabel pengajuan_pkl (TANPA id_perusahaan)
            // Cek apakah ada pengajuan yang ditolak sebelumnya
            $queryCekDitolak = "SELECT * FROM pengajuan_pkl 
                               WHERE id_siswa = $id_siswa 
                               AND status_pengajuan = 'ditolak'
                               ORDER BY tanggal_pengajuan DESC LIMIT 1";
            $resultCekDitolak = mysqli_query($conn, $queryCekDitolak);
            $adaDitolak = mysqli_num_rows($resultCekDitolak) > 0;
            
            // Jika ada yang ditolak sebelumnya, update status yang lama
            if ($adaDitolak) {
                $pengajuanDitolak = mysqli_fetch_assoc($resultCekDitolak);
                $query = "UPDATE pengajuan_pkl 
                         SET nama_perusahaan = '$nama_perusahaan',
                             alamat_perusahaan = '$alamat_perusahaan',
                             bidang_usaha = '$bidang_usaha',
                             pembimbing_industri = '$pembimbing_industri',
                             no_hp_industri = '$no_hp_industri',
                             tanggal_mulai = '$tanggal_mulai',
                             tanggal_selesai = '$tanggal_selesai',
                             bukti_pengajuan = '$bukti_pengajuan',
                             tanggal_pengajuan = CURDATE(),
                             status_pengajuan = 'pending'
                         WHERE id_pengajuan = " . $pengajuanDitolak['id_pengajuan'];
            } else {
                // Insert baru ke tabel pengajuan_pkl (SESUAI STRUKTUR ANDA)
                // Pastikan kolom di tabel Anda: id_pengajuan, id_siswa, nama_perusahaan, alamat_perusahaan, 
                // bidang_usaha, pembimbing_industri, no_hp_industri, tanggal_mulai, tanggal_selesai, 
                // bukti_pengajuan, tanggal_pengajuan, status_pengajuan
                
                $query = "INSERT INTO pengajuan_pkl 
                         (id_siswa, nama_perusahaan, alamat_perusahaan, 
                          bidang_usaha, pembimbing_industri, no_hp_industri, 
                          tanggal_mulai, tanggal_selesai, bukti_pengajuan, 
                          tanggal_pengajuan, status_pengajuan) 
                         VALUES 
                         ('$id_siswa', '$nama_perusahaan', '$alamat_perusahaan',
                          '$bidang_usaha', '$pembimbing_industri', '$no_hp_industri',
                          '$tanggal_mulai', '$tanggal_selesai', '$bukti_pengajuan',
                          CURDATE(), 'pending')";
            }
            
            if (mysqli_query($conn, $query)) {
                // 3. Simpan id_perusahaan yang sudah dibuat ke session atau tabel sementara
                $_SESSION['last_perusahaan_id'] = $id_perusahaan;
                
                $message = "Pengajuan PKL berhasil dikirim! Menunggu persetujuan admin.";
                $message_type = "success";
                
                // Reset form values
                $_POST = array();
                
                // Redirect ke dashboard setelah 3 detik
                header("refresh:3;url=dashboard_siswa.php");
            } else {
                $message = "Gagal mengajukan PKL: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } else {
        $message = implode("<br>", $errors);
        $message_type = "error";
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan PKL - Sistem PKL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS tetap sama seperti sebelumnya */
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            flex: 1;
        }

        /* Header */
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

        /* Navigation */
        .nav-breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
            padding: 15px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .nav-breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-breadcrumb a:hover {
            color: var(--secondary);
        }

        /* Card Form */
        .form-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .form-header h2 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 24px;
        }

        .form-header p {
            color: var(--gray);
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-group label .required {
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control.error {
            border-color: var(--danger);
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
        }

        /* Date inputs */
        input[type="date"] {
            appearance: none;
            -webkit-appearance: none;
        }

        /* File Upload */
        .file-upload {
            position: relative;
        }

        .file-upload-input {
            display: none;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            border: 2px dashed var(--light-gray);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .file-upload-label:hover {
            border-color: var(--primary);
            background-color: rgba(67, 97, 238, 0.05);
        }

        .file-upload-label i {
            font-size: 24px;
            color: var(--primary);
            margin-right: 10px;
        }

        .file-preview {
            margin-top: 10px;
            padding: 10px;
            background: var(--light-gray);
            border-radius: 8px;
            display: none;
        }

        .file-preview.show {
            display: block;
        }

        /* Buttons */
        .form-buttons {
            display: flex;
            gap: 15px;
            margin-top: 40px;
        }

        .btn {
            padding: 12px 30px;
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

        .alert-error {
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

        /* Footer */
        footer {
            text-align: center;
            padding: 20px;
            color: var(--gray);
            border-top: 1px solid var(--light-gray);
            margin-top: auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .form-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr !important;
            }
        }

        /* Info Box */
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid var(--primary);
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
        }

        .info-box h4 {
            color: var(--primary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-box ul {
            padding-left: 20px;
        }

        .info-box li {
            margin-bottom: 8px;
        }
        
        /* Form Row */
        .form-row {
            display: grid;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        /* File Info */
        .file-info {
            margin-top: 5px;
            font-size: 12px;
            color: var(--gray);
        }
        
        /* Loading */
        .loading {
            text-align: center;
            padding: 20px;
            display: none;
        }
        
        /* Duration Info */
        .duration-info {
            background-color: var(--light-gray);
            padding: 10px 15px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 14px;
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header>
            <div class="header-title">
                <h1>Pengajuan Tempat PKL</h1>
                <p>Form pengajuan Praktek Kerja Lapangan</p>
            </div>
            
            <div class="user-info">
                <div>
                    <h4><?php echo htmlspecialchars($nama_siswa); ?></h4>
                    <p>NIS: <?php echo htmlspecialchars($nis); ?></p>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama_siswa); ?>&background=4361ee&color=fff&bold=true" alt="Siswa">
            </div>
        </header>

        <!-- Navigation Breadcrumb -->
        <div class="nav-breadcrumb">
            <a href="index.php">
                <i class="fas fa-home"></i> Beranda
            </a>
            <i class="fas fa-chevron-right"></i>
            <span>Pengajuan PKL</span>
        </div>

        <!-- Info Box -->
        <div class="info-box">
            <h4><i class="fas fa-info-circle"></i> Informasi Penting</h4>
            <ul>
                <li>Pastikan data yang diisi sesuai dengan informasi sebenarnya</li>
                <li>Isi semua field yang bertanda bintang (*) - semua field wajib diisi</li>
                <li>Durasi PKL maksimal 6 bulan</li>
                <li>Tanggal mulai tidak boleh di masa lalu</li>
                <li>Upload bukti pengajuan (surat penerimaan, MoU, atau surat perjanjian)</li>
                <li>Format file: PDF, JPG, JPEG, PNG (maksimal 2MB)</li>
                <li>Proses persetujuan memakan waktu 1-3 hari kerja</li>
                <li>Anda akan diarahkan ke dashboard untuk menunggu status pengajuan</li>
            </ul>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> fa-lg"></i>
            <div><?php echo $message; ?></div>
        </div>
        
        <?php if ($message_type == 'success'): ?>
        <div class="alert alert-info">
            <i class="fas fa-sync fa-spin fa-lg"></i>
            <div>
                <strong>Sedang mengarahkan ke dashboard...</strong> 
                Anda akan diarahkan ke dashboard dalam 3 detik untuk melihat status pengajuan.
            </div>
        </div>
        <div class="loading" id="loading">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
            <p>Mengarahkan ke dashboard...</p>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h2>Form Pengajuan PKL</h2>
                <p>Isi data perusahaan tempat Anda akan melaksanakan PKL</p>
            </div>

            <form action="" method="POST" enctype="multipart/form-data" id="pengajuanForm">
                <!-- Data Perusahaan -->
                <div class="form-group">
                    <label for="nama_perusahaan">Nama Perusahaan <span class="required">*</span></label>
                    <input type="text" 
                           id="nama_perusahaan" 
                           name="nama_perusahaan" 
                           class="form-control" 
                           value="<?php echo isset($_POST['nama_perusahaan']) ? htmlspecialchars($_POST['nama_perusahaan']) : ''; ?>"
                           required 
                           placeholder="Contoh: PT. Contoh Indonesia">
                </div>

                <div class="form-group">
                    <label for="alamat_perusahaan">Alamat Lengkap Perusahaan <span class="required">*</span></label>
                    <textarea id="alamat_perusahaan" 
                              name="alamat_perusahaan" 
                              class="form-control" 
                              required 
                              placeholder="Alamat lengkap perusahaan termasuk kota dan kode pos"><?php echo isset($_POST['alamat_perusahaan']) ? htmlspecialchars($_POST['alamat_perusahaan']) : ''; ?></textarea>
                </div>

                <div class="form-row" style="grid-template-columns: 1fr 1fr;">
                    <div class="form-group">
                        <label for="bidang_usaha">Bidang Usaha <span class="required">*</span></label>
                        <select id="bidang_usaha" name="bidang_usaha" class="form-control" required>
                            <option value="">Pilih Bidang Usaha</option>
                            <option value="Teknologi Informasi" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Teknologi Informasi') ? 'selected' : ''; ?>>Teknologi Informasi</option>
                            <option value="Perdagangan" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Perdagangan') ? 'selected' : ''; ?>>Perdagangan</option>
                            <option value="Jasa" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Jasa') ? 'selected' : ''; ?>>Jasa</option>
                            <option value="Manufaktur" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Manufaktur') ? 'selected' : ''; ?>>Manufaktur</option>
                            <option value="Pendidikan" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Pendidikan') ? 'selected' : ''; ?>>Pendidikan</option>
                            <option value="Kesehatan" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Kesehatan') ? 'selected' : ''; ?>>Kesehatan</option>
                            <option value="Keuangan" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Keuangan') ? 'selected' : ''; ?>>Keuangan</option>
                            <option value="Lainnya" <?php echo (isset($_POST['bidang_usaha']) && $_POST['bidang_usaha'] == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pembimbing_industri">Nama Pembimbing Industri <span class="required">*</span></label>
                        <input type="text" 
                               id="pembimbing_industri" 
                               name="pembimbing_industri" 
                               class="form-control" 
                               value="<?php echo isset($_POST['pembimbing_industri']) ? htmlspecialchars($_POST['pembimbing_industri']) : ''; ?>"
                               required 
                               placeholder="Contoh: Bapak/Ibu Nama Pembimbing">
                    </div>
                </div>

                <div class="form-row" style="grid-template-columns: 1fr;">
                    <div class="form-group">
                        <label for="no_hp_industri">No. HP Industri <span class="required">*</span></label>
                        <input type="text" 
                               id="no_hp_industri" 
                               name="no_hp_industri" 
                               class="form-control" 
                               value="<?php echo isset($_POST['no_hp_industri']) ? htmlspecialchars($_POST['no_hp_industri']) : ''; ?>"
                               required 
                               placeholder="Contoh: 081234567890">
                    </div>
                </div>

                <!-- Tanggal PKL -->
                <div class="form-row" style="grid-template-columns: 1fr 1fr;">
                    <div class="form-group">
                        <label for="tanggal_mulai">Tanggal Mulai PKL <span class="required">*</span></label>
                        <input type="date" 
                               id="tanggal_mulai" 
                               name="tanggal_mulai" 
                               class="form-control" 
                               value="<?php echo isset($_POST['tanggal_mulai']) ? htmlspecialchars($_POST['tanggal_mulai']) : ''; ?>"
                               required>
                        <div class="duration-info" id="durasiInfo" style="display: none;">
                            Durasi: <span id="durasiHari">0</span> hari
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_selesai">Tanggal Selesai PKL <span class="required">*</span></label>
                        <input type="date" 
                               id="tanggal_selesai" 
                               name="tanggal_selesai" 
                               class="form-control" 
                               value="<?php echo isset($_POST['tanggal_selesai']) ? htmlspecialchars($_POST['tanggal_selesai']) : ''; ?>"
                               required>
                        <div class="duration-info" style="margin-top: 10px;">
                            <small>Maksimal durasi: 6 bulan (180 hari)</small>
                        </div>
                    </div>
                </div>

                <!-- Bukti Pengajuan -->
                <div class="form-group">
                    <label for="bukti_pengajuan">Bukti Pengajuan <span class="required">*</span></label>
                    <p class="file-info">Upload surat penerimaan, MoU, atau surat perjanjian dari perusahaan (PDF/JPG/PNG, maks 2MB)</p>
                    
                    <div class="file-upload">
                        <input type="file" 
                               id="bukti_pengajuan" 
                               name="bukti_pengajuan" 
                               class="file-upload-input" 
                               accept=".pdf,.jpg,.jpeg,.png"
                               required>
                        <label for="bukti_pengajuan" class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Klik untuk mengunggah bukti pengajuan</span>
                        </label>
                    </div>
                    
                    <div id="filePreview" class="file-preview">
                        <span id="fileName"></span>
                        <button type="button" id="removeFile" style="background: none; border: none; color: var(--danger); cursor: pointer; margin-left: 10px;">
                            <i class="fas fa-times"></i> Hapus
                        </button>
                    </div>
                </div>

                <!-- Form Buttons -->
                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Ajukan PKL
                    </button>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-home"></i> Kembali ke Beranda
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Sistem PKL</p>
        <p style="font-size: 12px; margin-top: 5px;">Form Pengajuan PKL</p>
    </footer>

    <script>
        // JavaScript tetap sama seperti sebelumnya
        // File upload preview
        document.getElementById('bukti_pengajuan').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const fileName = file.name;
                const fileSize = (file.size / (1024 * 1024)).toFixed(2); // MB
                
                document.getElementById('fileName').textContent = `${fileName} (${fileSize} MB)`;
                document.getElementById('filePreview').classList.add('show');
            }
        });

        // Remove file
        document.getElementById('removeFile').addEventListener('click', function() {
            document.getElementById('bukti_pengajuan').value = '';
            document.getElementById('filePreview').classList.remove('show');
        });

        // Set minimum date for tanggal_mulai (today)
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('tanggal_mulai').min = today;
        
        // When tanggal_mulai changes, set minimum for tanggal_selesai
        document.getElementById('tanggal_mulai').addEventListener('change', function() {
            const startDate = this.value;
            document.getElementById('tanggal_selesai').min = startDate;
            calculateDuration();
        });
        
        // Calculate duration when tanggal_selesai changes
        document.getElementById('tanggal_selesai').addEventListener('change', function() {
            calculateDuration();
        });
        
        // Calculate duration function
        function calculateDuration() {
            const startDate = document.getElementById('tanggal_mulai').value;
            const endDate = document.getElementById('tanggal_selesai').value;
            
            if (startDate && endDate) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                document.getElementById('durasiHari').textContent = diffDays;
                document.getElementById('durasiInfo').style.display = 'block';
                
                // Calculate months
                const months = Math.floor(diffDays / 30);
                if (months > 6) {
                    document.getElementById('durasiInfo').style.backgroundColor = '#f8d7da';
                    document.getElementById('durasiInfo').style.color = '#721c24';
                } else {
                    document.getElementById('durasiInfo').style.backgroundColor = '';
                    document.getElementById('durasiInfo').style.color = '';
                }
            }
        }

        // Form validation
        document.getElementById('pengajuanForm').addEventListener('submit', function(e) {
            // Reset previous errors
            document.querySelectorAll('.form-control').forEach(input => {
                input.classList.remove('error');
            });
            
            let hasError = false;
            
            // Validate phone number format
            const phoneInput = document.getElementById('no_hp_industri');
            const phoneValue = phoneInput.value.replace(/[^0-9]/g, '');
            const phoneRegex = /^[0-9]{10,13}$/;
            
            if (!phoneRegex.test(phoneValue)) {
                alert('No. HP harus terdiri dari 10-13 angka');
                phoneInput.classList.add('error');
                phoneInput.focus();
                hasError = true;
            }
            
            // Validate dates
            const startDate = document.getElementById('tanggal_mulai').value;
            const endDate = document.getElementById('tanggal_selesai').value;
            
            if (startDate && endDate) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                // Check if start date is in the past
                if (start < today) {
                    alert('Tanggal mulai tidak boleh di masa lalu');
                    document.getElementById('tanggal_mulai').classList.add('error');
                    hasError = true;
                }
                
                // Check if start date is after end date
                if (start > end) {
                    alert('Tanggal mulai tidak boleh lebih besar dari tanggal selesai');
                    document.getElementById('tanggal_mulai').classList.add('error');
                    document.getElementById('tanggal_selesai').classList.add('error');
                    hasError = true;
                }
                
                // Check duration (max 6 months)
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const months = Math.floor(diffDays / 30);
                
                if (months > 6) {
                    if (!confirm(`Durasi PKL Anda adalah ${months} bulan (lebih dari 6 bulan). Apakah Anda yakin?`)) {
                        document.getElementById('tanggal_selesai').classList.add('error');
                        hasError = true;
                    }
                }
            }
            
            // Validate file
            const fileInput = document.getElementById('bukti_pengajuan');
            if (fileInput.files.length === 0) {
                alert('Silakan upload bukti pengajuan');
                hasError = true;
            } else {
                const file = fileInput.files[0];
                const validTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
                const maxSize = 2 * 1024 * 1024; // 2MB
                
                if (!validTypes.includes(file.type)) {
                    alert('Hanya file PDF, JPG, dan PNG yang diperbolehkan');
                    hasError = true;
                }
                
                if (file.size > maxSize) {
                    alert('Ukuran file maksimal 2MB');
                    hasError = true;
                }
            }
            
            if (hasError) {
                e.preventDefault();
            } else {
                // Show loading
                document.getElementById('submitBtn').disabled = true;
                document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
            }
        });

        // Format phone number input
        document.getElementById('no_hp_industri').addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value.length > 0) {
                if (value.startsWith('0')) {
                    value = value.substring(0, 4) + '-' + value.substring(4);
                }
                if (value.length > 8) {
                    value = value.substring(0, 8) + '-' + value.substring(8);
                }
                if (value.length > 12) {
                    value = value.substring(0, 12);
                }
            }
            e.target.value = value;
        });

        // Auto-set tanggal_selesai to 3 months from tanggal_mulai
        document.getElementById('tanggal_mulai').addEventListener('change', function() {
            if (!document.getElementById('tanggal_selesai').value) {
                const startDate = new Date(this.value);
                const endDate = new Date(startDate);
                endDate.setMonth(endDate.getMonth() + 3); // Default 3 months
                
                // Format date for input
                const formattedEndDate = endDate.toISOString().split('T')[0];
                document.getElementById('tanggal_selesai').value = formattedEndDate;
                calculateDuration();
            }
        });

        // Auto redirect if success message is shown
        <?php if ($message_type == 'success'): ?>
        setTimeout(function() {
            window.location.href = 'dashboard_siswa.php';
        }, 3000);
        <?php endif; ?>

        // Show confirmation before leaving page
        let formChanged = false;
        const formInputs = document.querySelectorAll('#pengajuanForm input, #pengajuanForm textarea, #pengajuanForm select');
        
        formInputs.forEach(input => {
            input.addEventListener('input', function() {
                formChanged = true;
            });
            
            input.addEventListener('change', function() {
                formChanged = true;
            });
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'Perubahan yang Anda buat mungkin tidak akan disimpan. Apakah Anda yakin ingin meninggalkan halaman ini?';
            }
        });
    </script>
</body>
</html>