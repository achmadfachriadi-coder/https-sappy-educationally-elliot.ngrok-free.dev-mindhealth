<?php
session_start();
include 'config/koneksi.php';

// Cek Login & Hak Akses (Hanya Admin, Apoteker, Manajemen)
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'apoteker', 'manajemen'])) {
    echo "<script>alert('Akses Ditolak! Khusus Manajemen.'); window.location='dashboard.php';</script>";
    exit;
}

// Set Default Tanggal (Otomatis 1 Bulan Penuh di bulan saat ini)
$tgl_awal = isset($_POST['tgl_awal']) ? $_POST['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_POST['tgl_akhir']) ? $_POST['tgl_akhir'] : date('Y-m-t');

// 1. HITUNG TOTAL PENDAPATAN (KASIR)
$q_pendapatan = mysqli_query($koneksi, "SELECT SUM(total_bayar) AS total_masuk FROM penjualan WHERE DATE(tgl_penjualan) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_pendapatan = mysqli_fetch_assoc($q_pendapatan);
$total_pendapatan = $d_pendapatan['total_masuk'] ? $d_pendapatan['total_masuk'] : 0;

// 2. HITUNG TOTAL PENGELUARAN (KULAKAN PBF)
$q_pengeluaran = mysqli_query($koneksi, "SELECT SUM(total_biaya) AS total_keluar FROM pembelian WHERE tgl_pembelian BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_pengeluaran = mysqli_fetch_assoc($q_pengeluaran);
$total_pengeluaran = $d_pengeluaran['total_keluar'] ? $d_pengeluaran['total_keluar'] : 0;

// 3. HITUNG LABA / RUGI BERSIH
$laba_rugi = $total_pendapatan - $total_pengeluaran;

// Penentu Warna dan Ikon Status Keuangan
if($laba_rugi > 0) {
    $status_keuangan = "LABA (UNTUNG)";
    $warna_status = "success";
    $ikon_status = "fa-arrow-trend-up";
} elseif ($laba_rugi < 0) {
    $status_keuangan = "RUGI";
    $warna_status = "danger";
    $ikon_status = "fa-arrow-trend-down";
} else {
    $status_keuangan = "SEIMBANG (BEP)";
    $warna_status = "secondary";
    $ikon_status = "fa-scale-balanced";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> 
        body { background-color: #f4f6f9; } 
        .card-stats { border: none; border-radius: 10px; color: white; transition: 0.3s; }
        .card-stats:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        @media print {
            .sidebar, .btn, .form-filter, .navbar { display: none !important; }
            .col-md-10 { width: 100% !important; flex: 0 0 100%; max-width: 100%; }
            body { background-color: white; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2 class="text-primary fw-bold mb-4"><i class="fas fa-chart-pie"></i> Laporan Keuangan (Laba / Rugi)</h2>
            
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
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Analisis Data</button>
                            <button type="button" class="btn btn-secondary ms-2" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card card-stats bg-success p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">Total Pendapatan Kasir</h5>
                                <h3 class="fw-bold mb-0">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h3>
                                <small>Uang Masuk Penjualan</small>
                            </div>
                            <i class="fas fa-cash-register fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card card-stats bg-danger p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">Total Pembelian (PBF)</h5>
                                <h3 class="fw-bold mb-0">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h3>
                                <small>Modal Belanja Obat</small>
                            </div>
                            <i class="fas fa-truck-loading fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card card-stats bg-<?= $warna_status ?> p-4 h-100 shadow">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1 text-uppercase fw-bold"><?= $status_keuangan ?></h5>
                                <h2 class="fw-bold mb-0">Rp <?= number_format(abs($laba_rugi), 0, ',', '.') ?></h2>
                                <small>Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> - <?= date('d/m/Y', strtotime($tgl_akhir)) ?></small>
                            </div>
                            <i class="fas <?= $ikon_status ?> fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info border-0 shadow-sm">
                <i class="fas fa-info-circle"></i> <strong>Catatan:</strong> Laporan ini menghitung selisih antara uang yang diterima oleh kasir apotek dengan total biaya faktur pembelian obat ke *Supplier* (Pedagang Besar Farmasi) pada rentang tanggal yang dipilih.
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>