<?php
session_start();

// Cek apakah user sudah login sebagai admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../index.php");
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

// Ambil ID siswa dari parameter URL
$id_siswa = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_siswa > 0) {
    // Cek apakah siswa memiliki data PKL atau pengajuan
    $checkPKL = "SELECT COUNT(*) as total_pkl FROM pkl WHERE id_siswa = $id_siswa";
    $checkPengajuan = "SELECT COUNT(*) as total_pengajuan FROM pengajuan_pkl WHERE id_siswa = $id_siswa";
    
    $resultPKL = mysqli_query($conn, $checkPKL);
    $resultPengajuan = mysqli_query($conn, $checkPengajuan);
    
    $dataPKL = mysqli_fetch_assoc($resultPKL);
    $dataPengajuan = mysqli_fetch_assoc($resultPengajuan);
    
    if ($dataPKL['total_pkl'] > 0 || $dataPengajuan['total_pengajuan'] > 0) {
        $_SESSION['error_message'] = "Gagal menghapus! Siswa ini memiliki " . 
                                    $dataPKL['total_pkl'] . " data PKL dan " . 
                                    $dataPengajuan['total_pengajuan'] . " data pengajuan.";
    } else {
        // Query untuk menghapus data siswa
        $query = "DELETE FROM siswa WHERE id_siswa = $id_siswa";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success_message'] = "Data siswa berhasil dihapus!";
        } else {
            $_SESSION['error_message'] = "Gagal menghapus data: " . mysqli_error($conn);
        }
    }
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>