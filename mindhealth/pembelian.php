<?php
session_start();
include 'config/koneksi.php';

// Cek Akses
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'apoteker'])) {
    echo "<script>alert('Akses Ditolak! Khusus Apoteker.'); window.location='dashboard.php';</script>";
    exit;
}

// Inisialisasi Keranjang Pembelian
if (!isset($_SESSION['cart_beli'])) {
    $_SESSION['cart_beli'] = array();
}

// 1. TAMBAH KE KERANJANG PEMBELIAN
if (isset($_POST['tambah_beli'])) {
    $id_obat = $_POST['id_obat'];
    $jumlah = $_POST['jumlah']; // Jumlah dalam satuan terkecil
    $harga_beli = $_POST['harga_beli']; // Harga modal per satuan terkecil
    $harga_jual = $_POST['harga_jual']; // Tangkap Harga Jual Baru

    $q_obat = mysqli_query($koneksi, "SELECT nama_obat, satuan_1 FROM obat WHERE id_obat='$id_obat'");
    $d_obat = mysqli_fetch_assoc($q_obat);

    if (isset($_SESSION['cart_beli'][$id_obat])) {
        $_SESSION['cart_beli'][$id_obat]['jumlah'] += $jumlah;
        $_SESSION['cart_beli'][$id_obat]['subtotal'] = $_SESSION['cart_beli'][$id_obat]['jumlah'] * $harga_beli;
        // Update harga jual dengan yang terbaru diinput
        $_SESSION['cart_beli'][$id_obat]['harga_jual'] = $harga_jual; 
    } else {
        $_SESSION['cart_beli'][$id_obat] = [
            'nama' => $d_obat['nama_obat'],
            'satuan' => $d_obat['satuan_1'],
            'harga_beli' => $harga_beli,
            'harga_jual' => $harga_jual, // Masukkan ke sesi
            'jumlah' => $jumlah,
            'subtotal' => $harga_beli * $jumlah
        ];
    }
}

// 2. HAPUS DARI KERANJANG
if (isset($_GET['hapus_beli'])) {
    $id_hapus = $_GET['hapus_beli'];
    unset($_SESSION['cart_beli'][$id_hapus]);
    header("location:pembelian.php");
}

