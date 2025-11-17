-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 27, 2025 at 03:40 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sipnu_batola`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_anggota`
--

CREATE TABLE `tb_anggota` (
  `id_anggota` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `no_anggota` varchar(50) DEFAULT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `alamat` text,
  `no_hp` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `id_kecamatan` int DEFAULT NULL,
  `id_desa` int DEFAULT NULL,
  `id_wilayah` int DEFAULT NULL,
  `id_banom` int DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `status_keanggotaan` enum('Aktif','Tidak Aktif','Wafat','Pindah') DEFAULT 'Aktif',
  `foto` varchar(255) DEFAULT NULL,
  `qrcode` varchar(255) DEFAULT NULL,
  `tgl_cetak_kta` timestamp NULL DEFAULT NULL,
  `tanggal_daftar` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `dibuat_oleh` int DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Triggers `tb_anggota`
--
DELIMITER $$
CREATE TRIGGER `trg_auto_no_anggota` BEFORE INSERT ON `tb_anggota` FOR EACH ROW BEGIN
  DECLARE last_no INT DEFAULT 0;
  DECLARE new_no VARCHAR(20);
  SET last_no = (SELECT IFNULL(MAX(SUBSTRING_INDEX(no_anggota, '-', -1)), 0) FROM tb_anggota);
  SET new_no = LPAD(last_no + 1, 4, '0');
  SET NEW.no_anggota = CONCAT('NU-BATOLA-', YEAR(CURDATE()), '-', new_no);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `tb_banom`
--

CREATE TABLE `tb_banom` (
  `id_banom` int NOT NULL,
  `nama_banom` varchar(100) DEFAULT NULL,
  `singkatan` varchar(50) DEFAULT NULL,
  `keterangan` text,
  `logo_kiri` varchar(255) DEFAULT NULL,
  `logo_kanan` varchar(255) DEFAULT NULL,
  `alamat` text,
  `warna_header` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telp` varchar(50) DEFAULT NULL,
  `tahun_berdiri` year DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_banom`
--

INSERT INTO `tb_banom` (`id_banom`, `nama_banom`, `singkatan`, `keterangan`, `logo_kiri`, `logo_kanan`, `alamat`, `warna_header`, `email`, `no_telp`, `tahun_berdiri`, `created_at`) VALUES
(1, 'Pergerakan Mahasiswa Islam Indonesia', 'PMII', 'PC PMII CAB BARITO KUALA', 'uploads/banom/logo_1761313443_68fb82a35fad9.png', NULL, 'Jalan Trans Kalimantan Desa Beringin Jaya Kabupaten Barito Kuala', '#0337d3', 'pmiibatola1960@gmail.com', '085822524486', 2020, '2025-10-23 15:00:16'),
(2, 'Ikatan Pelajar Nahdlatul Ulama', 'IPNU', 'Ikatan Pelajar Nahdlatul Ulama', 'uploads/banom/logo_1761313691_68fb839b6af54.png', NULL, '-', '#1a5f3e', 'ipnu@gmail.com', '08', NULL, '2025-10-24 13:48:11'),
(3, 'Ikatan Pelajar Putri Nahdlatul Ulama', 'IPPNU', 'Ikatan Pelajar Putri Nahdlatul Ulama', 'uploads/banom/logo_1761314016_68fb84e0b0b48.png', NULL, '-', '#1a5f3e', 'ippnu@gmail.com', '08', NULL, '2025-10-24 13:53:36'),
(4, 'Gerakan Pemuda Ansor', 'GP ANSOR', '', 'uploads/banom/logo_1761314719_68fb879f23230.png', NULL, '', '#1a5f3e', 'gpansor@gmail.com', '08', NULL, '2025-10-24 14:05:19'),
(5, 'Fatayat', 'Fatayat', '', 'uploads/banom/logo_1761314812_68fb87fc351d7.jpg', NULL, '', '#1a5f3e', 'fatayat@gmail.com', '08', NULL, '2025-10-24 14:06:52');

-- --------------------------------------------------------

--
-- Table structure for table `tb_berita`
--

CREATE TABLE `tb_berita` (
  `id_berita` int NOT NULL,
  `id_banom` int DEFAULT NULL,
  `id_wilayah` int DEFAULT NULL,
  `judul` varchar(200) DEFAULT NULL,
  `isi` text,
  `tanggal_berita` date DEFAULT NULL,
  `tempat` varchar(150) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `kategori` enum('Berita','Kegiatan','Pengumuman') DEFAULT 'Berita',
  `penulis` varchar(100) DEFAULT NULL,
  `dibuat_oleh` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_berita`
--

INSERT INTO `tb_berita` (`id_berita`, `id_banom`, `id_wilayah`, `judul`, `isi`, `tanggal_berita`, `tempat`, `thumbnail`, `kategori`, `penulis`, `dibuat_oleh`, `created_at`, `updated_at`) VALUES
(2, NULL, 1, 'Kemenag Barito Kuala Gelar Peringatan Hari Santri Nasional Tahun 2025', 'Marabahan (Kemenag Batola) – Kantor Kementerian Agama Kabupaten Barito Kuala menggelar peringatan Hari Santri Nasional (HSN) tahun 2025 di Masjid Nurul Anwar Marabahan, pada Rabu (22/10/2025).\r\n\r\nWakil Bupati Barito Kuala, H. Herman Susilo, hadir sekaligus membacakan sambutan Menteri Agama Republik Indonesia dalam momentum Hari Santri tahun ini.\r\n\r\nDalam sambutannya, Menteri Agama RI melalui Wakil Bupati Barito Kuala menyampaikan bahwa peringatan Hari Santri bukan sekadar seremoni, tetapi momentum untuk meneguhkan semangat kebangsaan, menumbuhkan nilai-nilai moderasi beragama, dan memperkokoh kontribusi santri dalam membangun negeri.\r\n\r\nKepala Kantor Kementerian Agama Kabupaten Barito Kuala, H. Anwar Hadimi, S.Pd., M.Pd., dalam keterangannya menyampaikan bahwa peringatan Hari Santri bukan sekadar seremoni tahunan, tetapi merupakan bentuk penghormatan terhadap kontribusi besar para santri, ulama, dan pesantren dalam perjuangan kemerdekaan serta pembangunan bangsa. “Nilai-nilai keikhlasan, kemandirian, dan disiplin yang melekat pada diri santri harus senantiasa menjadi teladan bagi generasi penerus,” ujarnya.\r\n\r\nSebagai bentuk kepedulian sosial dan solidaritas kemanusiaan, rangkaian kegiatan turut diisi dengan pembacaan doa dan tahlil bersama untuk para korban bencana di Pondok Pesantren Al Khoziny, serta doa bagi keselamatan dan kemaslahatan bangsa Indonesia.\r\n\r\nPeringatan Hari Santri Nasional Tahun 2025 ini juga dihadiri oleh perwakilan dari Kejaksaan Negeri Barito Kuala, Badan Narkotika Nasional (BNN), Bawaslu, Dinas Pendidikan, Baznas, Bank Rakyat Indonesia (BRI), Bank Kalsel, Kepala KUA Kecamatan, serta unsur organisasi kemasyarakatan Islam di Kabupaten Barito Kuala.\r\n\r\n\r\nDengan mengusung tema “Mengawal Indonesia Menuju Peradaban Dunia”, Kementerian Agama Kabupaten Barito Kuala berharap semangat juang dan pengabdian para santri terus hidup dalam menjaga persatuan, perdamaian, dan kemajuan bangsa Indonesia.', '2025-10-24', 'Marabahan', 'thumb_1761272367_68fae22f0e73a.png', 'Berita', 'Humas SIPNU', 1, '2025-10-24 02:19:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_berita_foto`
--

CREATE TABLE `tb_berita_foto` (
  `id_foto` int NOT NULL,
  `id_berita` int DEFAULT NULL,
  `file_foto` varchar(255) DEFAULT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `urutan` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_desa`
--

CREATE TABLE `tb_desa` (
  `id_desa` int NOT NULL,
  `id_kecamatan` int DEFAULT NULL,
  `nama_desa` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_desa`
--

INSERT INTO `tb_desa` (`id_desa`, `id_kecamatan`, `nama_desa`) VALUES
(1, 1, 'Beringin Kencana'),
(2, 1, 'Karya Baru'),
(3, 1, 'Kuala Lupak'),
(4, 1, 'Sungai Jingah Besar'),
(5, 1, 'Sungai Telan Besar'),
(6, 1, 'Sungai Telan Kecil'),
(7, 1, 'Sungai Telan Muara'),
(8, 1, 'Sungai Teras Dalam'),
(9, 1, 'Sungai Teras Luar'),
(10, 1, 'Tabunganen Kecil'),
(11, 1, 'Tabunganen Muara'),
(12, 1, 'Tabunganen Pemurus'),
(13, 1, 'Tabunganen Tengah'),
(14, 1, 'Tanggul Rejo'),
(15, 2, 'Damsari'),
(16, 2, 'Jelapat Baru'),
(17, 2, 'Jelapat I'),
(18, 2, 'Koanda'),
(19, 2, 'Purwosari Baru'),
(20, 2, 'Purwosari I'),
(21, 2, 'Purwosari II'),
(22, 2, 'Sekata Baru'),
(23, 2, 'Sidorejo'),
(24, 2, 'Tamban Bangun'),
(25, 2, 'Tamban Bangun Baru'),
(26, 2, 'Tamban Kecil'),
(27, 2, 'Tamban Muara'),
(28, 2, 'Tamban Muara Baru'),
(29, 2, 'Tamban Sari Baru'),
(30, 2, 'Tinggiran II Luar'),
(31, 3, 'Andaman'),
(32, 3, 'Andaman II'),
(33, 3, 'Anjir Pasar Kota'),
(34, 3, 'Anjir Pasar Kota II'),
(35, 3, 'Anjir Pasar Lama'),
(36, 3, 'Anjir Seberang Pasar'),
(37, 3, 'Anjir Seberang Pasar II'),
(38, 3, 'Banyiur'),
(39, 3, 'Barunai Baru'),
(40, 3, 'Danau Karya'),
(41, 3, 'Gandaraya'),
(42, 3, 'Gandaria'),
(43, 3, 'Hilir Mesjid'),
(44, 3, 'Mentaren'),
(45, 3, 'Pandan Sari'),
(46, 4, 'Anjir Muara Kota'),
(47, 4, 'Anjir Muara Kota Tengah'),
(48, 4, 'Anjir Muara Lama'),
(49, 4, 'Anjir Serapat Baru'),
(50, 4, 'Anjir Serapat Baru I'),
(51, 4, 'Anjir Serapat Lama'),
(52, 4, 'Anjir Serapat Muara'),
(53, 4, 'Anjir Serapat Muara I'),
(54, 4, 'Beringin Jaya'),
(55, 4, 'Marabahan Baru'),
(56, 4, 'Patih Muhur'),
(57, 4, 'Patih Muhur Baru'),
(58, 4, 'Sepakat Bersama'),
(59, 4, 'Sungai Punggu'),
(60, 4, 'Sungai Punggu Baru'),
(61, 5, 'Berangas Timur'),
(62, 5, 'Beringin'),
(63, 5, 'Pulau Sugara'),
(64, 5, 'Sungai Lumbah'),
(65, 5, 'Tatah Mesjid'),
(66, 5, 'Panca Karya'),
(67, 5, 'Pulau Alalak'),
(68, 5, 'Pulau Sewangi'),
(69, 5, 'Sungai Pitung'),
(70, 5, 'Belandean'),
(71, 5, 'Belandean Muara'),
(72, 5, 'Tanjung Harapan'),
(73, 5, 'Semangat Dalam'),
(74, 5, 'Semangat Bakti'),
(75, 5, 'Semangat Karya'),
(76, 5, 'Berangas'),
(77, 5, 'Berangas Barat'),
(78, 5, 'Handil Bakti'),
(79, 6, 'Antasan Segara'),
(80, 6, 'Bangkit Baru'),
(81, 6, 'Karang Bunga'),
(82, 6, 'Karang Indah'),
(83, 6, 'Lok Rawa'),
(84, 6, 'Pantai Hambawang'),
(85, 6, 'Puntik Dalam'),
(86, 6, 'Puntik Luar'),
(87, 6, 'Puntik Tengah'),
(88, 6, 'Sungai Ramania'),
(89, 6, 'Tabing Rimbah'),
(90, 6, 'Tanipah'),
(91, 6, 'Tatah Alayung'),
(92, 6, 'Terantang'),
(93, 7, 'Danda Jaya'),
(94, 7, 'Pindahan Baru'),
(95, 7, 'Simpang Arja'),
(96, 7, 'Sinar Baru'),
(97, 7, 'Sungai Bamban'),
(98, 7, 'Sungai Gampa'),
(99, 7, 'Sungai Gampa Asahi'),
(100, 7, 'Sungai Pantai'),
(101, 7, 'Sungai Sahurai'),
(102, 8, 'Bambangin'),
(103, 8, 'Belawang'),
(104, 8, 'Binaan Baru'),
(105, 8, 'Karang Buah'),
(106, 8, 'Karang Dukuh'),
(107, 8, 'Murung Keramat'),
(108, 8, 'Parimata'),
(109, 8, 'Patih Selera'),
(110, 8, 'Rangga Surya'),
(111, 8, 'Samuda'),
(112, 8, 'Sukaramai'),
(113, 8, 'Sungai Seluang'),
(114, 8, 'Sungai Seluang Pasar'),
(115, 9, 'Badandan'),
(116, 9, 'Bantuil'),
(117, 9, 'Sawahan'),
(118, 9, 'Simpang Nungki'),
(119, 9, 'Sungai Kambat'),
(120, 9, 'Sungai Rasau'),
(121, 9, 'Sungai Raya'),
(122, 9, 'Sungai Tunjang'),
(123, 10, 'Bahalayung'),
(124, 10, 'Balukung'),
(125, 10, 'Banitan'),
(126, 10, 'Batik'),
(127, 10, 'Benua Anyar'),
(128, 10, 'Murung Raya'),
(129, 10, 'Palingkau'),
(130, 10, 'Sungai Lirik'),
(131, 10, 'Lepasan'),
(132, 11, 'Asia Baru'),
(133, 11, 'Batik'),
(134, 11, 'Jambu'),
(135, 11, 'Jambu Baru'),
(136, 11, 'Jarenang'),
(137, 11, 'Kabuau'),
(138, 11, 'Kuripan'),
(139, 11, 'Rimbung Tulang'),
(140, 11, 'Tabatan'),
(141, 12, 'Bandar Karya'),
(142, 12, 'Karya Indah'),
(143, 12, 'Karya Jadi'),
(144, 12, 'Karya Makmur'),
(145, 12, 'Muara Pulau'),
(146, 12, 'Pantang Baru'),
(147, 12, 'Pantang Raya'),
(148, 12, 'Rantau Bamban'),
(149, 12, 'Tabukan Raya'),
(150, 12, 'Tamba Jaya'),
(151, 12, 'Teluk Tamba'),
(152, 13, 'Indah Sari'),
(153, 13, 'Jelapat II'),
(154, 13, 'Karang Mekar'),
(155, 13, 'Mekarsari'),
(156, 13, 'Tamban Raya'),
(157, 13, 'Tamban Raya Baru'),
(158, 13, 'Tinggiran Baru'),
(159, 13, 'Tinggiran Darat'),
(160, 13, 'Tinggiran Tengah'),
(161, 14, 'Bagagap'),
(162, 14, 'Barambai'),
(163, 14, 'Handil Barabai'),
(164, 14, 'Karya Baru'),
(165, 14, 'Karya Tani'),
(166, 14, 'Kolam Kanan'),
(167, 14, 'Kolam Kiri'),
(168, 14, 'Kolam Kiri Dalam'),
(169, 14, 'Pendalaman'),
(170, 14, 'Pendalaman Baru'),
(171, 14, 'Sungai Kali'),
(172, 15, 'Antar Baru'),
(173, 15, 'Antar Jaya'),
(174, 15, 'Antar Raya'),
(175, 15, 'Bagus'),
(176, 15, 'Baliuk'),
(177, 15, 'Karya Maju'),
(178, 15, 'Penghulu'),
(179, 15, 'Sido Makmur'),
(180, 15, 'Marabahan Kota'),
(181, 15, 'Ulu Benteng'),
(182, 16, 'Babat Raya'),
(183, 16, 'Dwipa Sari'),
(184, 16, 'Kolam Kanan'),
(185, 16, 'Kolam Kiri'),
(186, 16, 'Kolam Makmur'),
(187, 16, 'Pinang Habang'),
(188, 16, 'Roham Raya'),
(189, 16, 'Sidomulyo'),
(190, 16, 'Simpang Jaya'),
(191, 16, 'Sumber Rahayu'),
(192, 16, 'Surya Kanta'),
(193, 16, 'Tumih'),
(194, 16, 'Waringin Kencana'),
(195, 17, 'Bahandang'),
(196, 17, 'Cahaya Baru'),
(197, 17, 'Jejangkit Barat'),
(198, 17, 'Jejangkit Muara'),
(199, 17, 'Jejangkit Pasar'),
(200, 17, 'Jejangkit Timur'),
(201, 17, 'Sampurna');

-- --------------------------------------------------------

--
-- Table structure for table `tb_kecamatan`
--

CREATE TABLE `tb_kecamatan` (
  `id_kecamatan` int NOT NULL,
  `nama_kecamatan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_kecamatan`
--

INSERT INTO `tb_kecamatan` (`id_kecamatan`, `nama_kecamatan`) VALUES
(1, 'Tabunganen'),
(2, 'Tamban'),
(3, 'Anjir Pasar'),
(4, 'Anjir Muara'),
(5, 'Alalak'),
(6, 'Mandastana'),
(7, 'Rantau Badauh'),
(8, 'Belawang'),
(9, 'Cerbon'),
(10, 'Bakumpai'),
(11, 'Kuripan'),
(12, 'Tabukan'),
(13, 'Mekarsari'),
(14, 'Barambai'),
(15, 'Marabahan'),
(16, 'Wanaraya'),
(17, 'Jejangkit');

-- --------------------------------------------------------

--
-- Table structure for table `tb_log_aktivitas`
--

CREATE TABLE `tb_log_aktivitas` (
  `id_log` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `aktivitas` text,
  `waktu` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_log_aktivitas`
--

INSERT INTO `tb_log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `waktu`) VALUES
(1, 1, 'Login ke sistem', '2025-10-22 15:54:27'),
(2, 1, 'Logout dari sistem', '2025-10-22 16:18:13'),
(3, 1, 'Login ke sistem', '2025-10-23 00:47:52'),
(4, 1, 'Login ke sistem', '2025-10-23 01:08:07'),
(5, 1, 'Login ke sistem', '2025-10-23 02:21:16'),
(6, 1, 'Login ke sistem', '2025-10-23 05:17:22'),
(7, 1, 'Login ke sistem', '2025-10-23 05:46:46'),
(8, 1, 'Logout dari sistem', '2025-10-23 07:48:00'),
(9, 1, 'Login ke sistem', '2025-10-23 07:48:11'),
(10, 1, 'Logout dari sistem', '2025-10-23 08:05:35'),
(11, 1, 'Login ke sistem', '2025-10-23 08:05:41'),
(12, 1, 'Login ke sistem', '2025-10-23 08:18:19'),
(13, 1, 'Login ke sistem', '2025-10-23 12:24:30'),
(14, 1, 'Logout dari sistem', '2025-10-23 12:44:51'),
(15, 1, 'Login ke sistem', '2025-10-23 12:44:59'),
(16, 1, 'Logout dari sistem', '2025-10-23 13:15:31'),
(17, 1, 'Login ke sistem', '2025-10-23 13:21:08'),
(18, 1, 'Logout dari sistem', '2025-10-23 13:25:43'),
(19, 1, 'Login ke sistem', '2025-10-23 13:39:11'),
(20, 1, 'Logout dari sistem', '2025-10-23 13:39:35'),
(21, 1, 'Login ke sistem', '2025-10-23 13:40:13'),
(22, 1, 'Login ke sistem', '2025-10-23 14:08:46'),
(23, 1, 'Logout dari sistem', '2025-10-23 14:11:15'),
(24, 1, 'Login ke sistem', '2025-10-23 14:13:38'),
(25, 1, 'Logout dari sistem', '2025-10-23 14:27:11'),
(26, 1, 'Login ke sistem', '2025-10-23 14:27:46'),
(27, 1, 'Menambah banom: Pergerakan Mahasiswa Islam Indonesia', '2025-10-23 15:00:16'),
(28, 1, 'Mengupdate banom: Pergerakan Mahasiswa Islam Indonesia', '2025-10-23 15:06:47'),
(29, 1, 'Logout dari sistem', '2025-10-23 15:10:03'),
(30, 1, 'Login ke sistem', '2025-10-24 01:05:05'),
(31, 1, 'Menambah wilayah: PC NU BARITO KUALA', '2025-10-24 01:15:55'),
(32, 1, 'Logout dari sistem', '2025-10-24 01:22:42'),
(33, 1, 'Login ke sistem', '2025-10-24 01:28:55'),
(34, 1, 'Menambah berita: Kemenag Barito Kuala Gelar Peringatan Hari Santri Nasional Tahun 2025', '2025-10-24 01:56:18'),
(35, 1, 'Menambah berita: Kemenag Barito Kuala Gelar Peringatan Hari Santri Nasional Tahun 2025', '2025-10-24 02:19:27'),
(37, 1, 'Login ke sistem', '2025-10-24 10:51:37'),
(38, 1, 'Login ke sistem', '2025-10-24 13:27:39'),
(39, 1, 'Logout dari sistem', '2025-10-24 13:27:43'),
(40, 1, 'Login ke sistem', '2025-10-24 13:32:36'),
(41, 1, 'Mengupdate banom: Pergerakan Mahasiswa Islam Indonesia', '2025-10-24 13:44:03'),
(42, 1, 'Menambah banom: Ikatan Pelajar Nahdlatul Ulama', '2025-10-24 13:48:11'),
(43, 1, 'Menambah banom: Ikatan Pelajar Putri Nahdlatul Ulama', '2025-10-24 13:53:36'),
(44, 1, 'Logout dari sistem', '2025-10-24 13:59:21'),
(45, 1, 'Login ke sistem', '2025-10-24 13:59:45'),
(46, 1, 'Menambah banom: Gerakan Pemuda Ansor', '2025-10-24 14:05:19'),
(47, 1, 'Menambah banom: Fatayat', '2025-10-24 14:06:52'),
(48, 1, 'Menambah anggota baru: H. Anwar Hadimi, S.Pd., M.Pd. (ID: 1)', '2025-10-24 14:12:50'),
(49, 1, 'Login ke sistem', '2025-10-25 05:59:57'),
(50, 1, 'Logout dari sistem', '2025-10-25 06:17:17'),
(51, 1, 'Login ke sistem', '2025-10-25 15:58:39'),
(52, 1, 'Logout dari sistem', '2025-10-25 16:31:44'),
(53, 1, 'Login ke sistem', '2025-10-27 00:46:40'),
(54, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:06:56'),
(55, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:08:55'),
(56, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:10:38'),
(57, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:15:27'),
(58, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:15:36'),
(59, 1, 'Generate QR Code untuk anggota ID: 1', '2025-10-27 02:20:10'),
(60, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:20:23'),
(61, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:21:24'),
(62, 1, 'Logout dari sistem', '2025-10-27 02:22:02'),
(63, 1, 'Login ke sistem', '2025-10-27 02:22:59'),
(64, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:23:37'),
(65, 1, 'Mengupdate data anggota: H. Anwar Hadimi, S.Pd., M.Pd. (ID: 1)', '2025-10-27 02:33:25'),
(66, 1, 'Mencetak 1 KTA anggota', '2025-10-27 02:33:32'),
(67, 1, 'Menambah anggota baru: Muhammad Rifqi,S.Sos (ID: 2)', '2025-10-27 02:43:01'),
(68, 1, 'Menghapus data anggota ID: 2', '2025-10-27 02:45:58'),
(69, 1, 'Menambah anggota baru: Muhammad Rifqi,S.Sos (ID: 3)', '2025-10-27 02:48:02'),
(70, 1, 'Menambah anggota baru: Muhammad Rifqi,S.Sos (ID: 4)', '2025-10-27 03:00:05'),
(71, 1, 'Menambah anggota baru: Ahmad Fauzi,S.Kom (ID: 5)', '2025-10-27 03:05:37');

-- --------------------------------------------------------

--
-- Table structure for table `tb_pengaturan`
--

CREATE TABLE `tb_pengaturan` (
  `id_pengaturan` int NOT NULL,
  `nama_aplikasi` varchar(150) DEFAULT 'SIPNU Batola',
  `logo_pcnu` varchar(255) DEFAULT NULL,
  `alamat_pcnu` text,
  `kontak_pcnu` varchar(50) DEFAULT NULL,
  `versi` varchar(20) DEFAULT 'v1.2.0',
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id_user` int NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','operator','anggota') DEFAULT 'anggota',
  `id_wilayah` int DEFAULT NULL,
  `id_banom` int DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`id_user`, `nama`, `username`, `email`, `password`, `role`, `id_wilayah`, `id_banom`, `status`, `last_login`, `created_at`) VALUES
(1, 'Admin PCNU Barito Kuala', 'adminbatola', 'admin@sipnu-batola.org', '$2y$10$DkHlMXOTaWRp27AywERzuebdQv05v7/MQ4OsI.12KU6Pm5uaio0q6', 'admin', NULL, NULL, 'Aktif', '2025-10-27 02:22:59', '2025-10-22 14:33:29');

-- --------------------------------------------------------

--
-- Table structure for table `tb_wilayah`
--

CREATE TABLE `tb_wilayah` (
  `id_wilayah` int NOT NULL,
  `nama_wilayah` varchar(100) DEFAULT NULL,
  `tipe_wilayah` enum('PCNU','MWCNU','RANTING') DEFAULT NULL,
  `induk_id` int DEFAULT NULL,
  `alamat_sekretariat` text,
  `ketua` varchar(100) DEFAULT NULL,
  `kontak` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_wilayah`
--

INSERT INTO `tb_wilayah` (`id_wilayah`, `nama_wilayah`, `tipe_wilayah`, `induk_id`, `alamat_sekretariat`, `ketua`, `kontak`, `created_at`) VALUES
(1, 'PC NU BARITO KUALA', 'PCNU', NULL, '-', 'H.Anwar Hadimi, S.Pd., M.Pd.', '', '2025-10-24 01:15:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_anggota`
--
ALTER TABLE `tb_anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `no_anggota` (`no_anggota`),
  ADD UNIQUE KEY `nik` (`nik`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_kecamatan` (`id_kecamatan`),
  ADD KEY `id_desa` (`id_desa`),
  ADD KEY `id_banom` (`id_banom`),
  ADD KEY `id_wilayah` (`id_wilayah`);

--
-- Indexes for table `tb_banom`
--
ALTER TABLE `tb_banom`
  ADD PRIMARY KEY (`id_banom`);

--
-- Indexes for table `tb_berita`
--
ALTER TABLE `tb_berita`
  ADD PRIMARY KEY (`id_berita`),
  ADD KEY `id_banom` (`id_banom`),
  ADD KEY `id_wilayah` (`id_wilayah`);

--
-- Indexes for table `tb_berita_foto`
--
ALTER TABLE `tb_berita_foto`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `id_berita` (`id_berita`);

--
-- Indexes for table `tb_desa`
--
ALTER TABLE `tb_desa`
  ADD PRIMARY KEY (`id_desa`),
  ADD KEY `id_kecamatan` (`id_kecamatan`);

--
-- Indexes for table `tb_kecamatan`
--
ALTER TABLE `tb_kecamatan`
  ADD PRIMARY KEY (`id_kecamatan`);

--
-- Indexes for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `tb_pengaturan`
--
ALTER TABLE `tb_pengaturan`
  ADD PRIMARY KEY (`id_pengaturan`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  ADD PRIMARY KEY (`id_wilayah`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_anggota`
--
ALTER TABLE `tb_anggota`
  MODIFY `id_anggota` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_banom`
--
ALTER TABLE `tb_banom`
  MODIFY `id_banom` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tb_berita`
--
ALTER TABLE `tb_berita`
  MODIFY `id_berita` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tb_berita_foto`
--
ALTER TABLE `tb_berita_foto`
  MODIFY `id_foto` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_desa`
--
ALTER TABLE `tb_desa`
  MODIFY `id_desa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=202;

--
-- AUTO_INCREMENT for table `tb_kecamatan`
--
ALTER TABLE `tb_kecamatan`
  MODIFY `id_kecamatan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `tb_pengaturan`
--
ALTER TABLE `tb_pengaturan`
  MODIFY `id_pengaturan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  MODIFY `id_wilayah` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_anggota`
--
ALTER TABLE `tb_anggota`
  ADD CONSTRAINT `tb_anggota_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`) ON DELETE SET NULL,
  ADD CONSTRAINT `tb_anggota_ibfk_2` FOREIGN KEY (`id_kecamatan`) REFERENCES `tb_kecamatan` (`id_kecamatan`),
  ADD CONSTRAINT `tb_anggota_ibfk_3` FOREIGN KEY (`id_desa`) REFERENCES `tb_desa` (`id_desa`),
  ADD CONSTRAINT `tb_anggota_ibfk_4` FOREIGN KEY (`id_banom`) REFERENCES `tb_banom` (`id_banom`),
  ADD CONSTRAINT `tb_anggota_ibfk_5` FOREIGN KEY (`id_wilayah`) REFERENCES `tb_wilayah` (`id_wilayah`);

--
-- Constraints for table `tb_berita`
--
ALTER TABLE `tb_berita`
  ADD CONSTRAINT `tb_berita_ibfk_1` FOREIGN KEY (`id_banom`) REFERENCES `tb_banom` (`id_banom`),
  ADD CONSTRAINT `tb_berita_ibfk_2` FOREIGN KEY (`id_wilayah`) REFERENCES `tb_wilayah` (`id_wilayah`);

--
-- Constraints for table `tb_berita_foto`
--
ALTER TABLE `tb_berita_foto`
  ADD CONSTRAINT `tb_berita_foto_ibfk_1` FOREIGN KEY (`id_berita`) REFERENCES `tb_berita` (`id_berita`) ON DELETE CASCADE;

--
-- Constraints for table `tb_desa`
--
ALTER TABLE `tb_desa`
  ADD CONSTRAINT `tb_desa_ibfk_1` FOREIGN KEY (`id_kecamatan`) REFERENCES `tb_kecamatan` (`id_kecamatan`);

--
-- Constraints for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD CONSTRAINT `tb_log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
