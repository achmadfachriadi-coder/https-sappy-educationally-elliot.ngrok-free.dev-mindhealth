<?php
session_start();
include 'config/koneksi.php';

echo "<h1>🕵️‍♂️ MODE DETEKTIF: Mencari Data Hilang</h1>";
echo "<hr>";

// 1. CEK SIAPA YANG LOGIN
echo "<h3>1. Siapa yang sedang Login?</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Cek ID mana yang ditangkap
$id_dokter = isset($_SESSION['id']) ? $_SESSION['id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : 'TIDAK KETEMU');
echo "ID Dokter yang dipakai sistem: <strong style='color:red; font-size:20px;'>$id_dokter</strong><br>";

echo "<hr>";

// 2. CEK ISI TABEL PENDAFTARAN (TANPA FILTER)
echo "<h3>2. Isi Tabel 'pendaftaran_poli' (Semua Data)</h3>";
$query_raw = mysqli_query($koneksi, "SELECT * FROM pendaftaran_poli");

if (mysqli_num_rows($query_raw) > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr style='background:#ddd;'>
            <th>id_daftar</th>
            <th>noRM</th>
            <th>id_dokter <br>(Harus sama dengan Atas!)</th>
            <th>status_pendaftaran <br>(Harus 'Menunggu')</th>
          </tr>";
    
    while ($row = mysqli_fetch_assoc($query_raw)) {
        // Cek apakah ID Dokter COCOK?
        $bg_id = ($row['id_dokter'] == $id_dokter) ? 'lightgreen' : 'pink';
        $status_cek = ($row['id_dokter'] == $id_dokter) ? '✅ COCOK' : '❌ BEDA ORANG';
        
        echo "<tr>";
        echo "<td>{$row['id_daftar']}</td>";
        echo "<td>{$row['noRM']}</td>";
        echo "<td style='background:$bg_id'>{$row['id_dokter']} ($status_cek)</td>";
        echo "<td>{$row['status_pendaftaran']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Tabel pendaftaran_poli KOSONG MELOMPONG.";
}

echo "<hr>";

// 3. CEK HUBUNGAN DENGAN TABEL PASIEN
echo "<h3>3. Cek Koneksi ke Tabel Pasien (JOIN)</h3>";
echo "Mencoba menggabungkan data berdasarkan <b>noRM</b>...<br><br>";

$query_join = mysqli_query($koneksi, "SELECT p.id_daftar, p.noRM, ps.nama 
                                      FROM pendaftaran_poli p 
                                      LEFT JOIN pasien ps ON p.noRM = ps.noRM");

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr style='background:#ddd;'><th>id_daftar</th><th>noRM (di Pendaftaran)</th><th>Nama Pasien (di Tabel Pasien)</th></tr>";
while ($row = mysqli_fetch_assoc($query_join)) {
    $nama = $row['nama'] ? $row['nama'] : "❌ NULL (Tidak Ketemu di Tabel Pasien)";
    $warna = $row['nama'] ? 'white' : 'pink';
    echo "<tr style='background:$warna'>";
    echo "<td>{$row['id_daftar']}</td>";
    echo "<td>{$row['noRM']}</td>";
    echo "<td>$nama</td>";
    echo "</tr>";
}
echo "</table>";

if (mysqli_num_rows($query_join) > 0) {
    echo "<br><i>*Jika Nama Pasien isinya 'NULL' atau '❌', berarti penulisan noRM di kedua tabel berbeda.</i>";
}
?>