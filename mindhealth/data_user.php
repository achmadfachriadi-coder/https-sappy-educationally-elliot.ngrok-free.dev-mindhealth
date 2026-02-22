<?php
session_start();

// 1. Cek Login & Role (HANYA ADMIN)
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:index.php?pesan=belum_login");
    exit;
}
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Akses Ditolak!'); window.location='dashboard.php';</script>";
    exit;
}

include 'config/koneksi.php';

// --- LOGIKA TAMBAH USER ---
if (isset($_POST['simpan_user'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']); // Enkripsi MD5
    $role = $_POST['role'];

    $insert = mysqli_query($koneksi, "INSERT INTO user_login (username, password, role) VALUES ('$username', '$password', '$role')");

    if ($insert) {
        echo "<script>alert('User Berhasil Ditambahkan!'); window.location='data_user.php';</script>";
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($koneksi) . "');</script>";
    }
}

// --- LOGIKA HAPUS USER ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM user_login WHERE login_id='$id'");
    echo "<script>window.location='data_user.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen User - MindHealth</title>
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
                <h2><i class="fas fa-users-cog text-primary"></i> Manajemen User</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUser">
                    <i class="fas fa-plus"></i> Tambah Akun
                </button>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Username</th>
                                <th>Role / Hak Akses</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM user_login ORDER BY role ASC");
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($query)) {
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td class="fw-bold"><?php echo $row['username']; ?></td>
                                <td>
                                    <span class="badge bg-info text-dark"><?php echo strtoupper($row['role']); ?></span>
                                </td>
                                <td>
                                    <a href="data_user.php?hapus=<?php echo $row['login_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus user ini?')"><i class="fas fa-trash"></i></a>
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

<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Buat Akun Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="" method="POST">
          <div class="modal-body">
            <div class="mb-3">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Role</label>
                <select name="role" class="form-select" required>
                    <option value="admin">Admin</option>
                    <option value="dokter">Dokter</option>
                    <option value="petugas">Petugas Pendaftaran</option>
                    <option value="apoteker">Apoteker</option>
                    <option value="manajemen">Manajemen</option>
                </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="simpan_user" class="btn btn-primary">Simpan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>