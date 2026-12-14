-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Database: `tagihan_internet`
--

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------

--
-- Table structure for table `tb_kas`
--

CREATE TABLE `tb_kas` (
  `id_kas` int(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi` int(11) NOT NULL DEFAULT 0,
  `tgl_kas` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `penerimaan` int(11) NOT NULL DEFAULT 0,
  `pengeluaran` int(11) NOT NULL DEFAULT 0,
  `jenis_kas` varchar(15) NOT NULL DEFAULT '',
  `status` int(11) NOT NULL DEFAULT 0,
  `id_tagihan` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_kas`),
  KEY `idx_tgl_kas` (`tgl_kas`),
  KEY `idx_id_tagihan` (`id_tagihan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_paket`
--

CREATE TABLE `tb_paket` (
  `id_paket` int(11) NOT NULL AUTO_INCREMENT,
  `nama_paket` varchar(255) NOT NULL,
  `harga` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_paket`
--

INSERT INTO `tb_paket` (`id_paket`, `nama_paket`, `harga`) VALUES
(1, '1MB PERSONAL', 50000),
(2, '2MB PERSONAL', 100000),
(3, '3MB', 300000),
(4, '4MB', 300000);

-- --------------------------------------------------------

--
-- Table structure for table `tb_pelanggan`
--

CREATE TABLE `tb_pelanggan` (
  `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_pelanggan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL DEFAULT '',
  `no_telp` varchar(20) NOT NULL DEFAULT '',
  `paket` int(11) NOT NULL,
  PRIMARY KEY (`id_pelanggan`),
  KEY `idx_paket` (`paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_pelanggan`
--

INSERT INTO `tb_pelanggan` (`id_pelanggan`, `nama_pelanggan`, `alamat`, `no_telp`, `paket`) VALUES
(2, 'ADI SETYO N', 'Jalan A. Yani No. 02 Randublatung- Blora Jateng', '6281315029099', 2),
(4, 'Dading Hermawan', 'Randublatung', '6281315029099', 1),
(5, 'AHMAD ALI', 'Jakarta', '6281315029099', 2),
(6, 'RAFIKA DEWI, SE', 'Jakarta', '6285781480396', 1);

-- --------------------------------------------------------

--
-- Table structure for table `tb_profile`
--

CREATE TABLE `tb_profile` (
  `id_profile` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(255) NOT NULL,
  `alamat` text NOT NULL,
  `telpon` varchar(20) NOT NULL DEFAULT '',
  `website` varchar(100) NOT NULL DEFAULT '',
  `kota` varchar(100) NOT NULL DEFAULT '',
  `bendahara` varchar(100) NOT NULL DEFAULT '',
  `nip` varchar(30) NOT NULL DEFAULT '',
  `foto` varchar(255) NOT NULL DEFAULT 'Logo GMDP Teknologi Transparan.png',
  `ktu` varchar(255) NOT NULL DEFAULT '',
  `nip_ktu` varchar(30) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_profile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_profile`
--

INSERT INTO `tb_profile` (`id_profile`, `nama_sekolah`, `alamat`, `telpon`, `website`, `kota`, `bendahara`, `nip`, `foto`, `ktu`, `nip_ktu`) VALUES
(1, 'POP GMDP BOJONEGORO', 'Dukuh Jogo Rt/Rw 002/002 Desa. Gembyungan Kec. Randublatung Kab. Blora - Jawa Tengah\r\nTelp. 085781480396', '021.090939', 'www.sekolah.com', 'Jakarta', 'Bejo Santoso', '1968890993933434', 'Logo GMDP Teknologi Transparan.png', 'ABDUL MUIS', '343434343434');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tagihan`
--

CREATE TABLE `tb_tagihan` (
  `id_tagihan` int(11) NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int(11) NOT NULL,
  `bulan_tahun` varchar(30) NOT NULL,
  `jml_bayar` int(11) NOT NULL DEFAULT 0,
  `terbayar` int(11) NOT NULL DEFAULT 0,
  `tgl_bayar` date DEFAULT NULL,
  `status_bayar` int(11) NOT NULL DEFAULT 0,
  `no_invoice` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_tagihan`),
  UNIQUE KEY `uniq_pelanggan_bulan` (`id_pelanggan`, `bulan_tahun`),
  KEY `idx_bulan_tahun` (`bulan_tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `nama_user` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` varchar(30) NOT NULL,
  `foto` varchar(255) NOT NULL DEFAULT 'avatar.png',
  `id_pelanggan` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  KEY `idx_id_pelanggan` (`id_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`id`, `username`, `nama_user`, `password`, `level`, `foto`, `id_pelanggan`) VALUES
(1, 'admin', 'Admin', '$2y$10$lfZLQs1VzcONUntPeAG8g.7kX2irgVDh946ktEpSnPEhSSerfHv4C', 'admin', 'avatar.png', 0);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
