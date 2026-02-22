<?php
session_start();
include 'config/koneksi.php';

// --- 1. CEK LOGIN & ROLE ---
// Izinkan 'admin' DAN 'dokter' masuk
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['dokter', 'admin'])) {
    // Arahkan ke index.php (bukan login.php biar gak 404)
    header("location:index.php"); 
    exit;
}

$user_yang_login = $_SESSION['username']; 
$role_user = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Pemeriksaan & Antrean - MindHealth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            
            <div class="alert alert-primary shadow-sm border-0">
                <i class="fas fa-user-circle"></i> Halo, <strong><?= ucfirst($user_yang_login) ?></strong> (<?= ucfirst($role_user) ?>). 
                
                <?php if($role_user == 'admin') { ?>
                    Berikut adalah <b>SELURUH</b> antrean pasien di Rumah Sakit.
                <?php } else { ?>
                    Berikut adalah pasien yang terdaftar untuk <b>ANDA</b> hari ini.
                <?php } ?>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white text-primary fw-bold">
                    <h5 class="mb-0"><i class="fas fa-list-ul"></i> Daftar Antrean Pasien</h5>
                </div>
                <div class="card-body">
                    
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">No Antrean</th>
                                <th>Nama Pasien</th>
                                <th>Dokter Tujuan</th> <th>Jam Daftar</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // ==========================================
                            // LOGIKA QUERY CANGGIH (Admin vs Dokter)
                            // ==========================================
                            
                            if ($role_user == 'admin') {
                                // JIKA ADMIN: Tampilkan SEMUA data (Tanpa filter username)
                                $query_sql = "SELECT p.*, ps.nama AS nama_pasien, u.username as nama_dokter 
                                              FROM pendaftaran_poli p
                                              JOIN user_login u ON p.id_dokter = u.login_id
                                              JOIN pasien ps ON p.noRM = ps.noRM
                                              WHERE p.status_pendaftaran = 'Menunggu'
                                              ORDER BY p.id_daftar ASC";
                            } else {
                                // JIKA DOKTER: Filter berdasarkan username dia saja
                                $query_sql = "SELECT p.*, ps.nama AS nama_pasien, u.username as nama_dokter 
                                              FROM pendaftaran_poli p
                                              JOIN user_login u ON p.id_dokter = u.login_id
                                              JOIN pasien ps ON p.noRM = ps.noRM
                                              WHERE u.username = '$user_yang_login' 
                                              AND p.status_pendaftaran = 'Menunggu'
                                              ORDER BY p.id_daftar ASC";
                            }

                            $query = mysqli_query($koneksi, $query_sql);

                            if (mysqli_num_rows($query) > 0) {
                                while ($row = mysqli_fetch_assoc($query)) {
                            ?>
                                <tr>
                                    <td class="text-center fw-bold fs-5"><?= $row['id_daftar'] ?></td>
                                    
                                    <td>
                                        <span class="fw-bold"><?= $row['nama_pasien'] ?></span><br>
                                        <small class="text-muted"><?= $row['noRM'] ?></small>
                                    </td>
                                    
                                    <td>
                                        <span class="badge bg-info text-dark"> <?= ($row['nama_dokter']) ?></span>
                                    </td>

                                    <td><?= $row['jam_mulai'] ?></td>
                                    
                                    <td><span class="badge bg-warning text-dark">Menunggu</span></td>
                                    <td class="text-center">
                                        <?php if($role_user == 'dokter') { ?>
                                            <a href="form_periksa.php?id=<?= $row['id_daftar'] ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-stethoscope"></i> Periksa
                                            </a>
                                        <?php } else { ?>
                                            <button class="btn btn-secondary btn-sm" disabled>
                                                <i class="fas fa-eye"></i> Monitor
                                            </button>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                ?>
                                <tr>
                                    <td colspan='6' class='text-center text-muted py-5'>
                                        <i class='fas fa-clipboard-check fa-3x mb-3 text-secondary'></i><br>
                                        <h5>Tidak ada antrean pasien saat ini.</h5>
                                    </td>
                                </tr>
                                <?php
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