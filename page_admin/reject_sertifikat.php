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
$reason = isset($_GET['reason']) ? $_GET['reason'] : '';

// Jika tidak ada alasan, tampilkan form
if (empty($reason)) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Tolak Sertifikat - Admin</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: 'Arial', sans-serif;
            }
            
            body {
                background-color: #f5f7fb;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }
            
            .container {
                background: white;
                border-radius: 12px;
                padding: 30px;
                box-shadow: 0 8px 16px rgba(0,0,0,0.1);
                width: 100%;
                max-width: 500px;
            }
            
            h2 {
                color: #dc3545;
                margin-bottom: 20px;
                text-align: center;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            label {
                display: block;
                margin-bottom: 8px;
                font-weight: 500;
                color: #333;
            }
            
            textarea {
                width: 100%;
                padding: 12px;
                border: 1px solid #ddd;
                border-radius: 8px;
                resize: vertical;
                min-height: 120px;
                font-size: 14px;
            }
            
            textarea:focus {
                outline: none;
                border-color: #dc3545;
            }
            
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
                flex: 1;
                text-decoration: none;
                text-align: center;
            }
            
            .btn-danger {
                background-color: #dc3545;
                color: white;
            }
            
            .btn-danger:hover {
                background-color: #c82333;
            }
            
            .btn-outline {
                background-color: transparent;
                border: 1px solid #6c757d;
                color: #6c757d;
            }
            
            .btn-outline:hover {
                background-color: #6c757d;
                color: white;
            }
            
            .alert {
                background-color: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 12px;
                border-radius: 8px;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h2><i class="fas fa-exclamation-triangle"></i> Tolak Sertifikat PKL</h2>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
            <?php endif; ?>
            
            <form method="GET" action="">
                <input type="hidden" name="id" value="<?php echo $id_sertifikat; ?>">
                
                <div class="form-group">
                    <label for="reason">Alasan Penolakan *</label>
                    <textarea id="reason" name="reason" required placeholder="Masukkan alasan mengapa sertifikat ini ditolak..."></textarea>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Tolak Sertifikat
                    </button>
                    <a href="javascript:history.back()" class="btn btn-outline">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </body>
    </html>
    <?php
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

// Update status sertifikat
$reason_escaped = mysqli_real_escape_string($conn, $reason);
$query = "UPDATE sertifikat_pkl SET status_verifikasi = 'ditolak', catatan_admin = '$reason_escaped', tanggal_diverifikasi = CURDATE() WHERE id_sertifikat = $id_sertifikat";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Sertifikat berhasil ditolak dengan alasan: " . $reason;
} else {
    $_SESSION['error'] = "Gagal menolak sertifikat: " . mysqli_error($conn);
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>