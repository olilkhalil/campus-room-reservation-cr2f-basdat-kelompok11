<?php
session_start();

$host = "sql302.infinityfree.com"; // Ganti dengan MySQL Host Name kamu
$user = "if0_43573180";            // Ganti dengan MySQL User Name kamu
$pass = "ixBCZVKpZLWN";        // Ganti dengan MySQL Password kamu
$db   = "if0_43573180_cr2f_ipb";        // Ganti dengan MySQL DB Name kamu

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Helper generate ID unik sesuai format VARCHAR(10) / VARCHAR(20)
function generateID($conn, $table, $col, $prefix, $pad = 3) {
    $q = mysqli_query($conn, "SELECT $col FROM $table WHERE $col LIKE '$prefix%' ORDER BY $col DESC LIMIT 1");
    if ($row = mysqli_fetch_assoc($q)) {
        $num = (int) substr($row[$col], strlen($prefix));
        return $prefix . str_pad($num + 1, $pad, "0", STR_PAD_LEFT);
    }
    return $prefix . str_pad(1, $pad, "0", STR_PAD_LEFT);
}

// Cek status login
function cekLogin() {
    if (!isset($_SESSION['id_pengguna'])) {
        header("Location: login.php");
        exit;
    }
}
?>
