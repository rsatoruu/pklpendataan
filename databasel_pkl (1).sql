-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jan 26, 2026 at 03:52 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `databasel_pkl`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `nia` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `nia`, `password`) VALUES
(1, 'admin01', 'admin123'),
(2, 'admin02', 'admin456');

-- --------------------------------------------------------

--
-- Table structure for table `guru_pembimbing`
--

CREATE TABLE `guru_pembimbing` (
  `id_guru` int NOT NULL,
  `nip` varchar(30) NOT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `mata_pelajaran` varchar(50) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `guru_pembimbing`
--

INSERT INTO `guru_pembimbing` (`id_guru`, `nip`, `nama_guru`, `mata_pelajaran`, `no_hp`, `email`) VALUES
(1, '1987654321', 'Budi Santoso', 'Produktif RPL', '081223344556', 'budi@guru.sch.id'),
(2, '1987654322', 'Siti Aminah', 'Basis Data', '081234556677', 'siti@guru.sch.id');

-- --------------------------------------------------------

--
-- Table structure for table `monitoring`
--

CREATE TABLE `monitoring` (
  `id_monitoring` int NOT NULL,
  `id_pkl` int NOT NULL,
  `status_kehadiran` varchar(50) NOT NULL,
  `tanggal_monitoring` date NOT NULL,
  `nilai_monitoring` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `monitoring`
--

INSERT INTO `monitoring` (`id_monitoring`, `id_pkl`, `status_kehadiran`, `tanggal_monitoring`, `nilai_monitoring`) VALUES
(1, 1, 'Hadir', '2026-01-20', 90),
(2, 2, 'Hadir', '2026-01-20', 88);

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_pkl`
--

CREATE TABLE `pengajuan_pkl` (
  `id_pengajuan` int NOT NULL,
  `id_siswa` int NOT NULL,
  `nama_perusahaan` varchar(100) NOT NULL,
  `alamat_perusahaan` text NOT NULL,
  `bidang_usaha` varchar(100) NOT NULL,
  `pembimbing_industri` varchar(100) NOT NULL,
  `no_hp_industri` varchar(20) NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `bukti_pengajuan` varchar(255) NOT NULL,
  `tanggal_pengajuan` date NOT NULL,
  `status_pengajuan` enum('pending','diterima','ditolak') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengajuan_pkl`
--

INSERT INTO `pengajuan_pkl` (`id_pengajuan`, `id_siswa`, `nama_perusahaan`, `alamat_perusahaan`, `bidang_usaha`, `pembimbing_industri`, `no_hp_industri`, `tanggal_mulai`, `tanggal_selesai`, `bukti_pengajuan`, `tanggal_pengajuan`, `status_pengajuan`) VALUES
(4, 3, 'PT RAMAD SATORU', 'asggdsdgs', 'Kesehatan', 'SIGMA', '46464644-565', NULL, NULL, 'uploads/bukti_pkl/bukti_3_1769438218.jpeg', '2026-01-26', 'diterima'),
(5, 4, 'PT RAMAD SATORU', 'GERRTHR', 'Kesehatan', 'SIGMA', '33463454-544', '2026-01-26', '2026-05-26', 'uploads/bukti_pkl/bukti_4_1769439577.jpeg', '2026-01-26', 'diterima'),
(6, 5, 'NJDSJG', 'SNONSDJPV', 'Keuangan', 'NFKAF', '0305-935-592', '2026-01-26', '2026-04-26', 'uploads/bukti_pkl/bukti_5_1769440111.jpeg', '2026-01-26', 'diterima'),
(7, 6, 'PT RAMAD SATORUs', 'nnjnj', 'Perdagangan', 'SIGMA', '99890856-87', '2026-02-26', '2026-05-26', 'uploads/bukti_pkl/bukti_6_1769442030.jpeg', '2026-01-26', 'diterima');

-- --------------------------------------------------------

--
-- Table structure for table `perusahaan`
--

CREATE TABLE `perusahaan` (
  `id_perusahaan` int NOT NULL,
  `nama_perusahaan` varchar(100) NOT NULL,
  `alamat_perusahaan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `bidang_usaha` varchar(100) NOT NULL,
  `no_hp_industri` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `pembimbing_industri` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `perusahaan`
--

INSERT INTO `perusahaan` (`id_perusahaan`, `nama_perusahaan`, `alamat_perusahaan`, `bidang_usaha`, `no_hp_industri`, `pembimbing_industri`) VALUES
(1, 'PT Teknologi Nusantara', 'Jl. Raya Bekasi No.10', 'Software Development', '021889977', 'Andi Pratama'),
(2, 'CV Digital Kreatif', 'Jl. Ahmad Yani No.25', 'Multimedia & Design', '021778899', 'Dewi Lestari'),
(3, 'PT RAMAD SATORU', 'nnjnj', 'Perdagangan', '99890856-87', 'SIGMA'),
(4, 'PT RAMAD SATORUs', 'nnjnj', 'Perdagangan', '99890856-87', 'SIGMA');

-- --------------------------------------------------------

--
-- Table structure for table `pkl`
--

CREATE TABLE `pkl` (
  `id_pkl` int NOT NULL,
  `id_siswa` int NOT NULL,
  `id_guru` int NOT NULL,
  `id_perusahaan` int NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` enum('berjalan','selesai') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pkl`
--

INSERT INTO `pkl` (`id_pkl`, `id_siswa`, `id_guru`, `id_perusahaan`, `tanggal_mulai`, `tanggal_selesai`, `status`) VALUES
(1, 1, 1, 1, '2026-01-10', '2026-04-10', 'berjalan'),
(2, 2, 2, 2, '2026-01-12', '2026-04-12', 'berjalan'),
(3, 3, 1, 2, '2026-01-26', '2026-06-26', 'berjalan'),
(4, 6, 1, 4, '2026-01-26', '2026-05-26', 'berjalan');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` int NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `jurusan` varchar(50) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `nis`, `nama_siswa`, `kelas`, `jurusan`, `alamat`, `no_hp`, `email`, `tanggal_lahir`) VALUES
(1, '2023001', 'Adra Satoru', 'XI RPL 1', 'RPL', 'Bekasi', '081234567890', 'adra@gmail.com', '2008-05-12'),
(2, '2023002', 'Rizki Maulana', 'XI RPL 2', 'RPL', 'Cikarang', '081298765432', 'rizki@gmail.com', '2008-08-20'),
(3, '2320', 'DAMAR RAHMAN', 'XII RPL 1', 'TKJ', 'IUOGIYF', '866-4', 'YGYDIUTD@gmail.com', '2011-01-21'),
(4, '2310', 'rgerhhhf', 'XII TKJ', 'TKJ', 'DEVDSDSBV', '464-654-777-6', 'SFKSFKJOS@G', '2011-01-11'),
(5, '2311', 'fak nvajvv', 'XI RPK 3', 'RPL', 'ASKFNDSODKF', '202-322-32', 'SR@GM', '2011-01-11'),
(6, '2312', 'fyuffyf', 'gufuc', 'TKJ', 'yfuoy', '767-767-877-77', 'gjckghc@h', '2011-01-11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `nia` (`nia`);

--
-- Indexes for table `guru_pembimbing`
--
ALTER TABLE `guru_pembimbing`
  ADD PRIMARY KEY (`id_guru`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indexes for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD PRIMARY KEY (`id_monitoring`),
  ADD KEY `fk_monitoring_pkl` (`id_pkl`);

--
-- Indexes for table `pengajuan_pkl`
--
ALTER TABLE `pengajuan_pkl`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_pengajuan_siswa` (`id_siswa`);

--
-- Indexes for table `perusahaan`
--
ALTER TABLE `perusahaan`
  ADD PRIMARY KEY (`id_perusahaan`);

--
-- Indexes for table `pkl`
--
ALTER TABLE `pkl`
  ADD PRIMARY KEY (`id_pkl`),
  ADD KEY `fk_pkl_siswa` (`id_siswa`),
  ADD KEY `fk_pkl_guru` (`id_guru`),
  ADD KEY `fk_pkl_perusahaan` (`id_perusahaan`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`),
  ADD UNIQUE KEY `nis` (`nis`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `guru_pembimbing`
--
ALTER TABLE `guru_pembimbing`
  MODIFY `id_guru` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `monitoring`
--
ALTER TABLE `monitoring`
  MODIFY `id_monitoring` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengajuan_pkl`
--
ALTER TABLE `pengajuan_pkl`
  MODIFY `id_pengajuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `perusahaan`
--
ALTER TABLE `perusahaan`
  MODIFY `id_perusahaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pkl`
--
ALTER TABLE `pkl`
  MODIFY `id_pkl` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id_siswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD CONSTRAINT `fk_monitoring_pkl` FOREIGN KEY (`id_pkl`) REFERENCES `pkl` (`id_pkl`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_pkl`
--
ALTER TABLE `pengajuan_pkl`
  ADD CONSTRAINT `fk_pengajuan_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pkl`
--
ALTER TABLE `pkl`
  ADD CONSTRAINT `fk_pkl_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru_pembimbing` (`id_guru`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pkl_perusahaan` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pkl_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
