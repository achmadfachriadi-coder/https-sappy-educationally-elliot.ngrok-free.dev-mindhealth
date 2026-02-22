<?php
$page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role']; // Ambil role user yang sedang login
?>

<div class="col-md-2 sidebar p-3">
    <h4 class="text-success fw-bold mb-4 d-flex align-items-center">
        <img src="assets/images/logo.png" alt="Logo Apotek" width="70" height="auto" class="me-2"> 
        Apotek DBC
    </h4>
    
    <div class="alert alert-info py-1 px-2 mb-4" style="font-size: 12px;">
        <i class="fas fa-user-circle"></i> Role: <b><?php echo ucfirst($role); ?></b>
    </div>

    <ul class="nav flex-column">
        
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo ($page == 'dashboard.php') ? 'active bg-light text-success' : ''; ?>">
                <i class="fas fa-home me-2"></i> Dashboard
            </a>
        </li>

        <?php if(in_array($role, ['admin', 'petugas', 'dokter', 'apoteker'])) { ?>
            <li class="nav-item">
                <a href="data_pasien.php" class="nav-link <?php echo ($page == 'data_pasien.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-user-injured me-2"></i> Data Pasien
                </a>
            </li>
        <?php } ?>

        <?php if(in_array($role, ['admin', 'petugas', 'dokter', 'manajemen'])) { ?>
            <li class="nav-item">
                <a href="data_dokter.php" class="nav-link <?php echo ($page == 'data_dokter.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-user-md me-2"></i> Data Dokter
                </a>
            </li>
        <?php } ?>

        <?php if(in_array($role, ['admin', 'petugas'])) { ?>
            <li class="nav-item">
                <a href="pendaftaran.php" class="nav-link <?php echo ($page == 'pendaftaran.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-clipboard-list me-2"></i> Pendaftaran Poli
                </a>
            </li>
        <?php } ?>

        <?php if(in_array($role, ['admin', 'apoteker'])) { ?>
            <li class="nav-item">
                <a href="kasir.php" class="nav-link <?php echo ($page == 'kasir.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-cash-register me-2"></i> Kasir Apotek
                </a>
            </li>
        <?php } ?>

        <?php if(in_array($role, ['admin', 'dokter'])) { ?>
            <li class="nav-item">
                <a href="pemeriksaan.php" class="nav-link <?php echo ($page == 'pemeriksaan.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-stethoscope me-2"></i> Pemeriksaan
                </a>
            </li>
        <?php } ?>

        <?php if(in_array($role, ['admin', 'apoteker'])) { ?>
            <li class="nav-item">
                <a href="data_obat.php" class="nav-link <?php echo ($page == 'data_obat.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-pills me-2"></i> Manajemen Obat
                </a>
            </li>
            <li class="nav-item">
                <a href="pembelian.php" class="nav-link <?php echo ($page == 'pembelian.php') ? 'active bg-light text-primary' : ''; ?>">
                    <i class="fas fa-truck-loading me-2"></i> Pembelian (Restock)
                </a>
            <li class="nav-item">
                <a href="kartu_stok.php" class="nav-link <?php echo ($page == 'kartu_stok.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-clipboard-list me-2"></i> Kartu Stok Obat
                </a>
            </li>
        <?php } ?>

        <li class="nav-item">
            <a href="laporan.php" class="nav-link <?php echo ($page == 'laporan.php') ? 'active bg-light text-success' : ''; ?>">
                <i class="fas fa-file-medical-alt me-2"></i> Laporan Medis
            </a>
        </li>

        <?php if(in_array($role, ['admin', 'apoteker', 'manajemen'])) { ?>
            <li class="nav-item">
                <a href="laporan_pendapatan.php" class="nav-link <?php echo ($page == 'laporan_pendapatan.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-file-invoice-dollar me-2"></i> Lap. Pendapatan
                </a>
            </li>
            <li class="nav-item">
                <a href="laporan_keuangan.php" class="nav-link <?php echo ($page == 'laporan_keuangan.php') ? 'active bg-light text-primary' : ''; ?>">
                    <i class="fas fa-chart-pie me-2"></i> Laporan Laba Rugi
                </a>
            </li>
        <?php } ?>

        <?php if($role == 'admin') { ?>
            <li class="nav-item">
                <a href="data_user.php" class="nav-link <?php echo ($page == 'data_user.php') ? 'active bg-light text-success' : ''; ?>">
                    <i class="fas fa-users-cog me-2"></i> Users System
                </a>
            </li>
        <?php } ?>

        <hr>
        <li class="nav-item">
            <a href="logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </li>
    </ul>
</div>