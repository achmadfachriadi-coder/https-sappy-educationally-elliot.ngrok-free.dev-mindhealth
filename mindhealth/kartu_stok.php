<?php
session_start();
include 'config/koneksi.php';

// Cek Akses
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'apoteker', 'manajemen'])) {
    echo "<script>alert('Akses Ditolak!'); window.location='dashboard.php';</script>";
    exit;
}

// Filter Pencarian Obat
$filter_obat = isset($_GET['id_obat']) ? $_GET['id_obat'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Stok Obat - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2 class="text-success fw-bold mb-4"><i class="fas fa-clipboard-list"></i> Kartu Stok Obat</h2>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body bg-light">
                    <form method="GET" class="row align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Pilih Obat untuk Dilihat Riwayatnya</label>
                            <select name="id_obat" class="form-select" required>
                                <option value="">-- Pilih Obat --</option>
                                <?php
                                $q_obt = mysqli_query($koneksi, "SELECT * FROM obat ORDER BY nama_obat ASC");
                                while($o = mysqli_fetch_assoc($q_obt)){
                                    $selected = ($filter_obat == $o['id_obat']) ? 'selected' : '';
                                    echo "<option value='".$o['id_obat']."' $selected>".$o['nama_obat']."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Lihat Kartu Stok</button>
                            <?php if($filter_obat) { ?>
                                <a href="kartu_stok.php" class="btn btn-secondary ms-2"><i class="fas fa-sync"></i> Reset</a>
                            <?php } ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold">
                    Riwayat Pergerakan Stok
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light text-center">
                            <tr>
                                <th>Tanggal & Waktu</th>
                                <th>Nama Obat</th>
                                <th>Keterangan</th>
                                <th class="text-success">Masuk (In)</th>
                                <th class="text-danger">Keluar (Out)</th>
                                <th class="bg-warning">Sisa Stok</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if($filter_obat != ''){
                                $query = mysqli_query($koneksi, "SELECT k.*, o.nama_obat FROM kartu_stok k JOIN obat o ON k.id_obat = o.id_obat WHERE k.id_obat = '$filter_obat' ORDER BY k.tgl_log DESC");
                            } else {
                                // Jika belum difilter, tampilkan 20 aktivitas terakhir dari semua obat
                                $query = mysqli_query($koneksi, "SELECT k.*, o.nama_obat FROM kartu_stok k JOIN obat o ON k.id_obat = o.id_obat ORDER BY k.tgl_log DESC LIMIT 20");
                            }

                            if(mysqli_num_rows($query) > 0){
                                while($row = mysqli_fetch_assoc($query)){
                                    $masuk = ($row['jenis'] == 'Masuk') ? "<span class='text-success fw-bold'>+".$row['jumlah']."</span>" : "-";
                                    $keluar = ($row['jenis'] == 'Keluar') ? "<span class='text-danger fw-bold'>-".$row['jumlah']."</span>" : "-";
                            ?>
                            <tr>
                                <td class="text-center"><?= date('d/m/Y H:i', strtotime($row['tgl_log'])) ?></td>
                                <td class="fw-bold"><?= $row['nama_obat'] ?></td>
                                <td><?= $row['keterangan'] ?></td>
                                <td class="text-center bg-light"><?= $masuk ?></td>
                                <td class="text-center bg-light"><?= $keluar ?></td>
                                <td class="text-center fw-bold fs-5"><?= $row['sisa_stok'] ?></td>
                                <td class="text-center"><span class="badge bg-secondary"><?= ucfirst($row['user']) ?></span></td>
                            </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='7' class='text-center text-muted py-4'>Belum ada riwayat pergerakan stok untuk obat ini.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>