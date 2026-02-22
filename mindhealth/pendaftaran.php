<?php
session_start();

// 1. CEK LOGIN
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

// 2. CEK HAK AKSES (RBAC)
if(!in_array($_SESSION['role'], ['admin', 'petugas'])){
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Pendaftaran.'); window.location='dashboard.php';</script>";
    exit;
}

include 'config/koneksi.php';

// 3. LOGIKA SIMPAN PENDAFTARAN
if (isset($_POST['daftar_poli'])) {
    $noRM = $_POST['noRM'];
    $id_dokter = $_POST['id_dokter']; // Ini sekarang berisi login_id
    $tgl_daftar = date('Y-m-d');
    $jam_daftar = date('H:i:s');
    
    $insert = mysqli_query($koneksi, "INSERT INTO pendaftaran_poli (noRM, id_dokter, tgl_daftar, jam_mulai, status_pendaftaran) VALUES ('$noRM', '$id_dokter', '$tgl_daftar', '$jam_daftar', 'Menunggu')");
    
    if ($insert) {
        echo "<script>alert('Pendaftaran Berhasil! Pasien masuk antrean.'); window.location='pendaftaran.php';</script>";
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($koneksi) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Poli - MindHealth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2><i class="fas fa-clipboard-list text-primary"></i> Pendaftaran Poli Rawat Jalan</h2>
            <hr>

            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-primary text-white fw-bold">Form Pendaftaran</div>
                        <div class="card-body">
                            <form action="" method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Pasien</label>
                                    <select name="noRM" class="form-select" required>
                                        <option value="">-- Cari Nama Pasien --</option>
                                        <?php
                                        $pasien = mysqli_query($koneksi, "SELECT * FROM pasien ORDER BY nama ASC");
                                        while ($p = mysqli_fetch_assoc($pasien)) {
                                            echo "<option value='" . $p['noRM'] . "'>" . $p['noRM'] . " - " . $p['nama'] . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Pilih Dokter Tujuan</label>
                                    <select name="id_dokter" class="form-select" required>
                                        <option value="">-- Pilih Dokter --</option>
                                        <?php
                                        // --- PERBAIKAN DI SINI ---
                                        // Mengambil data dari user_login agar ID-nya cocok dengan dashboard dokter
                                        $dokter = mysqli_query($koneksi, "SELECT * FROM user_login WHERE role='dokter'");
                                        while ($d = mysqli_fetch_assoc($dokter)) {
                                            // Value = login_id (angka 7), Tampilan = Username (dr. Fachri)
                                            echo "<option value='" . $d['login_id'] . "'>" . ($d['username']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <button type="submit" name="daftar_poli" class="btn btn-success w-100 fw-bold"><i class="fas fa-save me-2"></i> Daftarkan Pasien</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white fw-bold text-primary">Antrean Hari Ini</div>
                        <div class="card-body">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>No. Antre</th>
                                        <th>Pasien</th>
                                        <th>Dokter Tujuan</th>
                                        <th>Jam</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Query Join ke user_login untuk menampilkan nama dokter yang benar
                                    $query = "SELECT p.*, ps.nama as nama_pasien, u.username as nama_dokter 
                                              FROM pendaftaran_poli p
                                              JOIN pasien ps ON p.noRM = ps.noRM
                                              LEFT JOIN user_login u ON p.id_dokter = u.login_id
                                              WHERE p.tgl_daftar = CURDATE() 
                                              ORDER BY p.id_daftar DESC";
                                    
                                    $result = mysqli_query($koneksi, $query);
                                    $no = 1;
                                    
                                    if(mysqli_num_rows($result) > 0) {
                                        while($row = mysqli_fetch_assoc($result)){
                                            $badge = 'warning';
                                            if($row['status_pendaftaran'] == 'Diperiksa') $badge = 'info';
                                            if($row['status_pendaftaran'] == 'Selesai') $badge = 'success';
                                    ?>
                                    <tr>
                                        <td class="text-center fw-bold"><?php echo $no++; ?></td>
                                        <td>
                                            <?php echo $row['nama_pasien']; ?> <br> 
                                            <small class="text-muted" style="font-size: 12px;"><?php echo $row['noRM']; ?></small>
                                        </td>
                                        <td><?php echo ($row['nama_dokter']); ?></td>
                                        <td><?php echo $row['jam_mulai']; ?></td>
                                        <td><span class="badge bg-<?php echo $badge; ?>"><?php echo $row['status_pendaftaran']; ?></span></td>
                                        
                                        <td>
                                            <a href="cetak_antrean.php?id=<?php echo $row['id_daftar']; ?>" target="_blank" class="btn btn-sm btn-secondary" title="Cetak Karcis">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php 
                                        } 
                                    } else { 
                                        echo "<tr><td colspan='6' class='text-center text-muted py-4'>Belum ada pendaftaran hari ini.</td></tr>";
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