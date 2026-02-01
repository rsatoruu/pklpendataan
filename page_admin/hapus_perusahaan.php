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

// Ambil ID PKL dari parameter URL
$id_perusahaan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_perusahaan > 0) {
    // Query untuk menghapus data PKL
    $query = "DELETE FROM perusahaan WHERE id_perusahaan = $id_perusahaan";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success_message'] = "Data PKL berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus data: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>