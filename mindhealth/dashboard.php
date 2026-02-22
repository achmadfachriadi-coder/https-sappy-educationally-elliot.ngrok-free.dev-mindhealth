<?php
session_start();

// 1. CEK KEAMANAN
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

// 2. KONEKSI DATABASE
include 'config/koneksi.php';
$role = $_SESSION['role'];

// 3. LOGIKA STATISTIK DASAR
// Hitung Total Pasien
$q_pasien = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pasien");
$d_pasien = mysqli_fetch_assoc($q_pasien);

// Hitung Total Dokter
$q_dokter = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM dokter");
$d_dokter = mysqli_fetch_assoc($q_dokter);

// Hitung Janji Temu (Pendaftaran) Hari Ini
$tgl_ini = date('Y-m-d');
$q_janji = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran_poli WHERE tgl_daftar='$tgl_ini'");
$d_janji = mysqli_fetch_assoc($q_janji);

// Hitung Pendapatan Kasir Hari Ini
$q_pendapatan = mysqli_query($koneksi, "SELECT SUM(total_bayar) as total FROM penjualan WHERE DATE(tgl_penjualan)='$tgl_ini'");
$d_pendapatan = mysqli_fetch_assoc($q_pendapatan);
$pendapatan_hari_ini = $d_pendapatan['total'] ? $d_pendapatan['total'] : 0;

// 4. SIAPKAN DATA GRAFIK (7 Hari Terakhir)
$label_tanggal = [];
$data_pendapatan = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $label_tanggal[] = date('d M', strtotime($tgl)); // Format: 20 Feb
    
    $q_grafik = mysqli_query($koneksi, "SELECT SUM(total_bayar) as total FROM penjualan WHERE DATE(tgl_penjualan)='$tgl'");
    $d_grafik = mysqli_fetch_assoc($q_grafik);
    $data_pendapatan[] = $d_grafik['total'] ? $d_grafik['total'] : 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f4f6f9; }
        .card-stats { border: none; border-radius: 10px; color: white; transition: 0.3s; }
        .card-stats:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-success">Selamat Datang di Apotek DBC</h2>
            </div>

            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card card-stats bg-primary p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Total Pasien</h6>
                                <h2 class="fw-bold mb-0"><?php echo $d_pasien['total']; ?></h2>
                                <small><i class="fas fa-users"></i> Terdaftar</small>
                            </div>
                            <i class="fas fa-user-injured fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card card-stats bg-info p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Jumlah Dokter</h6>
                                <h2 class="fw-bold mb-0"><?php echo $d_dokter['total']; ?></h2>
                                <small><i class="fas fa-user-md"></i> Aktif</small>
                            </div>
                            <i class="fas fa-user-md fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card card-stats bg-warning text-dark p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Janji Temu Hari Ini</h6>
                                <h2 class="fw-bold mb-0"><?php echo $d_janji['total']; ?></h2>
                                <small><i class="fas fa-calendar-check"></i> Antrean</small>
                            </div>
                            <i class="fas fa-clipboard-list fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>

                <?php if(in_array($role, ['admin', 'apoteker', 'manajemen'])) { ?>
                <div class="col-md-3 mb-3">
                    <div class="card card-stats bg-success p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Pendapatan Hari Ini</h6>
                                <h3 class="fw-bold mb-0">Rp <?= number_format($pendapatan_hari_ini, 0, ',', '.') ?></h3>
                                <small><i class="fas fa-cash-register"></i> Kasir Masuk</small>
                            </div>
                            <i class="fas fa-coins fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>

            <div class="row">
                
                <?php if(in_array($role, ['admin', 'apoteker', 'manajemen'])) { ?>
                <div class="col-md-7 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold">
                            <i class="fas fa-chart-line text-success"></i> Grafik Pendapatan 7 Hari Terakhir
                        </div>
                        <div class="card-body">
                            <canvas id="grafikPendapatan"></canvas>
                        </div>
                    </div>
                </div>
                <?php } ?>

                <div class="col-md-5 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold">
                            <i class="fas fa-user-clock text-primary"></i> Pendaftaran Pasien Terakhir
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>No. RM</th>
                                        <th>Nama Pasien</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = mysqli_query($koneksi, "SELECT p.*, ps.nama FROM pendaftaran_poli p JOIN pasien ps ON p.noRM = ps.noRM ORDER BY p.id_daftar DESC LIMIT 5");
                                    
                                    if(mysqli_num_rows($query) > 0) {
                                        while ($row = mysqli_fetch_assoc($query)) {
                                            $badge = ($row['status_pendaftaran'] == 'Selesai') ? 'success' : 'warning text-dark';
                                    ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $row['noRM']; ?></span></td>
                                        <td class="fw-bold"><?php echo $row['nama']; ?> <br><small class="text-muted fw-normal"><?= date('d/m/Y', strtotime($row['tgl_daftar'])) ?></small></td>
                                        <td><span class="badge bg-<?php echo $badge; ?>"><?php echo $row['status_pendaftaran']; ?></span></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center text-muted py-4'>Belum ada data pendaftaran.</td></tr>";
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

<script>
    // Ambil data array dari PHP ke Javascript
    const labelTanggal = <?php echo json_encode($label_tanggal); ?>;
    const dataPendapatan = <?php echo json_encode($data_pendapatan); ?>;

    const ctx = document.getElementById('grafikPendapatan').getContext('2d');
    const grafikPendapatan = new Chart(ctx, {
        type: 'line', // Bisa diganti 'bar' jika ingin bentuk batang
        data: {
            labels: labelTanggal,
            datasets: [{
                label: 'Pendapatan Harian (Rp)',
                data: dataPendapatan,
                backgroundColor: 'rgba(32, 201, 151, 0.2)', // Warna hijau transparan
                borderColor: 'rgba(32, 201, 151, 1)', // Warna hijau solid
                borderWidth: 3,
                pointBackgroundColor: '#0d6efd',
                pointRadius: 5,
                fill: true,
                tension: 0.4 // Membuat garisnya melengkung (smooth)
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }, // Sembunyikan legenda
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let value = context.raw;
                            return 'Rp ' + value.toLocaleString('id-ID'); // Format mata uang saat di-hover
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID'); // Format label Y
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>