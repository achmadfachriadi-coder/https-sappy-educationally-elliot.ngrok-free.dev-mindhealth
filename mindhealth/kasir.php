<?php
session_start();
include 'config/koneksi.php';

if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'apoteker'])) {
    echo "<script>alert('Akses Ditolak!'); window.location='dashboard.php';</script>";
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// 1. TAMBAH KE KERANJANG DENGAN MULTI SATUAN
if (isset($_POST['tambah_cart'])) {
    // Format id_obat_satuan adalah "ID_OBAT-LEVEL", contoh: "5-1" 
    $raw_val = $_POST['id_obat_satuan'];
    $exp = explode("-", $raw_val);
    $id_obat = $exp[0];
    $level_satuan = $exp[1]; 
    
    $jumlah = $_POST['jumlah'];
    $id_periksa = isset($_POST['id_periksa']) ? $_POST['id_periksa'] : null;

    $q_obat = mysqli_query($koneksi, "SELECT * FROM obat WHERE id_obat='$id_obat'");
    $d_obat = mysqli_fetch_assoc($q_obat);

    // Tentukan Nama Satuan, Harga, dan Konversi berdasarkan pilihan
    if($level_satuan == 1) {
        $nama_satuan = $d_obat['satuan_1'];
        $harga_jual = $d_obat['harga_1'];
        $konversi = 1;
    } elseif ($level_satuan == 2) {
        $nama_satuan = $d_obat['satuan_2'];
        $harga_jual = $d_obat['harga_2'];
        $konversi = $d_obat['konversi_2'];
    } else {
        $nama_satuan = $d_obat['satuan_3'];
        $harga_jual = $d_obat['harga_3'];
        $konversi = $d_obat['konversi_3'];
    }

    $pengurangan_stok = $jumlah * $konversi;

    if ($d_obat['stok'] < $pengurangan_stok) {
        echo "<script>alert('Gagal! Stok tidak mencukupi.');</script>";
    } else {
        $cart_id = $id_obat . "_" . $level_satuan;

        if (isset($_SESSION['cart'][$cart_id])) {
            $_SESSION['cart'][$cart_id]['jumlah'] += $jumlah;
            $_SESSION['cart'][$cart_id]['pengurangan_stok'] += $pengurangan_stok;
            $_SESSION['cart'][$cart_id]['subtotal'] = $_SESSION['cart'][$cart_id]['jumlah'] * $harga_jual;
            if($id_periksa) $_SESSION['cart'][$cart_id]['id_periksa'] = $id_periksa; // Simpan id_periksa jika ada
        } else {
            $_SESSION['cart'][$cart_id] = [
                'id_asli' => $id_obat,
                'nama' => $d_obat['nama_obat'],
                'satuan' => $nama_satuan,
                'harga' => $harga_jual,
                'jumlah' => $jumlah,
                'konversi' => $konversi,
                'pengurangan_stok' => $pengurangan_stok,
                'subtotal' => $harga_jual * $jumlah,
                'id_periksa' => $id_periksa
            ];
        }
    }
}

if (isset($_GET['hapus_cart'])) {
    $id_hapus = $_GET['hapus_cart'];
    unset($_SESSION['cart'][$id_hapus]);
    header("location:kasir.php");
}

// 3. PROSES PEMBAYARAN & CATAT STOK
if (isset($_POST['proses_bayar'])) {
    if (empty($_SESSION['cart'])) {
         echo "<script>alert('Keranjang kosong!');</script>";
    } else {
        $uang_kustomer = $_POST['uang_kustomer'];
        $total_bayar = $_POST['total_bayar_hidden'];
        $kembalian = $uang_kustomer - $total_bayar;

        if ($uang_kustomer < $total_bayar) {
            echo "<script>alert('Uang pelanggan kurang!');</script>";
        } else {
            $tgl = date('Y-m-d H:i:s');
            $kasir = $_SESSION['username'];

            mysqli_query($koneksi, "INSERT INTO penjualan (tgl_penjualan, total_bayar, uang_kustomer, kembalian, kasir) VALUES ('$tgl', '$total_bayar', '$uang_kustomer', '$kembalian', '$kasir')");
            $id_penjualan = mysqli_insert_id($koneksi); 

            foreach ($_SESSION['cart'] as $cart_id => $item) {
                $id_obat = $item['id_asli'];
                $jml = $item['jumlah'];
                $pengurangan = $item['pengurangan_stok'];
                $harga = $item['harga'];
                $sub = $item['subtotal'];
                $nama_satuan = $item['satuan'];
                
                // Simpan detail
                mysqli_query($koneksi, "INSERT INTO detail_penjualan (id_penjualan, id_obat, jumlah, harga_satuan, subtotal) VALUES ('$id_penjualan', '$id_obat', '$jml', '$harga', '$sub')");
                
                // Potong Stok Terkecil
                mysqli_query($koneksi, "UPDATE obat SET stok = stok - $pengurangan WHERE id_obat = '$id_obat'");

                // Catat Kartu Stok
                $q_sisa = mysqli_query($koneksi, "SELECT stok FROM obat WHERE id_obat = '$id_obat'");
                $d_sisa = mysqli_fetch_assoc($q_sisa);
                $sisa_stok_baru = $d_sisa['stok'];

                $ket_stok = isset($item['id_periksa']) ? "Terjual Resep (Nota #$id_penjualan) - $jml $nama_satuan" : "Terjual Bebas (Nota #$id_penjualan) - $jml $nama_satuan";
                mysqli_query($koneksi, "INSERT INTO kartu_stok (id_obat, tgl_log, jenis, jumlah, sisa_stok, keterangan, user) VALUES ('$id_obat', '$tgl', 'Keluar', '$pengurangan', '$sisa_stok_baru', '$ket_stok', '$kasir')");

                // Update status resep dokter
                if(!empty($item['id_periksa'])) {
                    $id_px = $item['id_periksa'];
                    mysqli_query($koneksi, "UPDATE pemeriksaan SET status_tebus = 'Sudah' WHERE id_periksa = '$id_px'");
                }
            }

            unset($_SESSION['cart']);
            echo "<script>
                    alert('Pembayaran Berhasil!'); 
                    window.location.href = 'cetak_nota.php?id=$id_penjualan'; 
                  </script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir Apotek - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2 class="text-success fw-bold mb-4"><i class="fas fa-cash-register"></i> Kasir Apotek Multi-Satuan</h2>
            
            <div class="row">
                <div class="col-md-4">
                    
                    <div class="card shadow-sm border-0 mb-4 border-warning">
                        <div class="card-header bg-warning text-dark fw-bold"><i class="fas fa-file-prescription"></i> Antrean Resep Poli</div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php
                                // Menggunakan o.harga_1 dan o.satuan_1 karena kolom database sudah kita ubah
                                $q_resep = mysqli_query($koneksi, "SELECT p.*, o.nama_obat, o.harga_1 as harga, o.satuan_1, ps.nama as nama_pasien FROM pemeriksaan p JOIN pendaftaran_poli pd ON p.id_daftar = pd.id_daftar JOIN pasien ps ON pd.noRM = ps.noRM JOIN obat o ON p.id_obat = o.id_obat WHERE p.status_tebus = 'Belum'");
                                
                                if(mysqli_num_rows($q_resep) > 0){
                                    while($r = mysqli_fetch_assoc($q_resep)){
                                ?>
                                      <li class='list-group-item d-flex justify-content-between align-items-center bg-light'>
                                        <div>
                                            <strong class="text-primary"><?= $r['nama_pasien'] ?></strong><br>
                                            <small class="fw-bold"><?= $r['nama_obat'] ?> (<?= $r['jumlah_obat'] ?> <?= $r['satuan_1'] ?>)</small><br>
                                            <small class="text-muted"><i class="fas fa-info-circle"></i> <?= $r['aturan_pakai'] ?></small>
                                        </div>
                                        <form method='POST' style='margin:0;'>
                                            <input type='hidden' name='id_obat_satuan' value='<?= $r['id_obat'] ?>-1'>
                                            <input type='hidden' name='jumlah' value='<?= $r['jumlah_obat'] ?>'>
                                            <input type='hidden' name='id_periksa' value='<?= $r['id_periksa'] ?>'>
                                            <button type='submit' name='tambah_cart' class='btn btn-sm btn-primary'><i class='fas fa-arrow-right'></i> Proses</button>
                                        </form>
                                      </li>
                                <?php
                                    }
                                } else {
                                    echo "<li class='list-group-item text-muted text-center py-3'>Tidak ada antrean resep dari poli.</li>";
                                }
                                ?>
                            </ul>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-success text-white fw-bold">Beli Obat Bebas (Swamedikasi)</div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Obat & Satuan</label>
                                    <select name="id_obat_satuan" class="form-select" required>
                                        <option value="">-- Pilih Obat --</option>
                                        <?php
                                        $q_obt = mysqli_query($koneksi, "SELECT * FROM obat WHERE stok > 0 ORDER BY nama_obat ASC");
                                        while($o = mysqli_fetch_assoc($q_obt)){
                                            $stok = $o['stok'];
                                            echo "<option value='".$o['id_obat']."-1'>".$o['nama_obat']." - ".$o['satuan_1']." (Tersedia: $stok | Rp ".number_format($o['harga_1'],0,',','.').")</option>";
                                            
                                            if(!empty($o['satuan_2']) && $o['konversi_2'] > 0){
                                                $stok_lvl2 = floor($stok / $o['konversi_2']);
                                                if($stok_lvl2 > 0){
                                                    echo "<option value='".$o['id_obat']."-2' class='text-primary fw-bold'>&nbsp;&nbsp;&nbsp;↳ ".$o['nama_obat']." - ".$o['satuan_2']." (Tersedia: $stok_lvl2 | Rp ".number_format($o['harga_2'],0,',','.').")</option>";
                                                }
                                            }

                                            if(!empty($o['satuan_3']) && $o['konversi_3'] > 0){
                                                $stok_lvl3 = floor($stok / $o['konversi_3']);
                                                if($stok_lvl3 > 0){
                                                    echo "<option value='".$o['id_obat']."-3' class='text-danger fw-bold'>&nbsp;&nbsp;&nbsp;↳ ".$o['nama_obat']." - ".$o['satuan_3']." (Tersedia: $stok_lvl3 | Rp ".number_format($o['harga_3'],0,',','.').")</option>";
                                                }
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Jumlah (Qty)</label>
                                    <input type="number" name="jumlah" class="form-control" value="1" min="1" required>
                                </div>
                                <button type="submit" name="tambah_cart" class="btn btn-success w-100 fw-bold">
                                    <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold">Keranjang Belanja</div>
                        <div class="card-body">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Obat</th>
                                        <th>Satuan Jual</th>
                                        <th>Harga Satuan</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $grand_total = 0;
                                    if(!empty($_SESSION['cart'])){
                                        foreach($_SESSION['cart'] as $id => $item){
                                            $grand_total += $item['subtotal'];
                                            $badge_resep = isset($item['id_periksa']) ? '<span class="badge bg-warning text-dark ms-2">Resep Poli</span>' : '';
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= $item['nama'] ?> <?= $badge_resep ?></td>
                                        <td><span class="badge bg-secondary"><?= $item['satuan'] ?></span></td>
                                        <td>Rp <?= number_format($item['harga'],0,',','.') ?></td>
                                        <td><?= $item['jumlah'] ?></td>
                                        <td class="text-success fw-bold">Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
                                        <td><a href="kasir.php?hapus_cart=<?= $id ?>" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></a></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo "<tr><td colspan='6' class='text-center text-muted'>Keranjang kosong.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-warning fs-5">
                                        <td colspan="4" class="text-end fw-bold">TOTAL BAYAR :</td>
                                        <td colspan="2" class="fw-bold text-danger">Rp <?= number_format($grand_total,0,',','.') ?></td>
                                    </tr>
                                </tfoot>
                            </table>

                            <?php if(!empty($_SESSION['cart'])){ ?>
                            <form method="POST" class="mt-4 bg-light p-3 border rounded">
                                <input type="hidden" name="total_bayar_hidden" value="<?= $grand_total ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Uang Diterima dari Pelanggan (Rp)</label>
                                        <input type="number" name="uang_kustomer" class="form-control form-control-lg" required min="<?= $grand_total ?>">
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <button type="submit" name="proses_bayar" class="btn btn-success btn-lg fw-bold mt-4" onclick="return confirm('Proses pembayaran ini?')">Selesaikan Pembayaran</button>
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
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