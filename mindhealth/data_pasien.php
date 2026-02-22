<?php
session_start();

// 1. CEK KEAMANAN LOGIN
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

// 2. CEK HAK AKSES (RBAC)
if(!in_array($_SESSION['role'], ['admin', 'petugas', 'dokter', 'apoteker'])){
    echo "<script>alert('Akses Ditolak! Anda tidak punya izin.'); window.location='dashboard.php';</script>";
    exit;
}

include 'config/koneksi.php';
// --- LOGIKA BIKIN NOMOR RM OTOMATIS ---
// Cari nomor RM paling besar (terakhir) di tabel pasien
$q_rm = mysqli_query($koneksi, "SELECT max(noRM) as kodeTerbesar FROM pasien");
$data_rm = mysqli_fetch_assoc($q_rm);
$rm_terakhir = $data_rm['kodeTerbesar'];

// Potong huruf "RM-" di depan, ambil angkanya saja, lalu ubah ke format integer
$urutan = (int) substr($rm_terakhir, 3, 3);

// Tambahkan 1 untuk pasien baru
$urutan++;

// Rangkai kembali dengan awalan "RM-" dan jadikan 3 digit angka (contoh: 001, 002)
$huruf = "RM-";
$noRM_otomatis = $huruf . sprintf("%03s", $urutan);
// 3. LOGIKA TAMBAH DATA
if (isset($_POST['simpan_pasien'])) {
    if(!in_array($_SESSION['role'], ['admin', 'petugas'])){
         echo "<script>alert('Akses Ditolak!'); window.location='data_pasien.php';</script>";
         exit;
    }
    $noRM = $_POST['noRM'];
    $nama = $_POST['nama'];
    $tgl_lahir = $_POST['tgl_lahir'];
    
    $insert = mysqli_query($koneksi, "INSERT INTO pasien (noRM, nama, tanggal_lahir, kuota_pasien) VALUES ('$noRM', '$nama', '$tgl_lahir', 1)");
    if ($insert) {
        echo "<script>alert('Data Pasien Berhasil Disimpan!'); window.location='data_pasien.php';</script>";
    } else {
        echo "<script>alert('Gagal Simpan: " . mysqli_error($koneksi) . "');</script>";
    }
}

// 4. LOGIKA HAPUS DATA (INI YANG KEMARIN KETINGGALAN)
if (isset($_GET['hapus'])) {
    // Cek lagi, cuma Admin & Petugas yang boleh hapus
    if(!in_array($_SESSION['role'], ['admin', 'petugas'])){
        echo "<script>alert('Akses Ditolak!'); window.location='data_pasien.php';</script>";
        exit;
    }

    $id = $_GET['hapus'];
    
    // Cek dulu apakah pasien ini sedang ada di antrean/pendaftaran?
    // Kalau ada, biasanya tidak boleh dihapus biar data tidak rusak (Integrity Constraint)
    $cek = mysqli_query($koneksi, "SELECT * FROM pendaftaran_poli WHERE noRM='$id'");
    if(mysqli_num_rows($cek) > 0){
        echo "<script>alert('Gagal! Pasien ini memiliki riwayat pendaftaran. Hapus dulu data pendaftarannya.'); window.location='data_pasien.php';</script>";
    } else {
        $hapus = mysqli_query($koneksi, "DELETE FROM pasien WHERE noRM='$id'");
        if($hapus){
            echo "<script>alert('Data Pasien Berhasil Dihapus!'); window.location='data_pasien.php';</script>";
        } else {
            echo "<script>alert('Gagal Hapus: " . mysqli_error($koneksi) . "');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pasien - MindHealth</title>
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
                <h2><i class="fas fa-user-injured text-primary"></i> Data Pasien</h2>
                
                <?php if(in_array($_SESSION['role'], ['admin', 'petugas'])) { ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                        <i class="fas fa-plus"></i> Tambah Pasien
                    </button>
                <?php } ?>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>No. RM</th>
                                <th>Nama Lengkap</th>
                                <th>Tanggal Lahir</th>
                                <th>Usia</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM pasien ORDER BY noRM DESC");
                            while ($row = mysqli_fetch_assoc($query)) {
                                $lahir = new DateTime($row['tanggal_lahir']);
                                $hari_ini = new DateTime();
                                $usia = $hari_ini->diff($lahir);
                            ?>
                            <tr>
                                <td><strong><?php echo $row['noRM']; ?></strong></td>
                                <td><?php echo $row['nama']; ?></td>
                                <td><?php echo date('d-m-Y', strtotime($row['tanggal_lahir'])); ?></td>
                                <td><?php echo $usia->y . " Tahun"; ?></td>
                                <td>
                                    <?php if(in_array($_SESSION['role'], ['admin', 'petugas'])) { ?>
                                        <a href="#" class="btn btn-sm btn-warning text-white"><i class="fas fa-edit"></i></a>
                                        
                                        <a href="data_pasien.php?hapus=<?php echo $row['noRM']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus pasien ini?')"><i class="fas fa-trash"></i></a>
                                    
                                    <?php } elseif($_SESSION['role'] == 'dokter') { ?>
                                        <a href="#" class="btn btn-sm btn-warning text-white"><i class="fas fa-edit"></i></a>
                                    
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

<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Tambah Pasien Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="" method="POST">
          <div class="modal-body">
            <div class="mb-3">
                <label class="form-label fw-bold">No. RM (Otomatis)</label>
                <input type="text" name="noRM" class="form-control bg-light" value="<?php echo $noRM_otomatis; ?>" readonly required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tgl_lahir" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="simpan_pasien" class="btn btn-primary">Simpan Data</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>