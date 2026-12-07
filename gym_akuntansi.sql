-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: gym_akuntansi
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `akun`
--

DROP TABLE IF EXISTS `akun`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `akun` (
  `kode_akun` varchar(15) NOT NULL,
  `nama_akun` varchar(100) NOT NULL,
  `tipe_akun` enum('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') NOT NULL,
  PRIMARY KEY (`kode_akun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `akun`
--

LOCK TABLES `akun` WRITE;
/*!40000 ALTER TABLE `akun` DISABLE KEYS */;
INSERT INTO `akun` VALUES ('101','Kas Tunai','Aset'),('102','Kas Bank / QRIS','Aset'),('103','Persediaan Suplemen','Aset'),('201','Utang Usaha','Kewajiban'),('301','Modal Pemilik Studio','Ekuitas'),('401','Pendapatan Paket Membership','Pendapatan'),('402','Pendapatan Penjualan Produk','Pendapatan'),('501','Beban Gaji & Operasional','Beban');
/*!40000 ALTER TABLE `akun` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `anggota`
--

DROP TABLE IF EXISTS `anggota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `anggota` (
  `ID_anggota` varchar(15) NOT NULL,
  `Nama` varchar(100) NOT NULL,
  `No_hp` varchar(20) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Tgl_daftar` date NOT NULL,
  PRIMARY KEY (`ID_anggota`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anggota`
--

LOCK TABLES `anggota` WRITE;
/*!40000 ALTER TABLE `anggota` DISABLE KEYS */;
INSERT INTO `anggota` VALUES ('ANG-001','Nisa Agustin','085611223344','nisa.sakti@email.com','2026-11-01'),('ANG-002','Tuska Pratama','085699887766','tuska.k@email.com','2026-11-05'),('ANG-003','Disti nur','081234141234234','distii@gmail.comm','2026-11-30'),('ANG-004','Tareq','0832525235','thareq@gmail.com','2026-11-30');
/*!40000 ALTER TABLE `anggota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_kelas`
--

DROP TABLE IF EXISTS `booking_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_kelas` (
  `ID_booking` varchar(15) NOT NULL,
  `ID_anggota` varchar(15) NOT NULL,
  `ID_Jadwal` varchar(15) NOT NULL,
  `Status_hadir` enum('Terdaftar','Hadir','Batal') NOT NULL DEFAULT 'Terdaftar',
  PRIMARY KEY (`ID_booking`),
  KEY `ID_anggota` (`ID_anggota`),
  KEY `ID_Jadwal` (`ID_Jadwal`),
  CONSTRAINT `fk_booking_anggota` FOREIGN KEY (`ID_anggota`) REFERENCES `anggota` (`ID_anggota`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_jadwal` FOREIGN KEY (`ID_Jadwal`) REFERENCES `jadwal_kelas` (`ID_Jadwal`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_kelas`
--

LOCK TABLES `booking_kelas` WRITE;
/*!40000 ALTER TABLE `booking_kelas` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buku_besar`
--

DROP TABLE IF EXISTS `buku_besar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buku_besar` (
  `ID_buku_besar` varchar(25) NOT NULL,
  `ID_detail_jurnal` varchar(25) NOT NULL,
  `Tgl_posting` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_buku_besar`),
  KEY `ID_detail_jurnal` (`ID_detail_jurnal`),
  CONSTRAINT `fk_bb_detail_jurnal` FOREIGN KEY (`ID_detail_jurnal`) REFERENCES `detail_jurnal` (`ID_detail_jurnal`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buku_besar`
--

LOCK TABLES `buku_besar` WRITE;
/*!40000 ALTER TABLE `buku_besar` DISABLE KEYS */;
INSERT INTO `buku_besar` VALUES ('BB-D-3000022151','DJ-D-3000022151','2026-11-30 07:02:21'),('BB-D-3004395289','DJ-D-3004395289','2026-11-30 11:39:52'),('BB-D-3004403565','DJ-D-3004403565','2026-11-30 11:40:35'),('BB-D-3004410727','DJ-D-3004410727','2026-11-30 11:41:07'),('BB-D-3004414496','DJ-D-3004414496','2026-11-30 11:41:44'),('BB-D-3005132061','DJ-D-3005132061','2026-11-30 12:13:20'),('BB-D-PAY-2923554880','DJ-D-PAY-2923554880','2026-11-30 06:55:48'),('BB-D-PAY-2923585027','DJ-D-PAY-2923585027','2026-11-30 06:58:50'),('BB-D-PAY-3000095179','DJ-D-PAY-3000095179','2026-11-30 07:09:51'),('BB-D-PAY-3004333151','DJ-D-PAY-3004333151','2026-11-30 11:33:31'),('BB-D-PAY-3005142982','DJ-D-PAY-3005142982','2026-11-30 12:14:29'),('BB-K-3000022151','DJ-K-3000022151','2026-11-30 07:02:21'),('BB-K-3004395289','DJ-K-3004395289','2026-11-30 11:39:52'),('BB-K-3004403565','DJ-K-3004403565','2026-11-30 11:40:35'),('BB-K-3004410727','DJ-K-3004410727','2026-11-30 11:41:07'),('BB-K-3004414496','DJ-K-3004414496','2026-11-30 11:41:44'),('BB-K-3005132061','DJ-K-3005132061','2026-11-30 12:13:20'),('BB-K-PAY-2923554880','DJ-K-PAY-2923554880','2026-11-30 06:55:48'),('BB-K-PAY-2923585027','DJ-K-PAY-2923585027','2026-11-30 06:58:50'),('BB-K-PAY-3000095179','DJ-K-PAY-3000095179','2026-11-30 07:09:51'),('BB-K-PAY-3004333151','DJ-K-PAY-3004333151','2026-11-30 11:33:31'),('BB-K-PAY-3005142982','DJ-K-PAY-3005142982','2026-11-30 12:14:29');
/*!40000 ALTER TABLE `buku_besar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_jurnal`
--

DROP TABLE IF EXISTS `detail_jurnal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_jurnal` (
  `ID_detail_jurnal` varchar(25) NOT NULL,
  `ID_jurnal` varchar(25) NOT NULL,
  `Kode_akun` varchar(15) NOT NULL,
  `Debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Kredit` decimal(15,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`ID_detail_jurnal`),
  KEY `Kode_akun` (`Kode_akun`),
  KEY `ID_jurnal` (`ID_jurnal`),
  CONSTRAINT `fk_dj_akun` FOREIGN KEY (`Kode_akun`) REFERENCES `akun` (`kode_akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dj_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_jurnal`
--

LOCK TABLES `detail_jurnal` WRITE;
/*!40000 ALTER TABLE `detail_jurnal` DISABLE KEYS */;
INSERT INTO `detail_jurnal` VALUES ('DJ-D-3000022151','JRN-EXP-3000022151','501',300000.00,0.00),('DJ-D-3004395289','JRN-EXP-3004395289','501',50000.00,0.00),('DJ-D-3004403565','JRN-EXP-3004403565','501',50000.00,0.00),('DJ-D-3004410727','JRN-EXP-3004410727','501',200000.00,0.00),('DJ-D-3004414496','JRN-EXP-3004414496','501',300000.00,0.00),('DJ-D-3005132061','JRN-EXP-3005132061','501',100000.00,0.00),('DJ-D-PAY-2923554880','JRN-PAY-2923554880','102',950000.00,0.00),('DJ-D-PAY-2923585027','JRN-PAY-2923585027','101',450000.00,0.00),('DJ-D-PAY-3000095179','JRN-PAY-3000095179','101',350000.00,0.00),('DJ-D-PAY-3004333151','JRN-PAY-3004333151','102',450000.00,0.00),('DJ-D-PAY-3005142982','JRN-PAY-3005142982','101',350000.00,0.00),('DJ-K-3000022151','JRN-EXP-3000022151','101',0.00,300000.00),('DJ-K-3004395289','JRN-EXP-3004395289','101',0.00,50000.00),('DJ-K-3004403565','JRN-EXP-3004403565','101',0.00,50000.00),('DJ-K-3004410727','JRN-EXP-3004410727','101',0.00,200000.00),('DJ-K-3004414496','JRN-EXP-3004414496','101',0.00,300000.00),('DJ-K-3005132061','JRN-EXP-3005132061','101',0.00,100000.00),('DJ-K-PAY-2923554880','JRN-PAY-2923554880','401',0.00,950000.00),('DJ-K-PAY-2923585027','JRN-PAY-2923585027','402',0.00,450000.00),('DJ-K-PAY-3000095179','JRN-PAY-3000095179','401',0.00,350000.00),('DJ-K-PAY-3004333151','JRN-PAY-3004333151','402',0.00,450000.00),('DJ-K-PAY-3005142982','JRN-PAY-3005142982','401',0.00,350000.00);
/*!40000 ALTER TABLE `detail_jurnal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_transaksi`
--

DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transaksi` (
  `ID_detail` varchar(20) NOT NULL,
  `ID_transaksi` varchar(20) NOT NULL,
  `ID_produk` varchar(15) NOT NULL,
  `Jumlah` int NOT NULL,
  `Harga_satuan` decimal(15,2) NOT NULL,
  PRIMARY KEY (`ID_detail`),
  KEY `ID_transaksi` (`ID_transaksi`),
  KEY `ID_produk` (`ID_produk`),
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`ID_produk`) REFERENCES `produk` (`ID_produk`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transaksi`
--

LOCK TABLES `detail_transaksi` WRITE;
/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` VALUES ('DTL-2923585027','TRX-2923585027','PRD-01',1,450000.00),('DTL-3004333151','TRX-3004333151','PRD-01',1,450000.00);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_potong_stok` AFTER INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    IF NEW.Jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah pembelian produk harus lebih dari 0.';
    END IF;
    UPDATE produk SET Stok = Stok - NEW.Jumlah WHERE ID_produk = NEW.ID_produk;
    IF (SELECT Stok FROM produk WHERE ID_produk = NEW.ID_produk) < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok produk tidak mencukupi.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `instruktur`
--

DROP TABLE IF EXISTS `instruktur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `instruktur` (
  `ID_staf` varchar(15) NOT NULL,
  `Spesialisasi` varchar(100) NOT NULL,
  `Tarif_persesi` int NOT NULL,
  PRIMARY KEY (`ID_staf`),
  CONSTRAINT `fk_instruktur_staf` FOREIGN KEY (`ID_staf`) REFERENCES `staf` (`ID_staf`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `instruktur`
--

LOCK TABLES `instruktur` WRITE;
/*!40000 ALTER TABLE `instruktur` DISABLE KEYS */;
INSERT INTO `instruktur` VALUES ('STF-003','HIIT & Strength',150000);
/*!40000 ALTER TABLE `instruktur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal_kelas`
--

DROP TABLE IF EXISTS `jadwal_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jadwal_kelas` (
  `ID_Jadwal` varchar(15) NOT NULL,
  `ID_kelas` varchar(15) NOT NULL,
  `ID_staf` varchar(15) NOT NULL,
  `Tanggal` date NOT NULL,
  `Jam_mulai` time NOT NULL,
  `Ruangan` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_Jadwal`),
  KEY `ID_kelas` (`ID_kelas`),
  KEY `ID_staf` (`ID_staf`),
  CONSTRAINT `fk_jadwal_instruktur` FOREIGN KEY (`ID_staf`) REFERENCES `instruktur` (`ID_staf`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jadwal_kelas` FOREIGN KEY (`ID_kelas`) REFERENCES `kelas` (`ID_kelas`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_kelas`
--

LOCK TABLES `jadwal_kelas` WRITE;
/*!40000 ALTER TABLE `jadwal_kelas` DISABLE KEYS */;
INSERT INTO `jadwal_kelas` VALUES ('JDW-001','KLS-01','STF-003','2026-11-30','08:00:00','Studio Utama Lt. 1');
/*!40000 ALTER TABLE `jadwal_kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jurnal`
--

DROP TABLE IF EXISTS `jurnal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jurnal` (
  `ID_jurnal` varchar(25) NOT NULL,
  `ID_periode` varchar(15) NOT NULL,
  `Tanggal` date NOT NULL,
  `Keterangan` text NOT NULL,
  PRIMARY KEY (`ID_jurnal`),
  KEY `ID_periode` (`ID_periode`),
  CONSTRAINT `fk_jurnal_periode` FOREIGN KEY (`ID_periode`) REFERENCES `periode_akuntansi` (`ID_periode`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jurnal`
--

LOCK TABLES `jurnal` WRITE;
/*!40000 ALTER TABLE `jurnal` DISABLE KEYS */;
INSERT INTO `jurnal` VALUES ('JRN-EXP-3000022151','PER-2026-11','2026-11-30','gaji instrukur'),('JRN-EXP-3004395289','PER-2026-11','2026-11-30','Bayar Wifi'),('JRN-EXP-3004403565','PER-2026-11','2026-11-30','Bayar Wifi 2'),('JRN-EXP-3004410727','PER-2026-11','2026-11-30','gaji instrukur'),('JRN-EXP-3004414496','PER-2026-11','2026-11-30','gaji instrukur'),('JRN-EXP-3005132061','PER-2026-11','2026-11-30','Bayar listrik'),('JRN-PAY-2923554880','PER-2026-11','2026-11-30','Penerimaan pembayaran transaksi TRX-2923554880'),('JRN-PAY-2923585027','PER-2026-11','2026-11-30','Penerimaan pembayaran transaksi TRX-2923585027'),('JRN-PAY-3000095179','PER-2026-11','2026-11-30','Penerimaan pembayaran transaksi TRX-3000095179'),('JRN-PAY-3004333151','PER-2026-11','2026-11-30','Penerimaan pembayaran transaksi TRX-3004333151'),('JRN-PAY-3005142982','PER-2026-11','2026-11-30','Penerimaan pembayaran transaksi TRX-3005142982');
/*!40000 ALTER TABLE `jurnal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jurnal_penutup`
--

DROP TABLE IF EXISTS `jurnal_penutup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jurnal_penutup` (
  `ID_jurnal` varchar(25) NOT NULL,
  `Jenis_penutup` varchar(100) NOT NULL,
  PRIMARY KEY (`ID_jurnal`),
  CONSTRAINT `fk_jp_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jurnal_penutup`
--

LOCK TABLES `jurnal_penutup` WRITE;
/*!40000 ALTER TABLE `jurnal_penutup` DISABLE KEYS */;
/*!40000 ALTER TABLE `jurnal_penutup` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jurnal_umum`
--

DROP TABLE IF EXISTS `jurnal_umum`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jurnal_umum` (
  `ID_jurnal` varchar(25) NOT NULL,
  `ID_transaksi` varchar(20) DEFAULT NULL,
  `No_bukti` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_jurnal`),
  KEY `ID_transaksi` (`ID_transaksi`),
  CONSTRAINT `fk_ju_jurnal` FOREIGN KEY (`ID_jurnal`) REFERENCES `jurnal` (`ID_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ju_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jurnal_umum`
--

LOCK TABLES `jurnal_umum` WRITE;
/*!40000 ALTER TABLE `jurnal_umum` DISABLE KEYS */;
INSERT INTO `jurnal_umum` VALUES ('JRN-EXP-3000022151',NULL,'BKK-3000022151'),('JRN-EXP-3004395289',NULL,'BKK-3004395289'),('JRN-EXP-3004403565',NULL,'BKK-3004403565'),('JRN-EXP-3004410727',NULL,'BKK-3004410727'),('JRN-EXP-3004414496',NULL,'BKK-3004414496'),('JRN-EXP-3005132061',NULL,'BKK-3005132061'),('JRN-PAY-2923554880','TRX-2923554880','BKM-PAY-2923554880'),('JRN-PAY-2923585027','TRX-2923585027','BKM-PAY-2923585027'),('JRN-PAY-3000095179','TRX-3000095179','BKM-PAY-3000095179'),('JRN-PAY-3004333151','TRX-3004333151','BKM-PAY-3004333151'),('JRN-PAY-3005142982','TRX-3005142982','BKM-PAY-3005142982');
/*!40000 ALTER TABLE `jurnal_umum` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas`
--

DROP TABLE IF EXISTS `kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas` (
  `ID_kelas` varchar(15) NOT NULL,
  `Nama_Kelas` varchar(100) NOT NULL,
  `Kapasitas` int NOT NULL,
  PRIMARY KEY (`ID_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas`
--

LOCK TABLES `kelas` WRITE;
/*!40000 ALTER TABLE `kelas` DISABLE KEYS */;
INSERT INTO `kelas` VALUES ('KLS-01','Morning HIIT Burn',15),('KLS-02','Powerlifting Basics',10);
/*!40000 ALTER TABLE `kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `membership`
--

DROP TABLE IF EXISTS `membership`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `membership` (
  `ID_membership` varchar(15) NOT NULL,
  `ID_anggota` varchar(15) NOT NULL,
  `ID_paket` varchar(15) NOT NULL,
  `Tgl_Mulai` date NOT NULL,
  `Status` enum('Aktif','Kadaluarsa') NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`ID_membership`),
  KEY `ID_anggota` (`ID_anggota`),
  KEY `ID_paket` (`ID_paket`),
  CONSTRAINT `fk_membership_anggota` FOREIGN KEY (`ID_anggota`) REFERENCES `anggota` (`ID_anggota`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_membership_paket` FOREIGN KEY (`ID_paket`) REFERENCES `paket_membership` (`ID_paket`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `membership`
--

LOCK TABLES `membership` WRITE;
/*!40000 ALTER TABLE `membership` DISABLE KEYS */;
INSERT INTO `membership` VALUES ('MBR-2923554880','ANG-002','PKT-02','2026-11-30','Aktif'),('MBR-3000095179','ANG-002','PKT-01','2026-11-30','Aktif'),('MBR-3005142982','ANG-001','PKT-01','2026-11-30','Aktif');
/*!40000 ALTER TABLE `membership` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `neraca_saldo`
--

DROP TABLE IF EXISTS `neraca_saldo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `neraca_saldo` (
  `ID_neraca` varchar(25) NOT NULL,
  `ID_periode` varchar(15) NOT NULL,
  `Kode_akun` varchar(15) NOT NULL,
  `Saldo_debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Saldo_kredit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Tahap` enum('Sebelum Penyesuaian','Setelah Penyesuaian','Setelah Penutupan') NOT NULL DEFAULT 'Sebelum Penyesuaian',
  PRIMARY KEY (`ID_neraca`),
  KEY `Kode_akun` (`Kode_akun`),
  KEY `ID_periode` (`ID_periode`),
  CONSTRAINT `fk_ns_akun` FOREIGN KEY (`Kode_akun`) REFERENCES `akun` (`kode_akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ns_periode` FOREIGN KEY (`ID_periode`) REFERENCES `periode_akuntansi` (`ID_periode`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `neraca_saldo`
--

LOCK TABLES `neraca_saldo` WRITE;
/*!40000 ALTER TABLE `neraca_saldo` DISABLE KEYS */;
/*!40000 ALTER TABLE `neraca_saldo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paket_membership`
--

DROP TABLE IF EXISTS `paket_membership`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paket_membership` (
  `ID_paket` varchar(15) NOT NULL,
  `Nama_Paket` varchar(100) NOT NULL,
  `Durasi_Hari` int NOT NULL,
  `Harga` decimal(15,2) NOT NULL,
  PRIMARY KEY (`ID_paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paket_membership`
--

LOCK TABLES `paket_membership` WRITE;
/*!40000 ALTER TABLE `paket_membership` DISABLE KEYS */;
INSERT INTO `paket_membership` VALUES ('PKT-004','Mingguan',7,100000.00),('PKT-01','Bulanan Reguler',30,350000.00),('PKT-02','Triwulan VIP + Kelas',90,950000.00),('PKT-03','Tahunan All-Access',365,3200000.00);
/*!40000 ALTER TABLE `paket_membership` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembayaran`
--

DROP TABLE IF EXISTS `pembayaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `ID_transaksi` varchar(20) NOT NULL,
  `Tgl_bayar` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Metode` enum('Tunai','Nontunai') NOT NULL,
  `Jumlah_bayar` decimal(15,2) NOT NULL,
  PRIMARY KEY (`ID_pembayaran`),
  KEY `ID_transaksi` (`ID_transaksi`),
  CONSTRAINT `fk_pembayaran_transaksi` FOREIGN KEY (`ID_transaksi`) REFERENCES `transaksi` (`ID_transaksi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran`
--

LOCK TABLES `pembayaran` WRITE;
/*!40000 ALTER TABLE `pembayaran` DISABLE KEYS */;
INSERT INTO `pembayaran` VALUES ('PAY-2923554880','TRX-2923554880','2026-11-30 06:55:48','Nontunai',950000.00),('PAY-2923585027','TRX-2923585027','2026-11-30 06:58:50','Tunai',450000.00),('PAY-3000095179','TRX-3000095179','2026-11-30 07:09:51','Tunai',350000.00),('PAY-3004333151','TRX-3004333151','2026-11-30 11:33:31','Nontunai',450000.00),('PAY-3005142982','TRX-3005142982','2026-11-30 12:14:29','Tunai',350000.00);
/*!40000 ALTER TABLE `pembayaran` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_auto_jurnal_pembayaran` AFTER INSERT ON `pembayaran` FOR EACH ROW BEGIN
    DECLARE v_periode VARCHAR(15);
    DECLARE v_jurnal_id VARCHAR(20);
    DECLARE v_akun_kas VARCHAR(15);
    DECLARE v_akun_pendapatan VARCHAR(15);
    DECLARE v_is_membership INT DEFAULT 0;

    SELECT ID_periode INTO v_periode FROM periode_akuntansi WHERE Status = 'Aktif' ORDER BY Tgl_mulai DESC LIMIT 1;
    IF v_periode IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tidak ada periode akuntansi Aktif. Buka periode baru terlebih dahulu.';
    END IF;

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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `pembayaran_nontunai`
--

DROP TABLE IF EXISTS `pembayaran_nontunai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran_nontunai` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `Nama_bank` varchar(50) NOT NULL,
  `No_referensi` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_pembayaran`),
  CONSTRAINT `fk_nontunai_pembayaran` FOREIGN KEY (`ID_pembayaran`) REFERENCES `pembayaran` (`ID_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran_nontunai`
--

LOCK TABLES `pembayaran_nontunai` WRITE;
/*!40000 ALTER TABLE `pembayaran_nontunai` DISABLE KEYS */;
INSERT INTO `pembayaran_nontunai` VALUES ('PAY-2923554880','dfxgdfgdgfdg','dfgdgfdg'),('PAY-3004333151','pssdgs','xcvxcvxvc');
/*!40000 ALTER TABLE `pembayaran_nontunai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembayaran_tunai`
--

DROP TABLE IF EXISTS `pembayaran_tunai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran_tunai` (
  `ID_pembayaran` varchar(20) NOT NULL,
  `Uang_diterima` decimal(15,2) NOT NULL,
  PRIMARY KEY (`ID_pembayaran`),
  CONSTRAINT `fk_tunai_pembayaran` FOREIGN KEY (`ID_pembayaran`) REFERENCES `pembayaran` (`ID_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran_tunai`
--

LOCK TABLES `pembayaran_tunai` WRITE;
/*!40000 ALTER TABLE `pembayaran_tunai` DISABLE KEYS */;
INSERT INTO `pembayaran_tunai` VALUES ('PAY-2923585027',450000.00),('PAY-3000095179',350000.00),('PAY-3005142982',350000.00);
/*!40000 ALTER TABLE `pembayaran_tunai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `periode_akuntansi`
--

DROP TABLE IF EXISTS `periode_akuntansi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `periode_akuntansi` (
  `ID_periode` varchar(15) NOT NULL,
  `Nama_periode` varchar(100) NOT NULL,
  `Tgl_mulai` date NOT NULL,
  `Tgl_selesai` date NOT NULL,
  `Status` enum('Aktif','Ditutup') NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`ID_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `periode_akuntansi`
--

LOCK TABLES `periode_akuntansi` WRITE;
/*!40000 ALTER TABLE `periode_akuntansi` DISABLE KEYS */;
INSERT INTO `periode_akuntansi` VALUES ('PER-2026-11','November 2026','2026-11-01','2026-11-30','Aktif');
/*!40000 ALTER TABLE `periode_akuntansi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produk`
--

DROP TABLE IF EXISTS `produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk` (
  `ID_produk` varchar(15) NOT NULL,
  `Nama_produk` varchar(100) NOT NULL,
  `Harga_jual` decimal(15,2) NOT NULL,
  `Stok` int NOT NULL,
  PRIMARY KEY (`ID_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk`
--

LOCK TABLES `produk` WRITE;
/*!40000 ALTER TABLE `produk` DISABLE KEYS */;
INSERT INTO `produk` VALUES ('PRD-01','Whey Protein Isolate 1kg',450000.00,23),('PRD-02','BCAA Energy Drink',35000.00,60),('PRD-03','Gym Gloves & Wrist Wrap',120000.00,15);
/*!40000 ALTER TABLE `produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resepsionis`
--

DROP TABLE IF EXISTS `resepsionis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resepsionis` (
  `ID_staf` varchar(15) NOT NULL,
  `Shift` enum('pagi','siang','malam') NOT NULL,
  PRIMARY KEY (`ID_staf`),
  CONSTRAINT `fk_resepsionis_staf` FOREIGN KEY (`ID_staf`) REFERENCES `staf` (`ID_staf`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resepsionis`
--

LOCK TABLES `resepsionis` WRITE;
/*!40000 ALTER TABLE `resepsionis` DISABLE KEYS */;
INSERT INTO `resepsionis` VALUES ('STF-001','pagi'),('STF-002','siang');
/*!40000 ALTER TABLE `resepsionis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staf`
--

DROP TABLE IF EXISTS `staf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staf` (
  `ID_staf` varchar(15) NOT NULL,
  `Nama` varchar(100) NOT NULL,
  `No_hp` varchar(20) NOT NULL,
  `Tgl_masuk` date NOT NULL,
  `Gaji_pokok` decimal(15,2) NOT NULL,
  PRIMARY KEY (`ID_staf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staf`
--

LOCK TABLES `staf` WRITE;
/*!40000 ALTER TABLE `staf` DISABLE KEYS */;
INSERT INTO `staf` VALUES ('STF-001','Adzka Pratama','081234567801','2025-01-10',4500000.00),('STF-002','Gale Stiawan','081234567802','2025-03-15',3800000.00),('STF-003','Angga Anggara','081234567803','2025-06-01',4200000.00);
/*!40000 ALTER TABLE `staf` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi` (
  `ID_transaksi` varchar(20) NOT NULL,
  `ID_staf` varchar(15) NOT NULL,
  `ID_membership` varchar(15) DEFAULT NULL,
  `Tgl_transaksi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_transaksi`),
  KEY `ID_staf` (`ID_staf`),
  KEY `ID_membership` (`ID_membership`),
  CONSTRAINT `fk_transaksi_membership` FOREIGN KEY (`ID_membership`) REFERENCES `membership` (`ID_membership`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_resepsionis` FOREIGN KEY (`ID_staf`) REFERENCES `resepsionis` (`ID_staf`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi`
--

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` VALUES ('TRX-2923554880','STF-001','MBR-2923554880','2026-11-30 06:55:48'),('TRX-2923585027','STF-001',NULL,'2026-11-30 06:58:50'),('TRX-3000095179','STF-001','MBR-3000095179','2026-11-30 07:09:51'),('TRX-3004333151','STF-001',NULL,'2026-11-30 11:33:31'),('TRX-3005142982','STF-001','MBR-3005142982','2026-11-30 12:14:29');
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_buku_besar`
--

DROP TABLE IF EXISTS `v_buku_besar`;
/*!50001 DROP VIEW IF EXISTS `v_buku_besar`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_buku_besar` AS SELECT 
 1 AS `ID_buku_besar`,
 1 AS `ID_periode`,
 1 AS `Tanggal`,
 1 AS `ID_jurnal`,
 1 AS `No_bukti`,
 1 AS `kode_akun`,
 1 AS `nama_akun`,
 1 AS `tipe_akun`,
 1 AS `Keterangan`,
 1 AS `Debit`,
 1 AS `Kredit`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_neraca_saldo`
--

DROP TABLE IF EXISTS `v_neraca_saldo`;
/*!50001 DROP VIEW IF EXISTS `v_neraca_saldo`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_neraca_saldo` AS SELECT 
 1 AS `ID_periode`,
 1 AS `kode_akun`,
 1 AS `nama_akun`,
 1 AS `tipe_akun`,
 1 AS `Total_Debit`,
 1 AS `Total_Kredit`,
 1 AS `Saldo_Debit`,
 1 AS `Saldo_Kredit`*/;
SET character_set_client = @saved_cs_client;

--
-- Dumping events for database 'gym_akuntansi'
--

--
-- Dumping routines for database 'gym_akuntansi'
--
/*!50003 DROP FUNCTION IF EXISTS `fn_sisa_hari_membership` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_sisa_hari_membership`(p_id_membership VARCHAR(15)) RETURNS int
    DETERMINISTIC
BEGIN
    DECLARE v_sisa INT;
    SELECT DATEDIFF(DATE_ADD(m.Tgl_Mulai, INTERVAL pm.Durasi_Hari DAY), CURDATE()) INTO v_sisa
    FROM membership m JOIN paket_membership pm ON m.ID_paket = pm.ID_paket
    WHERE m.ID_membership = p_id_membership;
    RETURN COALESCE(v_sisa, 0);
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_tutup_buku` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tutup_buku`(IN `p_id_periode` VARCHAR(15))
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_jurnal_penutup_id VARCHAR(25);
    DECLARE v_total_pendapatan DECIMAL(15, 2) DEFAULT 0.00;
    DECLARE v_total_beban DECIMAL(15, 2) DEFAULT 0.00;
    DECLARE v_laba_bersih DECIMAL(15, 2) DEFAULT 0.00;

    SELECT Status INTO v_status FROM periode_akuntansi WHERE ID_periode = p_id_periode LIMIT 1;
    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Periode akuntansi tidak ditemukan.';
    END IF;
    IF v_status = 'Ditutup' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Periode akuntansi ini sudah ditutup.';
    END IF;

    SET v_jurnal_penutup_id = CONCAT('JRN-CLS-', p_id_periode);

    
    DELETE FROM neraca_saldo WHERE ID_periode = p_id_periode;
    INSERT INTO neraca_saldo (ID_neraca, ID_periode, Kode_akun, Saldo_debit, Saldo_kredit, Tahap)
    SELECT CONCAT('NS1-', v.kode_akun, '-', p_id_periode),
           p_id_periode,
           v.kode_akun,
           v.Saldo_Debit,
           v.Saldo_Kredit,
           'Setelah Penyesuaian'
    FROM v_neraca_saldo v
    WHERE v.ID_periode = p_id_periode;

    
    SELECT COALESCE(SUM(dj.Kredit - dj.Debit), 0.00) INTO v_total_pendapatan
    FROM detail_jurnal dj
    JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
    LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
    JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode AND a.tipe_akun = 'Pendapatan' AND jp.ID_jurnal IS NULL;

    SELECT COALESCE(SUM(dj.Debit - dj.Kredit), 0.00) INTO v_total_beban
    FROM detail_jurnal dj
    JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
    LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
    JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode AND a.tipe_akun = 'Beban' AND jp.ID_jurnal IS NULL;

    SET v_laba_bersih = v_total_pendapatan - v_total_beban;

    
    INSERT INTO jurnal (ID_jurnal, ID_periode, Tanggal, Keterangan)
    VALUES (v_jurnal_penutup_id, p_id_periode, CURDATE(), CONCAT('Jurnal Penutup Periode ', p_id_periode));

    INSERT INTO jurnal_penutup (ID_jurnal, Jenis_penutup)
    VALUES (v_jurnal_penutup_id, 'Penutupan Akun Nominal ke Modal Pemilik');

    
    INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
    SELECT CONCAT('DJC-', a.kode_akun, '-', p_id_periode),
           v_jurnal_penutup_id,
           a.kode_akun,
           CASE WHEN SUM(dj.Kredit - dj.Debit) > 0 THEN SUM(dj.Kredit - dj.Debit) ELSE 0.00 END,
           CASE WHEN SUM(dj.Kredit - dj.Debit) < 0 THEN ABS(SUM(dj.Kredit - dj.Debit)) ELSE 0.00 END
    FROM detail_jurnal dj
    JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
    LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
    JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode
      AND a.tipe_akun = 'Pendapatan'
      AND jp.ID_jurnal IS NULL
    GROUP BY a.kode_akun
    HAVING SUM(dj.Kredit - dj.Debit) <> 0;

    
    INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
    SELECT CONCAT('DJC-', a.kode_akun, '-', p_id_periode),
           v_jurnal_penutup_id,
           a.kode_akun,
           CASE WHEN SUM(dj.Debit - dj.Kredit) < 0 THEN ABS(SUM(dj.Debit - dj.Kredit)) ELSE 0.00 END,
           CASE WHEN SUM(dj.Debit - dj.Kredit) > 0 THEN SUM(dj.Debit - dj.Kredit) ELSE 0.00 END
    FROM detail_jurnal dj
    JOIN jurnal j ON dj.ID_jurnal = j.ID_jurnal
    LEFT JOIN jurnal_penutup jp ON j.ID_jurnal = jp.ID_jurnal
    JOIN akun a ON dj.Kode_akun = a.kode_akun
    WHERE j.ID_periode = p_id_periode
      AND a.tipe_akun = 'Beban'
      AND jp.ID_jurnal IS NULL
    GROUP BY a.kode_akun
    HAVING SUM(dj.Debit - dj.Kredit) <> 0;

    
    IF v_laba_bersih > 0 THEN
        INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
        VALUES (CONCAT('DJC-301-', p_id_periode), v_jurnal_penutup_id, '301', 0.00, v_laba_bersih);
    ELSEIF v_laba_bersih < 0 THEN
        INSERT INTO detail_jurnal (ID_detail_jurnal, ID_jurnal, Kode_akun, Debit, Kredit)
        VALUES (CONCAT('DJC-301-', p_id_periode), v_jurnal_penutup_id, '301', ABS(v_laba_bersih), 0.00);
    END IF;

    
    INSERT INTO buku_besar (ID_buku_besar, ID_detail_jurnal, Tgl_posting)
    SELECT REPLACE(dj.ID_detail_jurnal, 'DJC-', 'BBC-'), dj.ID_detail_jurnal, NOW()
    FROM detail_jurnal dj
    WHERE dj.ID_jurnal = v_jurnal_penutup_id;

    
    INSERT INTO neraca_saldo (ID_neraca, ID_periode, Kode_akun, Saldo_debit, Saldo_kredit, Tahap)
    SELECT CONCAT('NS2-', v.kode_akun, '-', p_id_periode),
           p_id_periode,
           v.kode_akun,
           v.Saldo_Debit,
           v.Saldo_Kredit,
           'Setelah Penutupan'
    FROM v_neraca_saldo v
    WHERE v.ID_periode = p_id_periode;

    
    UPDATE periode_akuntansi SET Status = 'Ditutup' WHERE ID_periode = p_id_periode;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Final view structure for view `v_buku_besar`
--

/*!50001 DROP VIEW IF EXISTS `v_buku_besar`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = cp850 */;
/*!50001 SET character_set_results     = cp850 */;
/*!50001 SET collation_connection      = cp850_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_buku_besar` AS select `bb`.`ID_buku_besar` AS `ID_buku_besar`,`j`.`ID_periode` AS `ID_periode`,`j`.`Tanggal` AS `Tanggal`,`j`.`ID_jurnal` AS `ID_jurnal`,coalesce(`ju`.`No_bukti`,concat('CLS-',`j`.`ID_periode`)) AS `No_bukti`,`a`.`kode_akun` AS `kode_akun`,`a`.`nama_akun` AS `nama_akun`,`a`.`tipe_akun` AS `tipe_akun`,`j`.`Keterangan` AS `Keterangan`,`dj`.`Debit` AS `Debit`,`dj`.`Kredit` AS `Kredit` from ((((`buku_besar` `bb` join `detail_jurnal` `dj` on((`bb`.`ID_detail_jurnal` = `dj`.`ID_detail_jurnal`))) join `jurnal` `j` on((`dj`.`ID_jurnal` = `j`.`ID_jurnal`))) left join `jurnal_umum` `ju` on((`j`.`ID_jurnal` = `ju`.`ID_jurnal`))) join `akun` `a` on((`dj`.`Kode_akun` = `a`.`kode_akun`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_neraca_saldo`
--

/*!50001 DROP VIEW IF EXISTS `v_neraca_saldo`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = cp850 */;
/*!50001 SET character_set_results     = cp850 */;
/*!50001 SET collation_connection      = cp850_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_neraca_saldo` AS select `p`.`ID_periode` AS `ID_periode`,`a`.`kode_akun` AS `kode_akun`,`a`.`nama_akun` AS `nama_akun`,`a`.`tipe_akun` AS `tipe_akun`,coalesce(sum(`dj`.`Debit`),0.00) AS `Total_Debit`,coalesce(sum(`dj`.`Kredit`),0.00) AS `Total_Kredit`,(case when (coalesce(sum(`dj`.`Debit`),0.00) > coalesce(sum(`dj`.`Kredit`),0.00)) then (coalesce(sum(`dj`.`Debit`),0.00) - coalesce(sum(`dj`.`Kredit`),0.00)) else 0.00 end) AS `Saldo_Debit`,(case when (coalesce(sum(`dj`.`Kredit`),0.00) > coalesce(sum(`dj`.`Debit`),0.00)) then (coalesce(sum(`dj`.`Kredit`),0.00) - coalesce(sum(`dj`.`Debit`),0.00)) else 0.00 end) AS `Saldo_Kredit` from ((((`periode_akuntansi` `p` join `akun` `a`) left join `periode_akuntansi` `pj` on((`pj`.`Tgl_mulai` <= `p`.`Tgl_mulai`))) left join `jurnal` `j` on((`j`.`ID_periode` = `pj`.`ID_periode`))) left join `detail_jurnal` `dj` on(((`dj`.`ID_jurnal` = `j`.`ID_jurnal`) and (`dj`.`Kode_akun` = `a`.`kode_akun`)))) group by `p`.`ID_periode`,`a`.`kode_akun`,`a`.`nama_akun`,`a`.`tipe_akun` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07 10:29:08
