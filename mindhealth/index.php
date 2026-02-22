<?php
session_start();
include 'config/koneksi.php';

// --- LOGIKA LOGIN ---
if (isset($_POST['login_btn'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']); // Enkripsi inputan password

    // Cek user di database
    $query = mysqli_query($koneksi, "SELECT * FROM user_login WHERE username='$username' AND password='$password'");
    $cek = mysqli_num_rows($query);

    if ($cek > 0) {
        // Ambil data user
        $data = mysqli_fetch_assoc($query);
        
        // Set Session agar sistem tahu user sudah login
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $data['role'];
        $_SESSION['status'] = "login";

        echo "<script>alert('Login Berhasil!'); window.location='dashboard.php';</script>";
    } else {
        echo "<script>alert('Login Gagal! Username atau Password Salah.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        body {
            /* Background Gradient */
            background: linear-gradient(135deg, #0d6efd 0%, #20c997 100%);
            height: 100vh; /* Full layar */
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-login {
            width: 400px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        /* CSS Baru untuk gambar logo (Diperbesar 2x lipat) */
        .logo-icon {
            width: 160px; /* Asalnya 80px, sekarang 160px */
            height: auto;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="card card-login bg-white p-4">
    <div class="text-center mb-4">
        <img src="assets/images/logo.png" alt="Logo Apotek DBC" class="logo-icon">
        <h3 class="fw-bold text-success mt-2">Apotek DBC</h3>
        <p class="text-muted">Silakan Login untuk Masuk</p>
    </div>

    <?php 
    if(isset($_GET['pesan'])){
        if($_GET['pesan'] == "belum_login"){
            echo "<div class='alert alert-danger text-center p-1'>Anda harus login dulu!</div>";
        } else if($_GET['pesan'] == "logout"){
            echo "<div class='alert alert-success text-center p-1'>Anda berhasil logout</div>";
        }
    }
    ?>

    <form action="" method="POST">
        <div class="mb-3">
            <label class="form-label fw-bold">Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
        </div>
        <button type="submit" name="login_btn" class="btn btn-success w-100 py-2 fw-bold">MASUK SEKARANG</button>
    </form>
</div>

</body>
</html>