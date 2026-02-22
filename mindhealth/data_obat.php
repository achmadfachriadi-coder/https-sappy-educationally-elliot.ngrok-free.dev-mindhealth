<?php
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}

if(!in_array($_SESSION['role'], ['admin', 'apoteker'])){
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Farmasi.'); window.location='dashboard.php';</script>";
    exit;
}

include 'config/koneksi.php';

// --- LOGIKA TAMBAH OBAT & CATAT KARTU STOK ---
if (isset($_POST['simpan_obat'])) {
    $nama_obat = $_POST['nama_obat'];
    $stok = $_POST['stok'];
    $expired_date = $_POST['expired_date']; 

    // Satuan 1 (Dasar/Terkecil)
    $satuan_1 = $_POST['satuan_1'];
    $harga_1 = $_POST['harga_1'];

    // Satuan 2 (Menengah)
    $satuan_2 = $_POST['satuan_2'];
    $konversi_2 = empty($_POST['konversi_2']) ? 0 : $_POST['konversi_2'];
    $harga_2 = empty($_POST['harga_2']) ? 0 : $_POST['harga_2'];

    // Satuan 3 (Terbesar)
    $satuan_3 = $_POST['satuan_3'];
    $konversi_3 = empty($_POST['konversi_3']) ? 0 : $_POST['konversi_3'];
    $harga_3 = empty($_POST['harga_3']) ? 0 : $_POST['harga_3'];

    $insert = mysqli_query($koneksi, "INSERT INTO obat (nama_obat, stok, expired_date, satuan_1, harga_1, satuan_2, konversi_2, harga_2, satuan_3, konversi_3, harga_3) VALUES ('$nama_obat', '$stok', '$expired_date', '$satuan_1', '$harga_1', '$satuan_2', '$konversi_2', '$harga_2', '$satuan_3', '$konversi_3', '$harga_3')");

    if ($insert) {
        // --- LOGIKA KARTU STOK OTOMATIS ---
        $id_obat_baru = mysqli_insert_id($koneksi); 
        $tgl_log = date('Y-m-d H:i:s');
        $user_aktif = $_SESSION['username'];
        
        mysqli_query($koneksi, "INSERT INTO kartu_stok (id_obat, tgl_log, jenis, jumlah, sisa_stok, keterangan, user) VALUES ('$id_obat_baru', '$tgl_log', 'Masuk', '$stok', '$stok', 'Stok Awal (Input Baru)', '$user_aktif')");

        echo "<script>alert('Data Obat Berhasil Disimpan!'); window.location='data_obat.php';</script>";
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($koneksi) . "');</script>";
    }
}

