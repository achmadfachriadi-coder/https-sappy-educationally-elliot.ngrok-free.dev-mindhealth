<?php
include 'config/koneksi.php';

// Ambil ID dari URL
if(isset($_GET['id'])){
    $id_daftar = $_GET['id'];
} else {
    die("ID Tidak ditemukan");
}

// Ambil Data Lengkap (JOIN ke user_login, bukan ke tabel dokter)
$query = mysqli_query($koneksi, "SELECT p.*, ps.nama as nama_pasien, ps.tanggal_lahir, 
                                 u.username as nama_dokter 
                                 FROM pendaftaran_poli p
                                 JOIN pasien ps ON p.noRM = ps.noRM
                                 JOIN user_login u ON p.id_dokter = u.login_id
                                 WHERE p.id_daftar = '$id_daftar'");

$data = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Antrean - Apotek DBC</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace; 
            width: 300px; 
            margin: 0 auto;
            padding: 10px;
            border: 1px solid #ccc;
        }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px dashed black; padding-bottom: 10px; }
        .header h2 { margin: 0; font-size: 18px; }
        .content { margin-bottom: 20px; }
        .item { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 14px; }
        .footer { text-align: center; font-size: 12px; margin-top: 20px; border-top: 1px solid black; padding-top: 10px; }
        .antrean-besar { font-size: 32px; font-weight: bold; text-align: center; margin: 10px 0; }
        
        @media print {
            body { border: none; margin: 0; }
        }
    </style>
</head>
<body onload="window.print()"> 

    <div class="header">
        <h2>APOTEK DBC</h2>
        <small>Klinik & Apotek Terpadu</small><br>
        <small>Surabaya, Jawa Timur</small>
    </div>

    <div class="content">
        <div class="antrean-besar">
            #<?php echo $data['id_daftar']; ?> 
        </div>
        <p style="text-align: center; margin: 0;">Nomor Registrasi</p>
        <br>

        <div class="item">
            <span>Tanggal:</span>
            <span><?php echo date('d/m/Y', strtotime($data['tgl_daftar'])); ?></span>
        </div>
        <div class="item">
            <span>Jam:</span>
            <span><?php echo date('H:i', strtotime($data['jam_mulai'])); ?></span>
        </div>
        <hr style="border-top: 1px dashed black;">
        <div class="item">
            <span>Pasien:</span>
            <span style="text-align: right; max-width: 150px;"><?php echo $data['nama_pasien']; ?></span>
        </div>
        <div class="item">
            <span>No. RM:</span>
            <span><?php echo $data['noRM']; ?></span>
        </div>
        <div class="item">
            <span>Dokter:</span>
            <span style="text-align: right; max-width: 150px;"><?php echo ($data['nama_dokter']); ?></span>
        </div>
    </div>

    <div class="footer">
        <p>Simpan struk ini sampai<br>dipanggil oleh petugas</p>
    </div>

</body>
</html>