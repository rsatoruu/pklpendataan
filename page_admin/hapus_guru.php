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

// Ambil ID guru dari parameter URL
$id_guru = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_guru > 0) {
    // Cek apakah guru sedang membimbing PKL
    $checkQuery = "SELECT COUNT(*) as total FROM pkl WHERE id_guru = $id_guru";
    $checkResult = mysqli_query($conn, $checkQuery);
    $checkData = mysqli_fetch_assoc($checkResult);
    
    if ($checkData['total'] > 0) {
        $_SESSION['error_message'] = "Gagal menghapus! Guru ini sedang membimbing PKL.";
    } else {
        // Query untuk menghapus data guru
        $query = "DELETE FROM guru_pembimbing WHERE id_guru = $id_guru";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success_message'] = "Data guru berhasil dihapus!";
        } else {
            $_SESSION['error_message'] = "Gagal menghapus data: " . mysqli_error($conn);
        }
    }
}

mysqli_close($conn);
header("Location: ../dashboard_admin.php");
exit();
?>