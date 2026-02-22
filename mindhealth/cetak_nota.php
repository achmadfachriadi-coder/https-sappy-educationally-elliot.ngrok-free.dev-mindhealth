<?php
session_start();
include 'config/koneksi.php';

// Cek ID Penjualan dari URL
if (!isset($_GET['id'])) {
    echo "ID Nota tidak ditemukan!";
    exit;
}

$id_penjualan = $_GET['id'];

// Ambil Data Utama Penjualan
$q_penjualan = mysqli_query($koneksi, "SELECT * FROM penjualan WHERE id_penjualan = '$id_penjualan'");
$data_trx = mysqli_fetch_assoc($q_penjualan);

if (!$data_trx) {
    echo "Data transaksi tidak valid!";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Pembayaran - Apotek DBC</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            width: 300px; /* Ukuran standar kertas thermal printer kasir */
            margin: 0 auto;
            padding: 10px;
            font-size: 14px;
        }
        .header { text-align: center; margin-bottom: 10px; }
        .header h2 { margin: 0; font-size: 20px; }
        .header p { margin: 2px 0; font-size: 12px; }
        .garis { border-top: 1px dashed #000; margin: 10px 0; }
        
        table { width: 100%; font-size: 14px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .footer { text-align: center; margin-top: 15px; font-size: 12px; }
        
        /* Tombol Aksi (Tidak akan ikut terprint) */
        .aksi-kasir { text-align: center; margin-top: 30px; }
        .btn {
            padding: 8px 15px;
            background: #20c997;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-weight: bold;
        }
        
        /* HILANGKAN ELEMEN TERTENTU SAAT DIPRINT */
        @media print {
            body { border: none; margin: 0; }
            .aksi-kasir { display: none !important; } /* Sembunyikan tombol saat dicetak */
        }
    </style>
</head>
<body onload="window.print()"> 

    <div class="header">
        <h2>APOTEK DBC</h2>
        <p>Klinik & Apotek Terpadu</p>
        <p>Ruko CBD A-01 Grand Delta Sari, Waru, Sidoarjo</p>
    </div>
    
    <div class="garis"></div>
    
    <table border="0">
        <tr>
            <td>Tgl</td>
            <td>: <?php echo date('d/m/Y H:i', strtotime($data_trx['tgl_penjualan'])); ?></td>
        </tr>
        <tr>
            <td>Nota</td>
            <td>: #<?php echo $data_trx['id_penjualan']; ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td>: <?php echo ucfirst($data_trx['kasir']); ?></td>
        </tr>
    </table>

    <div class="garis"></div>

    <table border="0">
        <?php
        // Ambil Data Detail Obat yang dibeli
        $q_detail = mysqli_query($koneksi, "SELECT d.*, o.nama_obat FROM detail_penjualan d JOIN obat o ON d.id_obat = o.id_obat WHERE d.id_penjualan = '$id_penjualan'");
        
        while($d = mysqli_fetch_assoc($q_detail)){
        ?>
        <tr>
            <td colspan="3"><?php echo $d['nama_obat']; ?></td>
        </tr>
        <tr>
            <td><?php echo $d['jumlah']; ?> x</td>
            <td><?php echo number_format($d['harga_satuan'],0,',','.'); ?></td>
            <td class="text-right"><?php echo number_format($d['subtotal'],0,',','.'); ?></td>
        </tr>
        <?php } ?>
    </table>

    <div class="garis"></div>

    <table border="0">
        <tr>
            <td><strong>Total Bayar</strong></td>
            <td class="text-right"><strong>Rp <?php echo number_format($data_trx['total_bayar'],0,',','.'); ?></strong></td>
        </tr>
        <tr>
            <td>Tunai</td>
            <td class="text-right">Rp <?php echo number_format($data_trx['uang_kustomer'],0,',','.'); ?></td>
        </tr>
        <tr>
            <td>Kembalian</td>
            <td class="text-right">Rp <?php echo number_format($data_trx['kembalian'],0,',','.'); ?></td>
        </tr>
    </table>

    <div class="garis"></div>

    <div class="footer">
        <p>Terima kasih atas kunjungan Anda!</p>
        <p>Semoga lekas sembuh.</p>
    </div>

    <div class="aksi-kasir">
        <a href="kasir.php" class="btn">&laquo; Kembali ke Kasir</a>
    </div>

</body>
</html>