<?php
session_start();
include 'config/koneksi.php';

// 1. Cek Sesi Login (Dokter Only)
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'dokter') {
    echo "<script>alert('Akses Ditolak!'); window.location='login.php';</script>";
    exit;
}

// 2. Ambil ID Pendaftaran dari URL
if (!isset($_GET['id'])) {
    header("location:pemeriksaan.php");
    exit;
}
$id_daftar = $_GET['id'];

// 3. AMBIL DATA PASIEN
$query = mysqli_query($koneksi, "SELECT p.*, ps.nama AS nama_pasien, ps.tanggal_lahir, ps.noRM 
                                 FROM pendaftaran_poli p
                                 JOIN pasien ps ON p.noRM = ps.noRM
                                 WHERE p.id_daftar = '$id_daftar'");
$pasien = mysqli_fetch_assoc($query);

// 4. PROSES SIMPAN DATA
if (isset($_POST['simpan_rm'])) {
    $tgl_periksa = date('Y-m-d H:i:s');
    
    // Ambil Data SOAP
    $keluhan = htmlspecialchars($_POST['keluhan']);
    $suhu    = htmlspecialchars($_POST['suhu']);
    $tensi   = htmlspecialchars($_POST['tensi']);
    $berat   = htmlspecialchars($_POST['berat']);
    $diagnosa= htmlspecialchars($_POST['diagnosa']);
    $tindakan= htmlspecialchars($_POST['tindakan']);

    // --- LOGIKA MULTI-OBAT ---
    // Karena form di HTML menggunakan nama array (name="id_obat[]"), kita tangkap sebagai array
    $id_obat_arr = isset($_POST['id_obat']) ? $_POST['id_obat'] : []; 
    $aturan_pakai_arr = isset($_POST['aturan_pakai']) ? $_POST['aturan_pakai'] : [];
    $jumlah_obat_arr = isset($_POST['jumlah_obat']) ? $_POST['jumlah_obat'] : [];
    
    $catatan_resep_array = [];
    
    // Looping sebanyak jumlah form resep yang ditambahkan dokter
    for($i = 0; $i < count($id_obat_arr); $i++) {
        $id_ob = $id_obat_arr[$i];
        $jumlah_ob = $jumlah_obat_arr[$i];
        $aturan_ob = $aturan_pakai_arr[$i];

        if(!empty($id_ob) && !empty($jumlah_ob)) {
            // Ambil nama obat untuk dicatat di Rekam Medis
            $q_nama_obat = mysqli_query($koneksi, "SELECT nama_obat FROM obat WHERE id_obat='$id_ob'");
            $d_nama_obat = mysqli_fetch_assoc($q_nama_obat);
            $nama_obat_teks = $d_nama_obat['nama_obat'];

            // Gabungkan teks untuk disimpan di 1 kolom Rekam Medis
            $catatan_resep_array[] = $nama_obat_teks . " (" . $aturan_ob . " - Qty: " . $jumlah_ob . ")";
            
            // Simpan Antrean Resep ke Kasir (Masuk ke tabel pemeriksaan baris demi baris)
            mysqli_query($koneksi, "INSERT INTO pemeriksaan (id_daftar, id_obat, jumlah_obat, aturan_pakai, status_tebus) VALUES ('$id_daftar', '$id_ob', '$jumlah_ob', '$aturan_ob', 'Belum')");
        }
    }

    // Jika ada obat, gabungkan dengan koma. Jika tidak, beri strip (-).
    if(count($catatan_resep_array) > 0) {
        $catatan_resep = implode(", ", $catatan_resep_array);
    } else {
        $catatan_resep = "-";
    }

    // Simpan ke Tabel Rekam Medis
    $insert = mysqli_query($koneksi, "INSERT INTO rekam_medis 
              (id_daftar, tgl_periksa, keluhan, suhu, tensi, berat_badan, diagnosa, tindakan, catatan_tambahan)
              VALUES 
              ('$id_daftar', '$tgl_periksa', '$keluhan', '$suhu', '$tensi', '$berat', '$diagnosa', '$tindakan', '$catatan_resep')");

    // Update Status Antrean
    $update = mysqli_query($koneksi, "UPDATE pendaftaran_poli SET status_pendaftaran='Selesai' WHERE id_daftar='$id_daftar'");

    if ($insert && $update) {
        echo "<script>alert('Pemeriksaan Selesai! Resep telah diteruskan ke Apotek.'); window.location='pemeriksaan.php';</script>";
    } else {
        echo "<script>alert('Gagal Menyimpan: " . mysqli_error($koneksi) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Rekam Medis - Apotek DBC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> body { background-color: #f4f6f9; } .card { border:none; border-radius: 10px; } </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-stethoscope text-success"></i> Pemeriksaan Pasien</h3>
                <a href="pemeriksaan.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-dark text-white">Data Pasien</div>
                        <div class="card-body text-center">
                            <i class="fas fa-user-injured fa-5x text-secondary mb-3"></i>
                            <h4 class="card-title"><?= $pasien['nama_pasien'] ?></h4>
                            <span class="badge bg-primary mb-3">No RM: <?= $pasien['noRM'] ?></span>
                            
                            <ul class="list-group list-group-flush text-start mt-3">
                                <li class="list-group-item"><strong>Tgl Lahir:</strong> <br><?= date('d-m-Y', strtotime($pasien['tanggal_lahir'])) ?></li>
                                <li class="list-group-item"><strong>Jam Daftar:</strong> <br> <?= $pasien['jam_mulai'] ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-header bg-success text-white">Formulir Medis (SOAP)</div>
                        <div class="card-body">
                            <form method="POST">
                                
                                <h6 class="fw-bold text-success"><i class="fas fa-comment-medical"></i> S - Subjective (Anamnesa)</h6>
                                <div class="mb-3">
                                    <textarea name="keluhan" class="form-control" rows="3" required placeholder="Keluhan pasien..."></textarea>
                                </div>

                                <h6 class="fw-bold text-success mt-4"><i class="fas fa-notes-medical"></i> O - Objective (Pemeriksaan Fisik)</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-2"><label>Tensi</label><input type="text" name="tensi" class="form-control" placeholder="120/80"></div>
                                    <div class="col-md-4 mb-2"><label>Suhu (°C)</label><input type="number" step="0.1" name="suhu" class="form-control" placeholder="36.5"></div>
                                    <div class="col-md-4 mb-2"><label>Berat (Kg)</label><input type="number" name="berat" class="form-control" placeholder="kg"></div>
                                </div>

                                <h6 class="fw-bold text-success mt-4"><i class="fas fa-user-md"></i> A - Assessment (Diagnosa)</h6>
                                <div class="mb-3">
                                    <textarea name="diagnosa" class="form-control" rows="2" required placeholder="Contoh: Hipertensi Grade 1..."></textarea>
                                </div>

                                <h6 class="fw-bold text-success mt-4"><i class="fas fa-file-prescription"></i> P - Planning (Tindakan & Resep)</h6>
                                <div class="mb-3">
                                    <textarea name="tindakan" class="form-control" rows="2" placeholder="Tindakan medis yang dilakukan..."></textarea>
                                </div>
                                
                                <div id="resep-container">
                                    <div class="row bg-light p-3 rounded mx-1 border border-warning mb-2 resep-row">
                                        <div class="col-md-12 mb-2 d-flex justify-content-between align-items-center">
                                            <strong><i class="fas fa-pills text-warning"></i> E-Resep</strong>
                                            <button type="button" class="btn btn-sm btn-danger hapus-baris" style="display:none;"><i class="fas fa-times"></i> Hapus</button>
                                        </div>
                                        
                                        <div class="col-md-5 mb-2">
                                            <label class="form-label small">Pilih Obat</label>
                                            <select name="id_obat[]" class="form-select select-obat">
                                                <option value="">-- Tanpa Obat --</option>
                                                <?php
                                                $obat_qry = mysqli_query($koneksi, "SELECT * FROM obat ORDER BY nama_obat ASC");
                                                while($o = mysqli_fetch_assoc($obat_qry)){
                                                    $stok_info = ($o['stok'] > 0) ? "Stok: " . $o['stok'] : "HABIS";
                                                    $disabled = ($o['stok'] <= 0) ? "disabled" : "";
                                                    echo "<option value='".$o['id_obat']."' $disabled>".$o['nama_obat']." ($stok_info)</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div class="col-md-3 mb-2">
                                            <label class="form-label small">Jumlah (Qty)</label>
                                            <input type="number" name="jumlah_obat[]" class="form-control" placeholder="Cth: 10" min="1">
                                        </div>
                                        
                                        <div class="col-md-4 mb-2">
                                            <label class="form-label small">Aturan Pakai</label>
                                            <input type="text" name="aturan_pakai[]" class="form-control" placeholder="Cth: 3x1 Sesudah Makan">
                                        </div>
                                    </div>
                                </div>

                                <button type="button" id="btn-tambah-resep" class="btn btn-sm btn-outline-warning ms-1 mb-3">
                                    <i class="fas fa-plus"></i> Tambah Obat Lain
                                </button>

                                <hr>
                                <button type="submit" name="simpan_rm" class="btn btn-success w-100 btn-lg">
                                    <i class="fas fa-save"></i> Simpan & Kirim Resep ke Apotek
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div> 
    </div> 
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.getElementById('btn-tambah-resep').addEventListener('click', function() {
        var container = document.getElementById('resep-container');
        var rows = container.getElementsByClassName('resep-row');
        
        // Gandakan (clone) baris pertama
        var newRow = rows[0].cloneNode(true); 
        
        // Kosongkan nilai di baris yang baru digandakan
        newRow.querySelector('.select-obat').value = '';
        var inputs = newRow.querySelectorAll('input');
        inputs.forEach(input => input.value = '');
        
        // Tampilkan tombol Hapus di baris yang baru
        var btnHapus = newRow.querySelector('.hapus-baris');
        btnHapus.style.display = 'block';
        
        // Berikan fungsi klik untuk menghapus baris tersebut
        btnHapus.addEventListener('click', function() {
            this.closest('.resep-row').remove();
        });

        // Tambahkan baris baru ke dalam container resep
        container.appendChild(newRow);
    });
</script>

</body>
</html>