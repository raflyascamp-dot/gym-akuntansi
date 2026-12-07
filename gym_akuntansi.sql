-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 07, 2026 at 02:11 AM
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
-- Database: `gym_akuntansi`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tutup_buku` (IN `p_id_periode` VARCHAR(15))   BEGIN
    DECLARE v_jurnal_penutup_id VARCHAR(20);
    DECLARE v_total_pendapatan DECIMAL(15, 2) DEFAULT 0;
    DECLARE v_total_beban DECIMAL(15, 2) DEFAULT 0;
    DECLARE v_laba_bersih DECIMAL(15, 2) DEFAULT 0;

    SET v_jurnal_penutup_id = CONCAT('JRN-CLS-', p_id_periode);

    SELECT COALESCE(SUM(dj.Kredit - dj.Debit), 0) INTO v_total_pendapatan
    FROM detail_jurnal dj JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode AND a.tipe_akun = 'Pendapatan';

    SELECT COALESCE(SUM(dj.Debit - dj.Kredit), 0) INTO v_total_beban
    FROM detail_jurnal dj JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode AND a.tipe_akun = 'Beban';

    SET v_laba_bersih = v_total_pendapatan - v_total_beban;

    INSERT INTO jurnal (ID_jurnal, ID_periode, Tanggal, Keterangan)
    VALUES (v_jurnal_penutup_id, p_id_periode, CURDATE(), CONCAT('Jurnal Penutup Periode ', p_id_periode));

    INSERT INTO jurnal_penutup (ID_jurnal, Jenis_penutup)
    VALUES (v_jurnal_penutup_id, 'Penutupan Akun Nominal ke Modal Pemilik');

    IF v_total_pendapatan > 0 THEN
        INSERT INTO detail_jurnal VALUES (CONCAT('DJ-CLS1-', p_id_periode), v_jurnal_penutup_id, '401', v_total_pendapatan, 0.00);
    END IF;
    IF v_total_beban > 0 THEN
        INSERT INTO detail_jurnal VALUES (CONCAT('DJ-CLS2-', p_id_periode), v_jurnal_penutup_id, '501', 0.00, v_total_beban);
    END IF;
    IF v_laba_bersih >= 0 THEN
        INSERT INTO detail_jurnal VALUES (CONCAT('DJ-CLS3-', p_id_periode), v_jurnal_penutup_id, '301', 0.00, v_laba_bersih);
    ELSE
        INSERT INTO detail_jurnal VALUES (CONCAT('DJ-CLS3-', p_id_periode), v_jurnal_penutup_id, '301', ABS(v_laba_bersih), 0.00);
    END IF;

    UPDATE periode_akuntansi SET Status = 'Ditutup' WHERE ID_periode = p_id_periode;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_sisa_hari_membership` (`p_id_membership` VARCHAR(15)) RETURNS INT DETERMINISTIC BEGIN
    DECLARE v_sisa INT;
    SELECT DATEDIFF(DATE_ADD(m.Tgl_Mulai, INTERVAL pm.Durasi_Hari DAY), CURDATE()) INTO v_sisa
    FROM membership m JOIN paket_membership pm ON m.ID_paket = pm.ID_paket
    WHERE m.ID_membership = p_id_membership;
    RETURN COALESCE(v_sisa, 0);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `kode_akun` varchar(15) NOT NULL,
  `nama_akun` varchar(100) NOT NULL,
  `tipe_akun` enum('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`kode_akun`, `nama_akun`, `tipe_akun`) VALUES
('101', 'Kas Tunai', 'Aset'),
('102', 'Kas Bank / QRIS', 'Aset'),
('103', 'Persediaan Suplemen', 'Aset'),
('201', 'Utang Usaha', 'Kewajiban'),
('301', 'Modal Pemilik Studio', 'Ekuitas'),
('401', 'Pendapatan Paket Membership', 'Pendapatan'),
('402', 'Pendapatan Penjualan Produk', 'Pendapatan'),
('501', 'Beban Gaji & Operasional', 'Beban');

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `ID_anggota` varchar(15) NOT NULL,
  `Nama` varchar(100) NOT NULL,
  `No_hp` varchar(20) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Tgl_daftar` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`ID_anggota`, `Nama`, `No_hp`, `Email`, `Tgl_daftar`) VALUES
('ANG-001', 'Nisa Agustin', '085611223344', 'nisa.sakti@email.com', '2026-11-01'),
('ANG-002', 'Tuska Pratama', '085699887766', 'tuska.k@email.com', '2026-11-05'),
('ANG-003', 'Disti nur', '081234141234234', 'distii@gmail.comm', '2026-11-30'),
('ANG-004', 'Tareq', '0832525235', 'thareq@gmail.com', '2026-11-30');

-- --------------------------------------------------------

--
-- Table structure for table `booking_kelas`
--

CREATE TABLE `booking_kelas` (
  `ID_booking` varchar(15) NOT NULL,
  `ID_anggota` varchar(15) NOT NULL,
  `ID_Jadwal` varchar(15) NOT NULL,
  `Status_hadir` enum('Terdaftar','Hadir','Batal') NOT NULL DEFAULT 'Terdaftar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `buku_besar`
--

CREATE TABLE `buku_besar` (
  `ID_buku_besar` varchar(25) NOT NULL,
  `ID_detail_jurnal` varchar(25) NOT NULL,
  `Tgl_posting` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buku_besar`
--

INSERT INTO `buku_besar` (`ID_buku_besar`, `ID_detail_jurnal`, `Tgl_posting`) VALUES
('BB-D-3000022151', 'DJ-D-3000022151', '2026-11-30 07:02:21'),
('BB-D-3004395289', 'DJ-D-3004395289', '2026-11-30 11:39:52'),
('BB-D-3004403565', 'DJ-D-3004403565', '2026-11-30 11:40:35'),
('BB-D-3004410727', 'DJ-D-3004410727', '2026-11-30 11:41:07'),
('BB-D-3004414496', 'DJ-D-3004414496', '2026-11-30 11:41:44'),
('BB-D-3005132061', 'DJ-D-3005132061', '2026-11-30 12:13:20'),
('BB-D-PAY-2923554880', 'DJ-D-PAY-2923554880', '2026-11-30 06:55:48'),
('BB-D-PAY-2923585027', 'DJ-D-PAY-2923585027', '2026-11-30 06:58:50'),
('BB-D-PAY-3000095179', 'DJ-D-PAY-3000095179', '2026-11-30 07:09:51'),
('BB-D-PAY-3004333151', 'DJ-D-PAY-3004333151', '2026-11-30 11:33:31'),
('BB-D-PAY-3005142982', 'DJ-D-PAY-3005142982', '2026-11-30 12:14:29'),
('BB-K-3000022151', 'DJ-K-3000022151', '2026-11-30 07:02:21'),
('BB-K-3004395289', 'DJ-K-3004395289', '2026-11-30 11:39:52'),
('BB-K-3004403565', 'DJ-K-3004403565', '2026-11-30 11:40:35'),
('BB-K-3004410727', 'DJ-K-3004410727', '2026-11-30 11:41:07'),
('BB-K-3004414496', 'DJ-K-3004414496', '2026-11-30 11:41:44'),
('BB-K-3005132061', 'DJ-K-3005132061', '2026-11-30 12:13:20'),
('BB-K-PAY-2923554880', 'DJ-K-PAY-2923554880', '2026-11-30 06:55:48'),
('BB-K-PAY-2923585027', 'DJ-K-PAY-2923585027', '2026-11-30 06:58:50'),
('BB-K-PAY-3000095179', 'DJ-K-PAY-3000095179', '2026-11-30 07:09:51'),
('BB-K-PAY-3004333151', 'DJ-K-PAY-3004333151', '2026-11-30 11:33:31'),
('BB-K-PAY-3005142982', 'DJ-K-PAY-3005142982', '2026-11-30 12:14:29');

-- --------------------------------------------------------

--
-- Table structure for table `detail_jurnal`
--

CREATE TABLE `detail_jurnal` (
  `ID_detail_jurnal` varchar(20) NOT NULL,
  `ID_jurnal` varchar(20) NOT NULL,
  `Kode_akun` varchar(15) NOT NULL,
  `Debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Kredit` decimal(15,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_jurnal`
--

INSERT INTO `detail_jurnal` (`ID_detail_jurnal`, `ID_jurnal`, `Kode_akun`, `Debit`, `Kredit`) VALUES
('DJ-D-3000022151', 'JRN-EXP-3000022151', '501', '300000.00', '0.00'),
('DJ-D-3004395289', 'JRN-EXP-3004395289', '501', '50000.00', '0.00'),
('DJ-D-3004403565', 'JRN-EXP-3004403565', '501', '50000.00', '0.00'),
('DJ-D-3004410727', 'JRN-EXP-3004410727', '501', '200000.00', '0.00'),
('DJ-D-3004414496', 'JRN-EXP-3004414496', '501', '300000.00', '0.00'),
('DJ-D-3005132061', 'JRN-EXP-3005132061', '501', '100000.00', '0.00'),
('DJ-D-PAY-2923554880', 'JRN-PAY-2923554880', '102', '950000.00', '0.00'),
('DJ-D-PAY-2923585027', 'JRN-PAY-2923585027', '101', '450000.00', '0.00'),
('DJ-D-PAY-3000095179', 'JRN-PAY-3000095179', '101', '350000.00', '0.00'),
('DJ-D-PAY-3004333151', 'JRN-PAY-3004333151', '102', '450000.00', '0.00'),
('DJ-D-PAY-3005142982', 'JRN-PAY-3005142982', '101', '350000.00', '0.00'),
('DJ-K-3000022151', 'JRN-EXP-3000022151', '101', '0.00', '300000.00'),
('DJ-K-3004395289', 'JRN-EXP-3004395289', '101', '0.00', '50000.00'),
('DJ-K-3004403565', 'JRN-EXP-3004403565', '101', '0.00', '50000.00'),
('DJ-K-3004410727', 'JRN-EXP-3004410727', '101', '0.00', '200000.00'),
('DJ-K-3004414496', 'JRN-EXP-3004414496', '101', '0.00', '300000.00'),
('DJ-K-3005132061', 'JRN-EXP-3005132061', '101', '0.00', '100000.00'),
('DJ-K-PAY-2923554880', 'JRN-PAY-2923554880', '401', '0.00', '950000.00'),
('DJ-K-PAY-2923585027', 'JRN-PAY-2923585027', '402', '0.00', '450000.00'),
('DJ-K-PAY-3000095179', 'JRN-PAY-3000095179', '401', '0.00', '350000.00'),
('DJ-K-PAY-3004333151', 'JRN-PAY-3004333151', '402', '0.00', '450000.00'),
('DJ-K-PAY-3005142982', 'JRN-PAY-3005142982', '401', '0.00', '350000.00');

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `ID_detail` varchar(20) NOT NULL,
  `ID_transaksi` varchar(20) NOT NULL,
  `ID_produk` varchar(15) NOT NULL,
  `Jumlah` int NOT NULL,
  `Harga_satuan` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`ID_detail`, `ID_transaksi`, `ID_produk`, `Jumlah`, `Harga_satuan`) VALUES
('DTL-2923585027', 'TRX-2923585027', 'PRD-01', 1, '450000.00'),
('DTL-3004333151', 'TRX-3004333151', 'PRD-01', 1, '450000.00');

--
-- Triggers `detail_transaksi`
--
DELIMITER $$
CREATE TRIGGER `trg_potong_stok` AFTER INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    UPDATE produk SET Stok = Stok - NEW.Jumlah WHERE ID_produk = NEW.ID_produk;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `instruktur`
--

CREATE TABLE `instruktur` (
  `ID_staf` varchar(15) NOT NULL,
  `Spesialisasi` varchar(100) NOT NULL,
  `Tarif_persesi` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `instruktur`
--

INSERT INTO `instruktur` (`ID_staf`, `Spesialisasi`, `Tarif_persesi`) VALUES
('STF-003', 'HIIT & Strength', 150000);

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_kelas`
--

CREATE TABLE `jadwal_kelas` (
  `ID_Jadwal` varchar(15) NOT NULL,
  `ID_kelas` varchar(15) NOT NULL,
  `ID_staf` varchar(15) NOT NULL,
  `Tanggal` date NOT NULL,
  `Jam_mulai` time NOT NULL,
  `Ruangan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jadwal_kelas`
--

INSERT INTO `jadwal_kelas` (`ID_Jadwal`, `ID_kelas`, `ID_staf`, `Tanggal`, `Jam_mulai`, `Ruangan`) VALUES
('JDW-001', 'KLS-01', 'STF-003', '2026-11-30', '08:00:00', 'Studio Utama Lt. 1');

-- --------------------------------------------------------

--
-- Table structure for table `jurnal`
--

CREATE TABLE `jurnal` (
  `ID_jurnal` varchar(20) NOT NULL,
  `ID_periode` varchar(15) NOT NULL,
  `Tanggal` date NOT NULL,
  `Keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jurnal`
--

INSERT INTO `jurnal` (`ID_jurnal`, `ID_periode`, `Tanggal`, `Keterangan`) VALUES
('JRN-EXP-3000022151', 'PER-2026-11', '2026-11-30', 'gaji instrukur'),
('JRN-EXP-3004395289', 'PER-2026-11', '2026-11-30', 'Bayar Wifi'),
('JRN-EXP-3004403565', 'PER-2026-11', '2026-11-30', 'Bayar Wifi 2'),
('JRN-EXP-3004410727', 'PER-2026-11', '2026-11-30', 'gaji instrukur'),
('JRN-EXP-3004414496', 'PER-2026-11', '2026-11-30', 'gaji instrukur'),
('JRN-EXP-3005132061', 'PER-2026-11', '2026-11-30', 'Bayar listrik'),
('JRN-PAY-2923554880', 'PER-2026-11', '2026-11-30', 'Penerimaan pembayaran transaksi TRX-2923554880'),
('JRN-PAY-2923585027', 'PER-2026-11', '2026-11-30', 'Penerimaan pembayaran transaksi TRX-2923585027'),
('JRN-PAY-3000095179', 'PER-2026-11', '2026-11-30', 'Penerimaan pembayaran transaksi TRX-3000095179'),
('JRN-PAY-3004333151', 'PER-2026-11', '2026-11-30', 'Penerimaan pembayaran transaksi TRX-3004333151'),
('JRN-PAY-3005142982', 'PER-2026-11', '2026-11-30', 'Penerimaan pembayaran transaksi TRX-3005142982');

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_penutup`
--

CREATE TABLE `jurnal_penutup` (
  `ID_jurnal` varchar(20) NOT NULL,
  `Jenis_penutup` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_umum`
--

CREATE TABLE `jurnal_umum` (
  `ID_jurnal` varchar(20) NOT NULL,
  `ID_transaksi` varchar(20) DEFAULT NULL,
  `No_bukti` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jurnal_umum`
--

INSERT INTO `jurnal_umum` (`ID_jurnal`, `ID_transaksi`, `No_bukti`) VALUES
('JRN-EXP-3000022151', NULL, 'BKK-3000022151'),
('JRN-EXP-3004395289', NULL, 'BKK-3004395289'),
('JRN-EXP-3004403565', NULL, 'BKK-3004403565'),
('JRN-EXP-3004410727', NULL, 'BKK-3004410727'),
('JRN-EXP-3004414496', NULL, 'BKK-3004414496'),
('JRN-EXP-3005132061', NULL, 'BKK-3005132061'),
('JRN-PAY-2923554880', 'TRX-2923554880', 'BKM-PAY-2923554880'),
('JRN-PAY-2923585027', 'TRX-2923585027', 'BKM-PAY-2923585027'),
('JRN-PAY-3000095179', 'TRX-3000095179', 'BKM-PAY-3000095179'),
('JRN-PAY-3004333151', 'TRX-3004333151', 'BKM-PAY-3004333151'),
('JRN-PAY-3005142982', 'TRX-3005142982', 'BKM-PAY-3005142982');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `ID_kelas` varchar(15) NOT NULL,
  `Nama_Kelas` varchar(100) NOT NULL,
  `Kapasitas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`ID_kelas`, `Nama_Kelas`, `Kapasitas`) VALUES
('KLS-01', 'Morning HIIT Burn', 15),
('KLS-02', 'Powerlifting Basics', 10);

-- --------------------------------------------------------

--
-- Table structure for table `membership`
--

CREATE TABLE `membership` (
  `ID_membership` varchar(15) NOT NULL,
  `ID_anggota` varchar(15) NOT NULL,
  `ID_paket` varchar(15) NOT NULL,
  `Tgl_Mulai` date NOT NULL,
  `Status` enum('Aktif','Kadaluarsa') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `membership`
--

INSERT INTO `membership` (`ID_membership`, `ID_anggota`, `ID_paket`, `Tgl_Mulai`, `Status`) VALUES
('MBR-2923554880', 'ANG-002', 'PKT-02', '2026-11-30', 'Aktif'),
('MBR-3000095179', 'ANG-002', 'PKT-01', '2026-11-30', 'Aktif'),
('MBR-3005142982', 'ANG-001', 'PKT-01', '2026-11-30', 'Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `neraca_saldo`
--

CREATE TABLE `neraca_saldo` (
  `ID_neraca` varchar(25) NOT NULL,
  `ID_periode` varchar(15) NOT NULL,
  `Kode_akun` varchar(15) NOT NULL,
  `Saldo_debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Saldo_kredit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Tahap` enum('Sebelum Penyesuaian','Setelah Penyesuaian','Setelah Penutupan') NOT NULL DEFAULT 'Sebelum Penyesuaian'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `paket_membership`
--

CREATE TABLE `paket_membership` (
  `ID_paket` varchar(15) NOT NULL,
  `Nama_Paket` varchar(100) NOT NULL,
  `Durasi_Hari` int NOT NULL,
  `Harga` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `paket_membership`
--

INSERT INTO `paket_membership` (`ID_paket`, `Nama_Paket`, `Durasi_Hari`, `Harga`) VALUES
('PKT-004', 'Mingguan', 7, '100000.00'),
('PKT-01', 'Bulanan Reguler', 30, '350000.00'),
('PKT-02', 'Triwulan VIP + Kelas', 90, '950000.00'),
('PKT-03', 'Tahunan All-Access', 365, '3200000.00');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `ID_transaksi` varchar(20) NOT NULL,
  `Tgl_bayar` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Metode` enum('Tunai','Nontunai') NOT NULL,
  `Jumlah_bayar` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`ID_pembayaran`, `ID_transaksi`, `Tgl_bayar`, `Metode`, `Jumlah_bayar`) VALUES
('PAY-2923554880', 'TRX-2923554880', '2026-11-30 06:55:48', 'Nontunai', '950000.00'),
('PAY-2923585027', 'TRX-2923585027', '2026-11-30 06:58:50', 'Tunai', '450000.00'),
('PAY-3000095179', 'TRX-3000095179', '2026-11-30 07:09:51', 'Tunai', '350000.00'),
('PAY-3004333151', 'TRX-3004333151', '2026-11-30 11:33:31', 'Nontunai', '450000.00'),
('PAY-3005142982', 'TRX-3005142982', '2026-11-30 12:14:29', 'Tunai', '350000.00');

--
-- Triggers `pembayaran`
--
DELIMITER $$
CREATE TRIGGER `trg_auto_jurnal_pembayaran` AFTER INSERT ON `pembayaran` FOR EACH ROW BEGIN
    DECLARE v_periode VARCHAR(15);
    DECLARE v_jurnal_id VARCHAR(20);
    DECLARE v_akun_kas VARCHAR(15);
    DECLARE v_akun_pendapatan VARCHAR(15);
    DECLARE v_is_membership INT DEFAULT 0;

    SELECT ID_periode INTO v_periode FROM periode_akuntansi WHERE Status = 'Aktif' LIMIT 1;
    SET v_akun_kas = IF(NEW.Metode = 'Tunai', '101', '102');

    SELECT COUNT(*) INTO v_is_membership FROM transaksi WHERE ID_transaksi = NEW.ID_transaksi AND ID_membership IS NOT NULL;
    SET v_akun_pendapatan = IF(v_is_membership > 0, '401', '402');
    SET v_jurnal_id = CONCAT('JRN-', NEW.ID_pembayaran);

    INSERT INTO jurnal (ID_jurnal, ID_periode, Tanggal, Keterangan)
    VALUES (v_jurnal_id, v_periode, DATE(NEW.Tgl_bayar), CONCAT('Penerimaan pembayaran transaksi ', NEW.ID_transaksi));

    INSERT INTO jurnal_umum (ID_jurnal, ID_transaksi, No_bukti)
    VALUES (v_jurnal_id, NEW.ID_transaksi, CONCAT('BKM-', NEW.ID_pembayaran));

    INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
    VALUES (CONCAT('DJ-D-', NEW.ID_pembayaran), v_jurnal_id, v_akun_kas, NEW.Jumlah_bayar, 0.00);

    INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
    VALUES (CONCAT('DJ-K-', NEW.ID_pembayaran), v_jurnal_id, v_akun_pendapatan, 0.00, NEW.Jumlah_bayar);

    INSERT INTO buku_besar (ID_buku_besar, ID_detail_jurnal, Tgl_posting)
    VALUES (CONCAT('BB-D-', NEW.ID_pembayaran), CONCAT('DJ-D-', NEW.ID_pembayaran), NOW()),
           (CONCAT('BB-K-', NEW.ID_pembayaran), CONCAT('DJ-K-', NEW.ID_pembayaran), NOW());
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran_nontunai`
--

CREATE TABLE `pembayaran_nontunai` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `Nama_bank` varchar(50) NOT NULL,
  `No_referensi` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran_nontunai`
--

INSERT INTO `pembayaran_nontunai` (`ID_pembayaran`, `Nama_bank`, `No_referensi`) VALUES
('PAY-2923554880', 'dfxgdfgdgfdg', 'dfgdgfdg'),
('PAY-3004333151', 'pssdgs', 'xcvxcvxvc');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran_tunai`
--

CREATE TABLE `pembayaran_tunai` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `Uang_diterima` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran_tunai`
--

INSERT INTO `pembayaran_tunai` (`ID_pembayaran`, `Uang_diterima`) VALUES
('PAY-2923585027', '450000.00'),
('PAY-3000095179', '350000.00'),
('PAY-3005142982', '350000.00');

-- --------------------------------------------------------

--
-- Table structure for table `periode_akuntansi`
--

CREATE TABLE `periode_akuntansi` (
  `ID_periode` varchar(15) NOT NULL,
  `Nama_periode` varchar(100) NOT NULL,
  `Tgl_mulai` date NOT NULL,
  `Tgl_selesai` date NOT NULL,
  `Status` enum('Aktif','Ditutup') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `periode_akuntansi`
--

INSERT INTO `periode_akuntansi` (`ID_periode`, `Nama_periode`, `Tgl_mulai`, `Tgl_selesai`, `Status`) VALUES
('PER-2026-11', 'November 2026', '2026-11-01', '2026-11-30', 'Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `ID_produk` varchar(15) NOT NULL,
  `Nama_produk` varchar(100) NOT NULL,
  `Harga_jual` decimal(15,2) NOT NULL,
  `Stok` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`ID_produk`, `Nama_produk`, `Harga_jual`, `Stok`) VALUES
('PRD-01', 'Whey Protein Isolate 1kg', '450000.00', 23),
('PRD-02', 'BCAA Energy Drink', '35000.00', 60),
('PRD-03', 'Gym Gloves & Wrist Wrap', '120000.00', 15);

-- --------------------------------------------------------

--
-- Table structure for table `resepsionis`
--

CREATE TABLE `resepsionis` (
  `ID_staf` varchar(15) NOT NULL,
  `Shift` enum('pagi','siang','malam') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `resepsionis`
--

INSERT INTO `resepsionis` (`ID_staf`, `Shift`) VALUES
('STF-001', 'pagi'),
('STF-002', 'siang');

-- --------------------------------------------------------

--
-- Table structure for table `staf`
--

CREATE TABLE `staf` (
  `ID_staf` varchar(15) NOT NULL,
  `Nama` varchar(100) NOT NULL,
  `No_hp` varchar(20) NOT NULL,
  `Tgl_masuk` date NOT NULL,
  `Gaji_pokok` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `staf`
--

INSERT INTO `staf` (`ID_staf`, `Nama`, `No_hp`, `Tgl_masuk`, `Gaji_pokok`) VALUES
('STF-001', 'Adzka Pratama', '081234567801', '2025-01-10', '4500000.00'),
('STF-002', 'Gale Stiawan', '081234567802', '2025-03-15', '3800000.00'),
('STF-003', 'Angga Anggara', '081234567803', '2025-06-01', '4200000.00');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `ID_transaksi` varchar(20) NOT NULL,
  `ID_staf` varchar(15) NOT NULL,
  `ID_membership` varchar(15) DEFAULT NULL,
  `Tgl_transaksi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`ID_transaksi`, `ID_staf`, `ID_membership`, `Tgl_transaksi`) VALUES
('TRX-2923554880', 'STF-001', 'MBR-2923554880', '2026-11-30 06:55:48'),
('TRX-2923585027', 'STF-001', NULL, '2026-11-30 06:58:50'),
('TRX-3000095179', 'STF-001', 'MBR-3000095179', '2026-11-30 07:09:51'),
('TRX-3004333151', 'STF-001', NULL, '2026-11-30 11:33:31'),
('TRX-3005142982', 'STF-001', 'MBR-3005142982', '2026-11-30 12:14:29');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_buku_besar`
-- (See below for the actual view)
--
CREATE TABLE `v_buku_besar` (
`ID_buku_besar` varchar(25)
,`ID_periode` varchar(15)
,`Tanggal` date
,`ID_jurnal` varchar(20)
,`No_bukti` varchar(50)
,`kode_akun` varchar(15)
,`nama_akun` varchar(100)
,`tipe_akun` enum('Aset','Kewajiban','Ekuitas','Pendapatan','Beban')
,`Keterangan` text
,`Debit` decimal(15,2)
,`Kredit` decimal(15,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_neraca_saldo`
-- (See below for the actual view)
--
CREATE TABLE `v_neraca_saldo` (
`ID_periode` varchar(15)
,`kode_akun` varchar(15)
,`nama_akun` varchar(100)
,`tipe_akun` enum('Aset','Kewajiban','Ekuitas','Pendapatan','Beban')
,`Total_Debit` decimal(37,2)
,`Total_Kredit` decimal(37,2)
,`Saldo_Debit` decimal(38,2)
,`Saldo_Kredit` decimal(38,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_buku_besar`
--
DROP TABLE IF EXISTS `v_buku_besar`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_buku_besar`  AS SELECT `bb`.`ID_buku_besar` AS `ID_buku_besar`, `j`.`ID_periode` AS `ID_periode`, `j`.`Tanggal` AS `Tanggal`, `j`.`ID_jurnal` AS `ID_jurnal`, `ju`.`No_bukti` AS `No_bukti`, `a`.`kode_akun` AS `kode_akun`, `a`.`nama_akun` AS `nama_akun`, `a`.`tipe_akun` AS `tipe_akun`, `j`.`Keterangan` AS `Keterangan`, `dj`.`Debit` AS `Debit`, `dj`.`Kredit` AS `Kredit` FROM ((((`buku_besar` `bb` join `detail_jurnal` `dj` on((`bb`.`ID_detail_jurnal` = `dj`.`ID_detail_jurnal`))) join `jurnal` `j` on((`dj`.`ID_jurnal` = `j`.`ID_jurnal`))) left join `jurnal_umum` `ju` on((`j`.`ID_jurnal` = `ju`.`ID_jurnal`))) join `akun` `a` on((`dj`.`Kode_akun` = `a`.`kode_akun`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_neraca_saldo`
--
DROP TABLE IF EXISTS `v_neraca_saldo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_neraca_saldo`  AS SELECT `j`.`ID_periode` AS `ID_periode`, `a`.`kode_akun` AS `kode_akun`, `a`.`nama_akun` AS `nama_akun`, `a`.`tipe_akun` AS `tipe_akun`, sum(`dj`.`Debit`) AS `Total_Debit`, sum(`dj`.`Kredit`) AS `Total_Kredit`, (case when (sum(`dj`.`Debit`) > sum(`dj`.`Kredit`)) then (sum(`dj`.`Debit`) - sum(`dj`.`Kredit`)) else 0 end) AS `Saldo_Debit`, (case when (sum(`dj`.`Kredit`) > sum(`dj`.`Debit`)) then (sum(`dj`.`Kredit`) - sum(`dj`.`Debit`)) else 0 end) AS `Saldo_Kredit` FROM ((`akun` `a` left join `detail_jurnal` `dj` on((`a`.`kode_akun` = `dj`.`Kode_akun`))) left join `jurnal` `j` on((`dj`.`ID_jurnal` = `j`.`ID_jurnal`))) GROUP BY `j`.`ID_periode`, `a`.`kode_akun`, `a`.`nama_akun`, `a`.`tipe_akun``tipe_akun`  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`kode_akun`);

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`ID_anggota`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `booking_kelas`
--
ALTER TABLE `booking_kelas`
  ADD PRIMARY KEY (`ID_booking`),
  ADD KEY `ID_anggota` (`ID_anggota`),
  ADD KEY `ID_Jadwal` (`ID_Jadwal`);

--
-- Indexes for table `buku_besar`
--
ALTER TABLE `buku_besar`
  ADD PRIMARY KEY (`ID_buku_besar`),
  ADD KEY `ID_detail_jurnal` (`ID_detail_jurnal`);

--
-- Indexes for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD PRIMARY KEY (`ID_detail_jurnal`),
  ADD KEY `Kode_akun` (`Kode_akun`),
  ADD KEY `ID_jurnal` (`ID_jurnal`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`ID_detail`),
  ADD KEY `ID_transaksi` (`ID_transaksi`),
  ADD KEY `ID_produk` (`ID_produk`);

--
-- Indexes for table `instruktur`
--
ALTER TABLE `instruktur`
  ADD PRIMARY KEY (`ID_staf`);

--
-- Indexes for table `jadwal_kelas`
--
ALTER TABLE `jadwal_kelas`
  ADD PRIMARY KEY (`ID_Jadwal`),
  ADD KEY `ID_kelas` (`ID_kelas`),
  ADD KEY `ID_staf` (`ID_staf`);

--
-- Indexes for table `jurnal`
--
ALTER TABLE `jurnal`
  ADD PRIMARY KEY (`ID_jurnal`),
  ADD KEY `ID_periode` (`ID_periode`);

--
-- Indexes for table `jurnal_penutup`
--
ALTER TABLE `jurnal_penutup`
  ADD PRIMARY KEY (`ID_jurnal`);

--
-- Indexes for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD PRIMARY KEY (`ID_jurnal`),
  ADD KEY `ID_transaksi` (`ID_transaksi`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`ID_kelas`);

--
-- Indexes for table `membership`
--
ALTER TABLE `membership`
  ADD PRIMARY KEY (`ID_membership`),
  ADD KEY `ID_anggota` (`ID_anggota`),
  ADD KEY `ID_paket` (`ID_paket`);

--
-- Indexes for table `neraca_saldo`
--
ALTER TABLE `neraca_saldo`
  ADD PRIMARY KEY (`ID_neraca`),
  ADD KEY `Kode_akun` (`Kode_akun`),
  ADD KEY `ID_periode` (`ID_periode`);

--
-- Indexes for table `paket_membership`
--
ALTER TABLE `paket_membership`
  ADD PRIMARY KEY (`ID_paket`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`ID_pembayaran`),
  ADD KEY `ID_transaksi` (`ID_transaksi`);

--
-- Indexes for table `pembayaran_nontunai`
--
ALTER TABLE `pembayaran_nontunai`
  ADD PRIMARY KEY (`ID_pembayaran`);

--
-- Indexes for table `pembayaran_tunai`
--
ALTER TABLE `pembayaran_tunai`
  ADD PRIMARY KEY (`ID_pembayaran`);

--
-- Indexes for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD PRIMARY KEY (`ID_periode`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`ID_produk`);

--
-- Indexes for table `resepsionis`
--
ALTER TABLE `resepsionis`
  ADD PRIMARY KEY (`ID_staf`);

--
-- Indexes for table `staf`
--
ALTER TABLE `staf`
  ADD PRIMARY KEY (`ID_staf`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`ID_transaksi`),
  ADD KEY `ID_staf` (`ID_staf`),
  ADD KEY `ID_membership` (`ID_membership`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking_kelas`
--
ALTER TABLE `booking_kelas`
  ADD CONSTRAINT `fk_booking_anggota` FOREIGN KEY (`ID_anggota`) REFERENCES `anggota` (`ID_anggota`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_jadwal` FOREIGN KEY (`ID_Jadwal`) REFERENCES `jadwal_kelas` (`ID_Jadwal`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `buku_besar`
--
ALTER TABLE `buku_besar`
  ADD CONSTRAINT `fk_bb_detail_jurnal` FOREIGN KEY (`ID_detail_jurnal`) REFERENCES `detail_jurnal` (`ID_detail_jurnal`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD CONSTRAINT `fk_dj_akun` FOREIGN KEY (`Kode_akun`) REFERENCES `akun` (`kode_akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dj_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_produk` FOREIGN KEY (`ID_produk`) REFERENCES `produk` (`ID_produk`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `instruktur`
--
ALTER TABLE `instruktur`
  ADD CONSTRAINT `fk_instruktur_staf` FOREIGN KEY (`ID_staf`) REFERENCES `staf` (`ID_staf`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `jadwal_kelas`
--
ALTER TABLE `jadwal_kelas`
  ADD CONSTRAINT `fk_jadwal_instruktur` FOREIGN KEY (`ID_staf`) REFERENCES `instruktur` (`ID_staf`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jadwal_kelas` FOREIGN KEY (`ID_kelas`) REFERENCES `kelas` (`ID_kelas`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `jurnal`
--
ALTER TABLE `jurnal`
  ADD CONSTRAINT `fk_jurnal_periode` FOREIGN KEY (`ID_periode`) REFERENCES `periode_akuntansi` (`ID_periode`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `jurnal_penutup`
--
ALTER TABLE `jurnal_penutup`
  ADD CONSTRAINT `fk_jp_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD CONSTRAINT `fk_ju_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ju_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `membership`
--
ALTER TABLE `membership`
  ADD CONSTRAINT `fk_membership_anggota` FOREIGN KEY (`ID_anggota`) REFERENCES `anggota` (`ID_anggota`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_membership_paket` FOREIGN KEY (`ID_paket`) REFERENCES `paket_membership` (`ID_paket`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `neraca_saldo`
--
ALTER TABLE `neraca_saldo`
  ADD CONSTRAINT `fk_ns_akun` FOREIGN KEY (`Kode_akun`) REFERENCES `akun` (`kode_akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ns_periode` FOREIGN KEY (`ID_periode`) REFERENCES `periode_akuntansi` (`ID_periode`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran_nontunai`
--
ALTER TABLE `pembayaran_nontunai`
  ADD CONSTRAINT `fk_nontunai_pembayaran` FOREIGN KEY (`ID_pembayaran`) REFERENCES `pembayaran` (`ID_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran_tunai`
--
ALTER TABLE `pembayaran_tunai`
  ADD CONSTRAINT `fk_tunai_pembayaran` FOREIGN KEY (`ID_pembayaran`) REFERENCES `pembayaran` (`ID_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `resepsionis`
--
ALTER TABLE `resepsionis`
  ADD CONSTRAINT `fk_resepsionis_staf` FOREIGN KEY (`ID_staf`) REFERENCES `staf` (`ID_staf`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_membership` FOREIGN KEY (`ID_membership`) REFERENCES `membership` (`ID_membership`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_resepsionis` FOREIGN KEY (`ID_staf`) REFERENCES `resepsionis` (`ID_staf`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
