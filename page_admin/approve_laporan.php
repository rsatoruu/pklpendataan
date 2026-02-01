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

$id_laporan = $_GET['id'];

// Koneksi ke database
$host = "localhost";
$username = "root";
$password = "";
$database = "databasel_pkl";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Update status laporan
$query = "UPDATE laporan_pkl SET status_laporan = 'selesai', tanggal_penilaian = CURDATE() WHERE id_laporan = $id_laporan";
if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Laporan berhasil disetujui!";
} else {
    $_SESSION['error'] = "Gagal menyetujui laporan: " . mysqli_error($conn);
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>