// 3. PROSES SIMPAN FAKTUR PEMBELIAN
if (isset($_POST['proses_faktur'])) {
    if (empty($_SESSION['cart_beli'])) {
         echo "<script>alert('Keranjang pembelian kosong!');</script>";
    } else {
        $no_faktur = $_POST['no_faktur'];
        $supplier = $_POST['supplier'];
        $tgl_pembelian = $_POST['tgl_pembelian'];
        $total_biaya = $_POST['total_biaya_hidden'];
        $user = $_SESSION['username'];
        $tgl_log = date('Y-m-d H:i:s');

        // A. Simpan Header Pembelian
        mysqli_query($koneksi, "INSERT INTO pembelian (no_faktur, tgl_pembelian, supplier, total_biaya, user) VALUES ('$no_faktur', '$tgl_pembelian', '$supplier', '$total_biaya', '$user')");
        $id_pembelian = mysqli_insert_id($koneksi); 

        // B. Simpan Detail & Tambah Stok & Update Harga Jual
        foreach ($_SESSION['cart_beli'] as $id_obat => $item) {
            $jml = $item['jumlah'];
            $harga = $item['harga_beli'];
            $sub = $item['subtotal'];
            $harga_jual_baru = $item['harga_jual'];
            
            // Masukkan ke detail pembelian
            mysqli_query($koneksi, "INSERT INTO detail_pembelian (id_pembelian, id_obat, jumlah, harga_beli, subtotal) VALUES ('$id_pembelian', '$id_obat', '$jml', '$harga', '$sub')");
            
            // Tambah Stok di master obat sekaligus UPDATE harga jualnya!
            mysqli_query($koneksi, "UPDATE obat SET stok = stok + $jml, harga_1 = '$harga_jual_baru' WHERE id_obat = '$id_obat'");

            // C. Catat di Kartu Stok Otomatis
            $q_sisa = mysqli_query($koneksi, "SELECT stok FROM obat WHERE id_obat = '$id_obat'");
            $d_sisa = mysqli_fetch_assoc($q_sisa);
            $sisa_stok_baru = $d_sisa['stok'];

            $ket_stok = "Restock PBF ($supplier) - Faktur #$no_faktur";
            mysqli_query($koneksi, "INSERT INTO kartu_stok (id_obat, tgl_log, jenis, jumlah, sisa_stok, keterangan, user) VALUES ('$id_obat', '$tgl_log', 'Masuk', '$jml', '$sisa_stok_baru', '$ket_stok', '$user')");
        }

        unset($_SESSION['cart_beli']);
        echo "<script>alert('Pembelian Disimpan! Stok dan Harga Jual Obat berhasil di-update.'); window.location='pembelian.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembelian Obat - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <h2 class="text-primary fw-bold mb-4"><i class="fas fa-truck-loading"></i> Modul Pembelian (Restock Obat)</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 mb-4 border-primary">
                        <div class="card-header bg-primary text-white fw-bold">Pilih Obat dari Faktur</div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Obat</label>
                                    <select name="id_obat" class="form-select" required>
                                        <option value="">-- Cari Obat --</option>
                                        <?php
                                        $q_obt = mysqli_query($koneksi, "SELECT * FROM obat ORDER BY nama_obat ASC");
                                        while($o = mysqli_fetch_assoc($q_obt)){
                                            echo "<option value='".$o['id_obat']."'>".$o['nama_obat']." (".$o['satuan_1'].")</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Jumlah Masuk <small class="text-danger">(Dalam satuan dasar)</small></label>
                                    <input type="number" name="jumlah" class="form-control" value="1" min="1" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Harga Beli Modal <small class="text-danger">(Per satuan)</small></label>
                                    <input type="number" name="harga_beli" id="harga_beli" class="form-control" placeholder="Contoh: 1000" required>
                                </div>
                                <div class="mb-4 p-2 bg-light border-start border-4 border-success rounded">
                                    <label class="form-label text-success fw-bold"><i class="fas fa-tags"></i> Update Harga Jual (+31%)</label>
                                    <input type="number" name="harga_jual" id="harga_jual" class="form-control border-success text-success fw-bold" required>
                                    <small class="text-muted">Bisa diedit manual jika ingin dibulatkan.</small>
                                </div>

                                <button type="submit" name="tambah_beli" class="btn btn-primary w-100 fw-bold">
                                    <i class="fas fa-plus"></i> Tambah ke Daftar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold">Daftar Barang Masuk</div>
                        <div class="card-body">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Obat</th>
                                        <th>Modal Beli</th>
                                        <th>Harga Jual Baru</th>
                                        <th>Qty Masuk</th>
                                        <th>Subtotal Beli</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $grand_total = 0;
                                    if(!empty($_SESSION['cart_beli'])){
                                        foreach($_SESSION['cart_beli'] as $id => $item){
                                            $grand_total += $item['subtotal'];
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= $item['nama'] ?> <span class="badge bg-secondary"><?= $item['satuan'] ?></span></td>
                                        <td>Rp <?= number_format($item['harga_beli'],0,',','.') ?></td>
                                        <td class="text-success fw-bold">Rp <?= number_format($item['harga_jual'],0,',','.') ?></td>
                                        <td class="text-primary fw-bold">+<?= $item['jumlah'] ?></td>
                                        <td class="text-danger fw-bold">Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
                                        <td><a href="pembelian.php?hapus_beli=<?= $id ?>" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></a></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo "<tr><td colspan='6' class='text-center text-muted'>Belum ada obat yang dimasukkan.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-warning fs-5">
                                        <td colspan="4" class="text-end fw-bold">TOTAL BIAYA KULAKAN :</td>
                                        <td colspan="2" class="fw-bold text-danger">Rp <?= number_format($grand_total,0,',','.') ?></td>
                                    </tr>
                                </tfoot>
                            </table>

                            <?php if(!empty($_SESSION['cart_beli'])){ ?>
                            <form method="POST" class="mt-4 bg-light p-3 border rounded border-primary">
                                <input type="hidden" name="total_biaya_hidden" value="<?= $grand_total ?>">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-file-invoice"></i> Data Faktur Supplier</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">No. Faktur</label>
                                        <input type="text" name="no_faktur" class="form-control" placeholder="INV-..." required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Nama Supplier / PBF</label>
                                        <input type="text" name="supplier" class="form-control" placeholder="PT. Kimia Farma..." required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Tgl Masuk</label>
                                        <input type="date" name="tgl_pembelian" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="submit" name="proses_faktur" class="btn btn-success btn-lg fw-bold mt-2" onclick="return confirm('Simpan faktur? Stok dan harga jual obat akan otomatis di-update.')">
                                        <i class="fas fa-save"></i> Simpan Pembelian
                                    </button>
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

<script>
    document.getElementById('harga_beli').addEventListener('input', function() {
        let hargaBeli = parseFloat(this.value);
        
        // Jika harga beli valid (angka dan lebih dari 0)
        if (!isNaN(hargaBeli) && hargaBeli > 0) {
            // Rumus: Harga Beli + (Harga Beli * 31%)
            let hargaJual = hargaBeli + (hargaBeli * 0.31);
            
            // Dibulatkan agar tidak ada koma yang jelek di database
            document.getElementById('harga_jual').value = Math.round(hargaJual);
        } else {
            document.getElementById('harga_jual').value = '';
        }
    });
</script>

</body>
</html>