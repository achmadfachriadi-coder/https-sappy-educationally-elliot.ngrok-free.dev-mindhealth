<?php
session_start();
// Cek Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

include 'config/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kunjungan - MindHealth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        /* CSS Khusus Cetak */
        @media print {
            .sidebar, .btn, .form-filter, .header-title { display: none !important; }
            .col-md-10 { width: 100% !important; flex: 0 0 100%; max-width: 100%; }
            body { background-color: white; }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            
            <h2 class="mb-4 header-title"><i class="fas fa-file-alt text-primary"></i> Laporan Rekam Medis</h2>

            <div class="card mb-4 form-filter shadow-sm">
                <div class="card-body bg-light">
                    <form action="" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Dari Tanggal</label>
                            <input type="date" name="tgl_mulai" class="form-control" value="<?= isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-01') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Sampai Tanggal</label>
                            <input type="date" name="tgl_selesai" class="form-control" value="<?= isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Tampilkan</button>
                            <button type="button" onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Cetak</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php
                    if(isset($_GET['tgl_mulai']) && isset($_GET['tgl_selesai'])){
                        $mulai = $_GET['tgl_mulai'];
                        $selesai = $_GET['tgl_selesai'];
                        echo "<h5 class='text-center mb-4'>Laporan Periode: <strong>$mulai</strong> s/d <strong>$selesai</strong></h5>";
                    } else {
                        echo "<h5 class='text-center mb-4'>Data Kunjungan Bulan Ini</h5>";
                    }
                    ?>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>No</th>
                                    <th>Tgl Periksa</th>
                                    <th>Pasien</th>
                                    <th>Dokter</th>
                                    <th>Keluhan (S)</th>
                                    <th>Diagnosa (A)</th>
                                    <th>Tindakan/Resep (P)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // --- QUERY UPDATE (Menggunakan tabel 'rekam_medis' & 'user_login') ---
                                $query_sql = "SELECT rm.*, p.noRM, ps.nama as nama_pasien, u.username as nama_dokter 
                                          FROM rekam_medis rm
                                          JOIN pendaftaran_poli p ON rm.id_daftar = p.id_daftar
                                          JOIN pasien ps ON p.noRM = ps.noRM
                                          JOIN user_login u ON p.id_dokter = u.login_id";
                                
                                // Filter Tanggal
                                if(isset($_GET['tgl_mulai']) && isset($_GET['tgl_selesai'])){
                                    $mulai = $_GET['tgl_mulai'];
                                    $selesai = $_GET['tgl_selesai'];
                                    // Tambahkan +1 hari di akhir agar data hari terakhir ikut terambil (karena format datetime)
                                    $query_sql .= " WHERE rm.tgl_periksa BETWEEN '$mulai 00:00:00' AND '$selesai 23:59:59'";
                                } else {
                                    // Default: Tampilkan data bulan ini saja biar tidak berat
                                    $bulan_ini = date('Y-m');
                                    $query_sql .= " WHERE rm.tgl_periksa LIKE '$bulan_ini%'";
                                }

                                $query_sql .= " ORDER BY rm.tgl_periksa DESC";
                                
                                $result = mysqli_query($koneksi, $query_sql);
                                $no = 1;
                                
                                if(mysqli_num_rows($result) > 0){
                                    while ($row = mysqli_fetch_assoc($result)) {
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['tgl_periksa'])); ?></td>
                                    <td>
                                        <strong><?php echo $row['nama_pasien']; ?></strong><br>
                                        <small class="text-muted"><?php echo $row['noRM']; ?></small>
                                    </td>
                                    <td><?php echo ($row['nama_dokter']); ?></td>
                                    <td><?php echo $row['keluhan']; ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo $row['diagnosa']; ?></span></td>
                                    <td><?php echo $row['tindakan']; ?> <br> <small class="text-muted"><?php echo $row['catatan_tambahan']; ?></small></td>
                                </tr>
                                <?php 
                                    } 
                                } else {
                                    echo "<tr><td colspan='7' class='text-center text-danger fw-bold py-3'>Belum ada data rekam medis pada periode ini.</td></tr>";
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>