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
$queryPKL = "SELECT id_pkl FROM pkl WHERE id_siswa = $id_siswa AND status = 'berjalan' LIMIT 1";
$resultPKL = mysqli_query($conn, $queryPKL);

if (mysqli_num_rows($resultPKL) == 0) {
    header("Location: dashboard.php");
    exit();
}

$pkl = mysqli_fetch_assoc($resultPKL);
$id_pkl = $pkl['id_pkl'];

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul_laporan = mysqli_real_escape_string($conn, $_POST['judul_laporan']);
    $tanggal_upload = date('Y-m-d');
    
    // Handle file upload
    if (isset($_FILES['file_laporan']) && $_FILES['file_laporan']['error'] == 0) {
        $file_name = $_FILES['file_laporan']['name'];
        $file_tmp = $_FILES['file_laporan']['tmp_name'];
        $file_size = $_FILES['file_laporan']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validasi ekstensi file
        $allowed_ext = ['pdf', 'doc', 'docx'];
        if (!in_array($file_ext, $allowed_ext)) {
            $pesan_error = "Format file tidak didukung. Hanya PDF, DOC, dan DOCX yang diperbolehkan.";
        }
        // Validasi ukuran file (max 10MB)
        elseif ($file_size > 10 * 1024 * 1024) {
            $pesan_error = "Ukuran file terlalu besar. Maksimal 10MB.";
        } else {
            // Generate unique filename
            $new_filename = "laporan_" . $id_siswa . "_" . time() . "." . $file_ext;
            $upload_path = "uploads/laporan/" . $new_filename;
            
            // Create directory if not exists
            if (!file_exists('uploads/laporan')) {
                mkdir('uploads/laporan', 0777, true);
            }
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Insert into database
                $queryInsert = "INSERT INTO laporan_pkl (id_pkl, judul_laporan, file_laporan, tanggal_upload, status_laporan) 
                                VALUES ($id_pkl, '$judul_laporan', '$upload_path', '$tanggal_upload', 'proses')";
                
                if (mysqli_query($conn, $queryInsert)) {
                    $pesan_sukses = "Laporan berhasil diupload! Tunggu verifikasi dari pembimbing.";
                    header("Location: laporan_pkl.php?sukses=" . urlencode($pesan_sukses));
                    exit();
                } else {
                    $pesan_error = "Gagal menyimpan data laporan: " . mysqli_error($conn);
                }
            } else {
                $pesan_error = "Gagal mengupload file. Coba lagi.";
            }
        }
    } else {
        $pesan_error = "Silakan pilih file laporan.";
    }
    
    if ($pesan_error) {
        header("Location: laporan_pkl.php?error=" . urlencode($pesan_error));
        exit();
    }
}

mysqli_close($conn);
?>