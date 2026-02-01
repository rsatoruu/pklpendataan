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

// Ambil ID pengajuan dari parameter URL
$id_pengajuan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pengajuan > 0) {
    // Update status pengajuan menjadi 'diterima'
    $query = "UPDATE pengajuan_pkl SET status_pengajuan = 'diterima' WHERE id_pengajuan = $id_pengajuan";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success_message'] = "Pengajuan berhasil disetujui!";
    } else {
        $_SESSION['error_message'] = "Gagal menyetujui pengajuan: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>