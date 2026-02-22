<?php
session_start();

// 1. CEK LOGIN
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

// 2. CEK HAK AKSES (RBAC) - Hanya Admin, Petugas, Dokter, Manajemen
if(!in_array($_SESSION['role'], ['admin', 'petugas', 'dokter', 'manajemen'])){
    echo "<script>alert('Akses Ditolak!'); window.location='dashboard.php';</script>";
    exit;
}

include 'config/koneksi.php';

// --- LOGIKA TAMBAH DOKTER (Hanya Admin) ---
if (isset($_POST['simpan_dokter']) && $_SESSION['role'] == 'admin') {
    $nama = $_POST['nama'];
    $spesialisasi = $_POST['spesialisasi'];
    $telepon = $_POST['telepon'];
    $username = $_POST['username']; // <--- INI YANG BARU KITA TAMBAH
    
    // Simpan ke database termasuk username-nya
    $insert = mysqli_query($koneksi, "INSERT INTO dokter (nama, spesialisasi, telepon, username) VALUES ('$nama', '$spesialisasi', '$telepon', '$username')");
    
    if ($insert) {
        echo "<script>alert('Dokter Berhasil Ditambahkan!'); window.location='data_dokter.php';</script>";
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($koneksi) . "');</script>";
    }
}

// --- LOGIKA HAPUS DOKTER (Hanya Admin) ---
if (isset($_GET['hapus']) && $_SESSION['role'] == 'admin') {
    $id = $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM dokter WHERE id_dokter='$id'");
    echo "<script>window.location='data_dokter.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Dokter - MindHealth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-md text-primary"></i> Data Dokter</h2>
                
                <?php if($_SESSION['role'] == 'admin') { ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalDokter">
                        <i class="fas fa-plus"></i> Tambah Dokter
                    </button>
                <?php } ?>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Dokter</th>
                                <th>Spesialisasi (Poli)</th>
                                <th>Username Login</th> <th>Kontak (HP)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM dokter ORDER BY id_dokter DESC");
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($query)) {
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td class="fw-bold"><?php echo $row['nama']; ?></td>
                                <td><span class="badge bg-info text-dark"><?php echo $row['spesialisasi']; ?></span></td>
                                
                                <td>
                                    <?php 
                                    if(!empty($row['username'])) {
                                        echo "<span class='text-success'><i class='fas fa-user-check'></i> ".$row['username']."</span>";
                                    } else {
                                        echo "<span class='text-danger fs-6'><i class='fas fa-exclamation-circle'></i> Belum Link</span>";
                                    }
                                    ?>
                                </td>

                                <td><?php echo $row['telepon']; ?></td>
                                <td>
                                    <?php if($_SESSION['role'] == 'admin') { ?>
                                        <a href="data_dokter.php?hapus=<?php echo $row['id_dokter']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data dokter ini?')"><i class="fas fa-trash"></i></a>
                                    <?php } else { ?>
                                        <span class="badge bg-secondary">Read Only</span>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if($_SESSION['role'] == 'admin') { ?>
<div class="modal fade" id="modalDokter" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Tambah Dokter Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="" method="POST">
          <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap & Gelar</label>
                <input type="text" name="nama" class="form-control" placeholder="Contoh: Dr. Budi Santoso, Sp.PD" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold text-primary">Username Akun Login</label>
                <input type="text" name="username" class="form-control" placeholder="Cth: dr_budi (Harus sama dengan di Users System)" required>
                <small class="text-muted">Pastikan username ini sudah dibuat di menu <b>Users System</b>.</small>
            </div>

            <div class="mb-3">
                <label class="form-label">Spesialisasi</label>
                <select name="spesialisasi" class="form-select" required>
                    <option value="Umum">Umum</option>
                    <option value="Penyakit Dalam">Penyakit Dalam</option>
                    <option value="Gigi">Gigi</option>
                    <option value="Anak">Anak</option>
                    <option value="Bedah">Bedah</option>
                    <option value="Kandungan">Kandungan (Obgyn)</option>
                    <option value="Mata">Mata</option>
                    <option value="THT">THT</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Telepon/HP</label>
                <input type="text" name="telepon" class="form-control" placeholder="081xxxxxxx" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="simpan_dokter" class="btn btn-primary">Simpan Data</button>
          </div>
      </form>
    </div>
  </div>
</div>
<?php } ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>