// --- LOGIKA HAPUS OBAT (AMAN DARI FOREIGN KEY) ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Cek dulu apakah obat ini sedang nyangkut di riwayat pasien/kasir?
    $cek_pemeriksaan = mysqli_query($koneksi, "SELECT * FROM pemeriksaan WHERE id_obat='$id'");
    $cek_penjualan = mysqli_query($koneksi, "SELECT * FROM detail_penjualan WHERE id_obat='$id'");
    
    if (mysqli_num_rows($cek_pemeriksaan) > 0 || mysqli_num_rows($cek_penjualan) > 0) {
        // Jika ada datanya, tolak penghapusan!
        echo "<script>alert('GAGAL! Obat tidak bisa dihapus karena sudah ada di Riwayat Rekam Medis atau Transaksi Kasir. Jika tidak dijual lagi, biarkan saja stoknya 0.'); window.location='data_obat.php';</script>";
    } else {
        // Jika belum pernah dipakai, aman untuk dihapus
        mysqli_query($koneksi, "DELETE FROM kartu_stok WHERE id_obat='$id'");
        $hapus = mysqli_query($koneksi, "DELETE FROM obat WHERE id_obat='$id'");
        
        if($hapus) {
            echo "<script>alert('Obat berhasil dihapus!'); window.location='data_obat.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus: " . mysqli_error($koneksi) . "'); window.location='data_obat.php';</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Obat - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>body { background-color: #f4f6f9; }</style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-pills text-success"></i> Manajemen Obat (Farmasi)</h2>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalObat">
                    <i class="fas fa-plus"></i> Tambah Obat Baru
                </button>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Obat</th>
                                <th>Stok Dasar</th>
                                <th>Harga Dasar</th>
                                <th>Multi-Satuan Tersedia</th>
                                <th>ED</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM obat ORDER BY id_obat DESC");
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($query)) {
                                $stok_class = ($row['stok'] < 10) ? 'text-danger fw-bold' : 'text-dark';
                                
                                // Bikin Badge untuk satuan yang aktif
                                $badge_satuan = "<span class='badge bg-primary'>".$row['satuan_1']."</span> ";
                                if(!empty($row['satuan_2']) && $row['konversi_2'] > 0){
                                    $badge_satuan .= "<span class='badge bg-info'>".$row['satuan_2']."</span> ";
                                }
                                if(!empty($row['satuan_3']) && $row['konversi_3'] > 0){
                                    $badge_satuan .= "<span class='badge bg-warning text-dark'>".$row['satuan_3']."</span> ";
                                }

                                $exp_date = $row['expired_date'];
                                $exp_text = '-';
                                if (!empty($exp_date) && $exp_date != '0000-00-00') {
                                    $exp_text = date('d/m/Y', strtotime($exp_date));
                                    $hari_ini = new DateTime();
                                    $tgl_exp = new DateTime($exp_date);
                                    if ($tgl_exp < $hari_ini) {
                                        $exp_text = "<span class='text-danger fw-bold'>EXPIRED</span>";
                                    }
                                }
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td class="fw-bold"><?php echo $row['nama_obat']; ?></td>
                                <td class="<?php echo $stok_class; ?>"><?php echo $row['stok']; ?> <?php echo $row['satuan_1']; ?></td>
                                <td>Rp <?php echo number_format($row['harga_1'], 0, ',', '.'); ?></td>
                                <td><?php echo $badge_satuan; ?></td>
                                <td><?php echo $exp_text; ?></td>
                                <td>
                                    <a href="data_obat.php?hapus=<?php echo $row['id_obat']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i></a>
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

<div class="modal fade" id="modalObat" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Tambah Data & Stok Obat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="" method="POST">
          <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Obat</label>
                    <input type="text" name="nama_obat" class="form-control" placeholder="Contoh: Amoxicillin 500mg" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Stok Awal Terkecil</label>
                    <input type=\"number\" name="stok" class="form-control" value="0" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label text-danger">Expired Date</label>
                    <input type="date" name="expired_date" class="form-control" required>
                </div>
            </div>

            <hr>
            <h6 class="fw-bold text-primary">Pengaturan Multi-Satuan & Harga</h6>
            
            <div class="row bg-light p-2 mb-2 rounded border">
                <div class="col-md-12 fw-bold text-success mb-1">Satuan Dasar / Terkecil (Wajib)</div>
                <div class="col-md-4"><label class="small">Nama Satuan 1</label><input type="text" name="satuan_1" class="form-control" placeholder="Tablet / Kapsul" required></div>
                <div class="col-md-4"><label class="small">Isi (Konversi)</label><input type="text" class="form-control" value="1" readonly></div>
                <div class="col-md-4"><label class="small">Harga Satuan 1</label><input type="number" name="harga_1" class="form-control" required></div>
            </div>

            <div class="row bg-light p-2 mb-2 rounded border">
                <div class="col-md-12 fw-bold text-info mb-1">Satuan Menengah (Opsional)</div>
                <div class="col-md-4"><label class="small">Nama Satuan 2</label><input type="text" name="satuan_2" class="form-control" placeholder="Strip / Blister"></div>
                <div class="col-md-4"><label class="small">Isi (Berapa Satuan 1?)</label><input type="number" name="konversi_2" class="form-control" placeholder="Cth: 10"></div>
                <div class="col-md-4"><label class="small">Harga Satuan 2</label><input type="number" name="harga_2" class="form-control"></div>
            </div>

            <div class="row bg-light p-2 mb-2 rounded border">
                <div class="col-md-12 fw-bold text-warning mb-1">Satuan Terbesar (Opsional)</div>
                <div class="col-md-4"><label class="small">Nama Satuan 3</label><input type="text" name="satuan_3" class="form-control" placeholder="Box / Dus"></div>
                <div class="col-md-4"><label class="small">Isi (Berapa Satuan 1?)</label><input type="number" name="konversi_3" class="form-control" placeholder="Cth: 100"></div>
                <div class="col-md-4"><label class="small">Harga Satuan 3</label><input type="number" name="harga_3" class="form-control"></div>
            </div>

          </div>
          <div class="modal-footer">
            <button type="submit" name="simpan_obat" class="btn btn-success">Simpan Data</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>