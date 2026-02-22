<?php
// 1. ATUR ZONA WAKTU (Penting!)
// Pilih sesuai lokasi kamu:
date_default_timezone_set('Asia/Jakarta'); // WIB (Jakarta, Bandung, Surabaya)
// date_default_timezone_set('Asia/Makassar'); // WITA (Bali, Kalimantan, Sulawesi)
// date_default_timezone_set('Asia/Jayapura'); // WIT (Papua, Maluku)

$host = "localhost";
$user = "root";
$pass = "";
$db   = "mindhealth";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}
?>