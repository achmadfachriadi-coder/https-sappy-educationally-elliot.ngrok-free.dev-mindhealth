<?php
session_start();
include 'config/koneksi.php';

// Cek Login & Hak Akses (Admin, Apoteker, Manajemen)
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'apoteker', 'manajemen'])) {
    echo "<script>alert('Akses Ditolak! Khusus Manajemen & Apoteker.'); window.location='dashboard.php';</script>";
    exit;
}

// Set Default Tanggal (Hari ini)
$tgl_awal = isset($_POST['tgl_awal']) ? $_POST['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_POST['tgl_akhir']) ? $_POST['tgl_akhir'] : date('Y-m-d');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pendapatan - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> 
        body { background-color: #f4f6f9; } 
        @media print {
            .sidebar, .btn, .form-filter, .navbar { display: none !important; }
            .col-md-10 { width: 100% !important; flex: 0 0 100%; max-width: 100%; }
            body { background-color: white; }
            .card { border: none !important; box-shadow: none !important; }
            .print-break { page-break-before: always; } /* Memisahkan halaman saat diprint */
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2 class="text-success fw-bold mb-4"><i class="fas fa-file-invoice-dollar"></i> Laporan Pendapatan Kasir</h2>
            
            <div class="card shadow-sm border-0 mb-4 form-filter">
                <div class="card-body bg-light">
                    <form method="POST" class="row align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success"><i class="fas fa-search"></i> Tampilkan</button>
                            <button type="button" class="btn btn-secondary ms-2" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                <div class="col-md-7">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-dark text-white fw-bold">
                            <i class="fas fa-receipt"></i> Daftar Transaksi: <?= date('d/m/Y', strtotime($tgl_awal)) ?> s/d <?= date('d/m/Y', strtotime($tgl_akhir)) ?>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">No</th>
                                        <th>Waktu</th>
                                        <th>Nota</th>
                                        <th>Kasir</th>
                                        <th class="text-end">Total (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    $grand_total = 0;
                                    $query = mysqli_query($koneksi, "SELECT * FROM penjualan WHERE DATE(tgl_penjualan) BETWEEN '$tgl_awal' AND '$tgl_akhir' ORDER BY tgl_penjualan ASC");
                                    
                                    if(mysqli_num_rows($query) > 0){
                                        while($row = mysqli_fetch_assoc($query)){
                                            $grand_total += $row['total_bayar'];
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td><?= date('d/m H:i', strtotime($row['tgl_penjualan'])) ?></td>
                                        <td>#<?= $row['id_penjualan'] ?></td>
                                        <td><?= ucfirst($row['kasir']) ?></td>
                                        <td class="text-end fw-bold text-success"><?= number_format($row['total_bayar'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo "<tr><td colspan='5' class='text-center text-muted py-4'>Tidak ada transaksi pada periode ini.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-warning">
                                        <td colspan="4" class="text-end fw-bold">TOTAL PENDAPATAN :</td>
                                        <td class="text-end fw-bold text-danger">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-5 print-break">
                    <div class="card shadow-sm border-0 border-success">
                        <div class="card-header bg-success text-white fw-bold">
                            <i class="fas fa-chart-pie"></i> Rincian Pendapatan per Obat
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Obat</th>
                                        <th class="text-center">Terjual (Qty)</th>
                                        <th class="text-end">Subtotal (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Query menggabungkan detail_penjualan, penjualan, dan obat untuk menjumlahkan per item
                                    $q_item = mysqli_query($koneksi, "
                                        SELECT o.nama_obat, SUM(d.jumlah) as total_qty, SUM(d.subtotal) as total_pendapatan
                                        FROM detail_penjualan d
                                        JOIN penjualan p ON d.id_penjualan = p.id_penjualan
                                        JOIN obat o ON d.id_obat = o.id_obat
                                        WHERE DATE(p.tgl_penjualan) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                        GROUP BY d.id_obat
                                        ORDER BY total_pendapatan DESC
                                    ");

                                    if(mysqli_num_rows($q_item) > 0){
                                        while($item = mysqli_fetch_assoc($q_item)){
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= $item['nama_obat'] ?></td>
                                        <td class="text-center"><?= $item['total_qty'] ?></td>
                                        <td class="text-end text-success fw-bold"><?= number_format($item['total_pendapatan'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center text-muted py-4'>Data kosong.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>