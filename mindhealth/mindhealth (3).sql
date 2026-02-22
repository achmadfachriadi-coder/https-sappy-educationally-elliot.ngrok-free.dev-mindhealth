-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 26, 2025 at 02:12 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mindhealth`
--

-- --------------------------------------------------------

--
-- Table structure for table `dokter`
--

CREATE TABLE `dokter` (
  `id_dokter` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `spesialisasi` varchar(50) DEFAULT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `username` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dokter`
--

INSERT INTO `dokter` (`id_dokter`, `nama`, `spesialisasi`, `telepon`, `username`) VALUES
(3, 'dr. Fachri', 'Bedah', '085102414032', 'dr. Fachri'),
(5, 'dr. Rahman', 'Gigi', '0810101', 'dr. Rahman'),
(6, 'dr. Azizah', 'Gigi', '08192928929', 'dr. Azizah');

-- --------------------------------------------------------

--
-- Table structure for table `kamar`
--

CREATE TABLE `kamar` (
  `id_kamar` int(11) NOT NULL,
  `nama_kamar` varchar(50) DEFAULT NULL,
  `tipe_kamar` varchar(20) DEFAULT NULL,
  `status_kamar` enum('Terisi','Kosong') DEFAULT 'Kosong',
  `id_dokter` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kamar`
--

INSERT INTO `kamar` (`id_kamar`, `nama_kamar`, `tipe_kamar`, `status_kamar`, `id_dokter`) VALUES
(1, 'Mawar 01', 'VIP', 'Terisi', NULL),
(2, 'Melati 02', 'Kelas 1', 'Kosong', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `obat`
--

CREATE TABLE `obat` (
  `id_obat` int(11) NOT NULL,
  `nama_obat` varchar(100) DEFAULT NULL,
  `satuan` varchar(20) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `harga` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `obat`
--

INSERT INTO `obat` (`id_obat`, `nama_obat`, `satuan`, `stok`, `harga`) VALUES
(1, 'Paracetamol 500mg', 'Tablet', 100, 5000.00),
(2, 'Amoxicillin 500mg', 'Kapsul', 50, 15000.00),
(3, 'Vitamin C 50mg', 'Tablet', 200, 2000.00),
(4, 'OBH Sirup', 'Botol', 30, 25000.00),
(5, 'tera f', 'Tablet', 100, 400.00),
(6, 'whiskas', 'Suntik', 100, 9999.00);

-- --------------------------------------------------------

--
-- Table structure for table `pasien`
--

CREATE TABLE `pasien` (
  `noRM` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `kuota_pasien` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pasien`
--

INSERT INTO `pasien` (`noRM`, `nama`, `tanggal_lahir`, `kuota_pasien`) VALUES
('001', 'Rafli', '2025-11-26', 1),
('002', 'Ruby', '2025-11-06', 1);

-- --------------------------------------------------------

--
-- Table structure for table `pemeriksaan`
--

CREATE TABLE `pemeriksaan` (
  `id_periksa` int(11) NOT NULL,
  `id_daftar` int(11) DEFAULT NULL,
  `id_obat` int(11) DEFAULT NULL,
  `jumlah_obat` int(11) DEFAULT NULL,
  `total_harga` decimal(10,2) DEFAULT NULL,
  `catatan_dokter` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran_poli`
--

CREATE TABLE `pendaftaran_poli` (
  `id_daftar` int(11) NOT NULL,
  `noRM` varchar(20) DEFAULT NULL,
  `tgl_daftar` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `status_pendaftaran` enum('Menunggu','Diperiksa','Selesai') DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pendaftaran_poli`
--

INSERT INTO `pendaftaran_poli` (`id_daftar`, `noRM`, `tgl_daftar`, `jam_mulai`, `status_pendaftaran`, `id_dokter`) VALUES
(17, '001', '2025-11-26', '19:56:41', 'Selesai', 7),
(18, '002', '2025-11-26', '20:09:45', 'Selesai', 11);

-- --------------------------------------------------------

--
-- Table structure for table `rekam_medis`
--

CREATE TABLE `rekam_medis` (
  `id_rm` int(11) NOT NULL,
  `id_daftar` int(11) DEFAULT NULL,
  `tgl_periksa` datetime DEFAULT NULL,
  `keluhan` text DEFAULT NULL,
  `suhu` decimal(4,1) DEFAULT NULL,
  `tensi` varchar(20) DEFAULT NULL,
  `berat_badan` int(11) DEFAULT NULL,
  `diagnosa` text DEFAULT NULL,
  `tindakan` text DEFAULT NULL,
  `catatan_tambahan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rekam_medis`
--

INSERT INTO `rekam_medis` (`id_rm`, `id_daftar`, `tgl_periksa`, `keluhan`, `suhu`, `tensi`, `berat_badan`, `diagnosa`, `tindakan`, `catatan_tambahan`) VALUES
(2, 17, '2025-11-26 20:02:46', 'Pusing', 38.0, '150/70', 70, 'Hipertensi', 'Istirahat', 'Paracetamol 500mg (3x1 sesudah makan)'),
(3, 18, '2025-11-26 20:11:04', 'Nyeri gigi', 37.0, '120/80', 66, 'Gigi berlubang', 'Tambal gigi', 'Paracetamol 500mg (2x1)');

-- --------------------------------------------------------

--
-- Table structure for table `user_login`
--

CREATE TABLE `user_login` (
  `login_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','dokter','apoteker','petugas','manajemen') DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_login`
--

INSERT INTO `user_login` (`login_id`, `username`, `password`, `role`) VALUES
(1, 'admin', 'e10adc3949ba59abbe56e057f20f883e', 'admin'),
(3, 'petugas', 'e10adc3949ba59abbe56e057f20f883e', 'petugas'),
(4, 'apoteker', 'e10adc3949ba59abbe56e057f20f883e', 'apoteker'),
(5, 'manajemen', 'e10adc3949ba59abbe56e057f20f883e', 'manajemen'),
(7, 'dr. Fachri', 'c95599a153983d3102681b56b7afcc65', 'dokter'),
(10, 'dr. Rahman', 'c6bff625bdb0393992c9d4db0c6bbe45', 'dokter'),
(11, 'dr. Azizah', 'a4188ffc15c92fd5377398dced9c171c', 'dokter');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dokter`
--
ALTER TABLE `dokter`
  ADD PRIMARY KEY (`id_dokter`);

--
-- Indexes for table `kamar`
--
ALTER TABLE `kamar`
  ADD PRIMARY KEY (`id_kamar`),
  ADD KEY `id_dokter` (`id_dokter`);

--
-- Indexes for table `obat`
--
ALTER TABLE `obat`
  ADD PRIMARY KEY (`id_obat`);

--
-- Indexes for table `pasien`
--
ALTER TABLE `pasien`
  ADD PRIMARY KEY (`noRM`);

--
-- Indexes for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  ADD PRIMARY KEY (`id_periksa`),
  ADD KEY `id_daftar` (`id_daftar`),
  ADD KEY `id_obat` (`id_obat`);

--
-- Indexes for table `pendaftaran_poli`
--
ALTER TABLE `pendaftaran_poli`
  ADD PRIMARY KEY (`id_daftar`),
  ADD KEY `noRM` (`noRM`);

--
-- Indexes for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD PRIMARY KEY (`id_rm`),
  ADD KEY `id_daftar` (`id_daftar`);

--
-- Indexes for table `user_login`
--
ALTER TABLE `user_login`
  ADD PRIMARY KEY (`login_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dokter`
--
ALTER TABLE `dokter`
  MODIFY `id_dokter` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kamar`
--
ALTER TABLE `kamar`
  MODIFY `id_kamar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `obat`
--
ALTER TABLE `obat`
  MODIFY `id_obat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  MODIFY `id_periksa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `pendaftaran_poli`
--
ALTER TABLE `pendaftaran_poli`
  MODIFY `id_daftar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  MODIFY `id_rm` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_login`
--
ALTER TABLE `user_login`
  MODIFY `login_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kamar`
--
ALTER TABLE `kamar`
  ADD CONSTRAINT `kamar_ibfk_1` FOREIGN KEY (`id_dokter`) REFERENCES `dokter` (`id_dokter`);

--
-- Constraints for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  ADD CONSTRAINT `pemeriksaan_ibfk_1` FOREIGN KEY (`id_daftar`) REFERENCES `pendaftaran_poli` (`id_daftar`),
  ADD CONSTRAINT `pemeriksaan_ibfk_2` FOREIGN KEY (`id_obat`) REFERENCES `obat` (`id_obat`);

--
-- Constraints for table `pendaftaran_poli`
--
ALTER TABLE `pendaftaran_poli`
  ADD CONSTRAINT `pendaftaran_poli_ibfk_1` FOREIGN KEY (`noRM`) REFERENCES `pasien` (`noRM`);

--
-- Constraints for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD CONSTRAINT `rekam_medis_ibfk_1` FOREIGN KEY (`id_daftar`) REFERENCES `pendaftaran_poli` (`id_daftar`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
