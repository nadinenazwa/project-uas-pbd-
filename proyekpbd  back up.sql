-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 23, 2025 at 05:33 PM
-- Server version: 8.0.41
-- PHP Version: 8.2.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `proyekpbd`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_FinalizePengadaan` (IN `p_idpengadaan` BIGINT)   BEGIN
    DECLARE v_subtotal INT;
    DECLARE v_ppn INT;
    
    SELECT subtotal_nilai INTO v_subtotal
    FROM pengadaan WHERE idpengadaan = p_idpengadaan;
    
    SET v_ppn = fn_HitungPPN(v_subtotal); -- Memanggil FN PPN yg sudah ada
    
    UPDATE pengadaan
    SET
        ppn = v_ppn,
        total_nilai = v_subtotal + v_ppn,
        status = '1' -- Status '1' = Selesai
    WHERE
        idpengadaan = p_idpengadaan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_FinalizePenjualan` (IN `p_idpenjualan` INT)   BEGIN
    DECLARE v_subtotal INT;
    DECLARE v_ppn INT;
    
    SELECT subtotal_nilai INTO v_subtotal
    FROM penjualan WHERE idpenjualan = p_idpenjualan;
    
    SET v_ppn = fn_HitungPPN(v_subtotal);
    
    UPDATE penjualan
    SET
        ppn = v_ppn,
        total_nilai = v_subtotal + v_ppn
    WHERE
        idpenjualan = p_idpenjualan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_GetDashboardSummary` ()   BEGIN
    SELECT 
        (SELECT COUNT(*) FROM barang) AS total_barang,
        (SELECT COUNT(*) FROM vendor) AS total_vendor,
        (SELECT COALESCE(SUM(total_nilai), 0) 
         FROM penjualan 
         WHERE MONTH(created_at) = MONTH(NOW()) 
           AND YEAR(created_at) = YEAR(NOW())) 
           AS penjualan_bulan_ini;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPenerimaan_Detail` (IN `p_idpenerimaan` BIGINT, IN `p_idbarang` INT, IN `p_jumlah_terima` INT, IN `p_harga_satuan_terima` INT)   BEGIN
    DECLARE v_subtotal INT;
    
    -- 1. Hitung subtotal (panggil function)
    SET v_subtotal = fn_HitungSubtotalDetail(p_harga_satuan_terima, p_jumlah_terima);

    -- 2. Masukkan ke detail penerimaan
    INSERT INTO detail_penerimaan (
        idpenerimaan, idbarang, jumlah_terima, 
        harga_satuan_terima, sub_total_terima
    )
    VALUES (
        p_idpenerimaan, p_idbarang, p_jumlah_terima, 
        p_harga_satuan_terima, v_subtotal
    );
    
    -- 3. (REVISI) Update harga modal di tabel barang
    -- Logika ini pindah dari Trigger ke sini
    UPDATE barang 
    SET harga = p_harga_satuan_terima
    WHERE idbarang = p_idbarang;

    -- (Trigger kartu_stok 'trg_AfterInsert_Penerimaan' akan tetap berjalan otomatis)
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPenerimaan_Header` (IN `p_idpengadaan` BIGINT, IN `p_iduser` INT)   BEGIN
    INSERT INTO penerimaan (
        create_at, status, idpengadaan, iduser
    )
    VALUES (
        NOW(), '0', p_idpengadaan, p_iduser -- Status '0' = Belum selesai
    );
    SELECT LAST_INSERT_ID() AS idpenerimaan_baru;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPengadaan_Detail` (IN `p_idpengadaan` BIGINT, IN `p_idbarang` INT, IN `p_harga_satuan` INT, IN `p_jumlah` INT)   BEGIN
    DECLARE v_subtotal INT;
    SET v_subtotal = fn_HitungSubtotalDetail(p_harga_satuan, p_jumlah);
    
    INSERT INTO detail_pengadaan (
        harga_satuan, jumlah, sub_total, idbarang, idpengadaan
    )
    VALUES (
        p_harga_satuan, p_jumlah, v_subtotal, p_idbarang, p_idpengadaan
    );
    
    -- Otomatis update Subtotal di header
    UPDATE pengadaan
    SET subtotal_nilai = subtotal_nilai + v_subtotal
    WHERE idpengadaan = p_idpengadaan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPengadaan_Header` (IN `p_iduser` INT, IN `p_idvendor` INT)   BEGIN
    INSERT INTO pengadaan (
        timestamp, iduser, status, idvendor, 
        subtotal_nilai, ppn, total_nilai
    )
    VALUES (
        NOW(), p_iduser, '0', p_idvendor, -- Status '0' = Draft
        0, 0, 0 -- Total semua 0 dulu
    );
    SELECT LAST_INSERT_ID() AS idpengadaan_baru; 
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPenjualan_Detail` (IN `p_idpenjualan` INT, IN `p_idbarang` INT, IN `p_jumlah` INT)   BEGIN
    DECLARE v_harga_jual INT;
    DECLARE v_subtotal INT;
    
    -- 1. Ambil harga jual OTOMATIS
    SET v_harga_jual = fn_AmbilHargaJual_Otomatis(p_idbarang);
    
    -- 2. Hitung subtotal
    SET v_subtotal = fn_HitungSubtotalDetail(v_harga_jual, p_jumlah);
    
    -- 3. Insert detail
    INSERT INTO detail_penjualan (
        harga_satuan, jumlah, subtotal, idbarang, idpenjualan
    )
    VALUES (
        v_harga_jual, p_jumlah, v_subtotal, p_idbarang, p_idpenjualan
    );
    
    -- 4. Update header penjualan
    UPDATE penjualan
    SET subtotal_nilai = subtotal_nilai + v_subtotal
    WHERE idpenjualan = p_idpenjualan;
    
    -- Trigger 'trg_AfterInsert_Penjualan' akan otomatis berjalan
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertPenjualan_Header` (IN `p_iduser` INT)   BEGIN
    DECLARE v_idmargin INT;
    
    -- Ambil 1 margin yg sedang aktif
    SET v_idmargin = (SELECT idmargin_penjualan FROM V_MarginAktif LIMIT 1);
    
    INSERT INTO penjualan (
        created_at, subtotal_nilai, ppn, total_nilai, iduser, idmargin_penjualan
    )
    VALUES (
        NOW(), 0, 0, 0, p_iduser, v_idmargin
    );
    SELECT LAST_INSERT_ID() AS idpenjualan_baru;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_AmbilHargaJual_Otomatis` (`p_idbarang` INT) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_harga_modal INT;
    DECLARE v_margin_persen DOUBLE;
    DECLARE v_harga_jual INT;

    -- 1. Ambil harga modal (MEMANGGIL FUNCTION ANDA YANG SUDAH ADA)
    SET v_harga_modal = fn_ambil_harga_beli_terakhir(p_idbarang);

    -- 2. Ambil margin aktif (persen)
    SELECT persen INTO v_margin_persen
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY created_at DESC
    LIMIT 1;
    
    -- Jika tidak ada margin, jangan tambahkan apa-apa
    IF v_margin_persen IS NULL THEN
        SET v_margin_persen = 0.0;
    END IF;

    -- 3. Hitung harga jual (harga modal * (1 + (persen/100)))
    -- Kita bulatkan (ROUND) agar tidak ada koma
    SET v_harga_jual = ROUND(v_harga_modal * (1 + (v_margin_persen / 100)));

    RETURN v_harga_jual;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_ambil_harga_beli_terakhir` (`p_idbarang` INT) RETURNS INT DETERMINISTIC READS SQL DATA BEGIN
    DECLARE v_harga_beli INT;

    
    SELECT dpr.harga_satuan_terima
    INTO v_harga_beli
    FROM detail_penerimaan dpr
    
    JOIN penerimaan pr ON dpr.idpenerimaan = pr.idpenerimaan
    WHERE dpr.idbarang = p_idbarang
    
    ORDER BY dpr.iddetail_penerimaan DESC
    LIMIT 1;

    
    IF v_harga_beli IS NULL THEN
        SET v_harga_beli = 0;
    END IF;

    RETURN v_harga_beli;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_GetStokTerkini` (`p_idbarang` INT) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_stok INT;

    -- Hitung total stok dengan cara (Total Masuk - Total Keluar)
    -- untuk idbarang yang spesifik.
    -- COALESCE() digunakan untuk mengubah nilai NULL (jika belum ada
    -- data) menjadi 0, agar perhitungan tidak gagal.
    SELECT 
        COALESCE(SUM(masuk - keluar), 0)
    INTO 
        v_stok
    FROM 
        kartu_stok
    WHERE 
        idbarang = p_idbarang;

    -- Kembalikan nilai stok yang sudah dihitung
    RETURN v_stok;

END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_HitungPPN` (`p_subtotal` INT) RETURNS INT DETERMINISTIC BEGIN
    -- Revisi: PPN diubah ke 10%
    RETURN ROUND(p_subtotal * 0.10);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_HitungSubtotalDetail` (`p_harga` INT, `p_jumlah` INT) RETURNS INT DETERMINISTIC BEGIN
    RETURN p_harga * p_jumlah;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `idbarang` int NOT NULL,
  `jenis` char(1) DEFAULT NULL,
  `nama` varchar(45) DEFAULT NULL,
  `idsatuan` int DEFAULT NULL,
  `status` tinyint DEFAULT NULL,
  `harga` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`idbarang`, `jenis`, `nama`, `idsatuan`, `status`, `harga`) VALUES
(1, 'P', 'Deterjen Bubuk 1kg', 2, 1, 20000),
(2, 'B', 'Telur Ayam', 2, 1, 29000),
(3, 'P', 'Mie Instan Goreng', 1, 1, 3500),
(4, 'P', 'Susu UHT 1L', 3, 1, 19000),
(5, 'B', 'Tepung Terigu', 2, 1, 12000),
(6, 'P', 'Pasta Gigi Herbal', 1, 1, 9500),
(7, 'P', 'Kecap Manis Botol', 3, 1, 22000);

-- --------------------------------------------------------

--
-- Table structure for table `detail_penerimaan`
--

CREATE TABLE `detail_penerimaan` (
  `iddetail_penerimaan` int NOT NULL,
  `idpenerimaan` int DEFAULT NULL,
  `idbarang` int DEFAULT NULL,
  `jumlah_terima` int DEFAULT NULL,
  `harga_satuan_terima` int DEFAULT NULL,
  `sub_total_terima` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_penerimaan`
--

INSERT INTO `detail_penerimaan` (`iddetail_penerimaan`, `idpenerimaan`, `idbarang`, `jumlah_terima`, `harga_satuan_terima`, `sub_total_terima`) VALUES
(1, 3, 1, 50, 20000, 1000000),
(2, 4, 3, 10, 17000, 170000),
(3, 5, 6, 12, 20000, 240000),
(4, 6, 4, 9, 11000, 99000),
(5, 6, 4, 12, 11000, 132000),
(8, 8, 1, 70, 20000, 1400000),
(9, 9, 3, 7, 2000, 14000),
(10, 10, 7, 9, 22000, 198000),
(11, 10, 7, 1, 22000, 22000),
(12, 11, 1, 5, 20000, 100000),
(13, 11, 1, 5, 20000, 100000);

--
-- Triggers `detail_penerimaan`
--
DELIMITER $$
CREATE TRIGGER `trg_AfterInsert_Penerimaan` AFTER INSERT ON `detail_penerimaan` FOR EACH ROW BEGIN
    DECLARE v_last_stock INT;
    
    SET v_last_stock = (
        SELECT stock 
        FROM kartu_stok 
        WHERE idbarang = NEW.idbarang 
        ORDER BY idkartu_stok DESC 
        LIMIT 1
    );
    
    IF v_last_stock IS NULL THEN
        SET v_last_stock = 0;
    END IF;

    INSERT INTO kartu_stok (
        jenis_transaksi, 
        masuk, 
        keluar, 
        stock, 
        created_at, 
        idtransaksi, 
        idbarang
    )
    VALUES (
        'P',
        NEW.jumlah_terima, 
        0, 
        v_last_stock + NEW.jumlah_terima,
        NOW(),
        NEW.idpenerimaan, 
        NEW.idbarang
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_pengadaan`
--

CREATE TABLE `detail_pengadaan` (
  `iddetail_pengadaan` int NOT NULL,
  `harga_satuan` int DEFAULT NULL,
  `jumlah` int DEFAULT NULL,
  `sub_total` int DEFAULT NULL,
  `idbarang` int DEFAULT NULL,
  `idpengadaan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_pengadaan`
--

INSERT INTO `detail_pengadaan` (`iddetail_pengadaan`, `harga_satuan`, `jumlah`, `sub_total`, `idbarang`, `idpengadaan`) VALUES
(1, 18000, 50, 900000, 1, 1),
(2, 17000, 20, 340000, 3, 2),
(3, 10000, 10, 100000, 6, 3),
(4, 11000, 10, 110000, 4, 4),
(5, 20000, 80, 1600000, 1, 6),
(6, 2000, 1, 2000, 7, 7),
(7, 2000, 10, 20000, 3, 7),
(8, 21000, 10, 210000, 7, 8),
(9, 26000, 10, 260000, 1, 9),
(10, 22000, 10, 220000, 7, 9);

-- --------------------------------------------------------

--
-- Table structure for table `detail_penjualan`
--

CREATE TABLE `detail_penjualan` (
  `iddetail_penjualan` int NOT NULL,
  `harga_satuan` int DEFAULT NULL,
  `jumlah` int DEFAULT NULL,
  `subtotal` int DEFAULT NULL,
  `idpenjualan` int DEFAULT NULL,
  `idbarang` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_penjualan`
--

INSERT INTO `detail_penjualan` (`iddetail_penjualan`, `harga_satuan`, `jumlah`, `subtotal`, `idpenjualan`, `idbarang`) VALUES
(2, 19550, 10, 195500, 4, 3),
(3, 23000, 10, 230000, 6, 1);

--
-- Triggers `detail_penjualan`
--
DELIMITER $$
CREATE TRIGGER `trg_AfterInsert_Penjualan` AFTER INSERT ON `detail_penjualan` FOR EACH ROW BEGIN
    DECLARE v_last_stock INT;
    
    SET v_last_stock = (
        SELECT stock 
        FROM kartu_stok 
        WHERE idbarang = NEW.idbarang 
        ORDER BY idkartu_stok DESC 
        LIMIT 1
    );
    
    IF v_last_stock IS NULL THEN
        SET v_last_stock = 0;
    END IF;

    INSERT INTO kartu_stok (
        jenis_transaksi, 
        masuk, 
        keluar, 
        stock, 
        created_at, 
        idtransaksi,
        idbarang
    )
    VALUES (
        'J',
        0, 
        NEW.jumlah, 
        v_last_stock - NEW.jumlah,
        NOW(),
        NEW.idpenjualan, 
        NEW.idbarang
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_retur`
--

CREATE TABLE `detail_retur` (
  `iddetail_retur` int NOT NULL,
  `jumlah` int DEFAULT NULL,
  `alasan` varchar(200) DEFAULT NULL,
  `idretur` int DEFAULT NULL,
  `iddetail_penerimaan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kartu_stok`
--

CREATE TABLE `kartu_stok` (
  `idkartu_stok` int NOT NULL,
  `jenis_transaksi` char(1) DEFAULT NULL,
  `masuk` int DEFAULT NULL,
  `keluar` int DEFAULT NULL,
  `stock` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `idtransaksi` int DEFAULT NULL,
  `idbarang` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kartu_stok`
--

INSERT INTO `kartu_stok` (`idkartu_stok`, `jenis_transaksi`, `masuk`, `keluar`, `stock`, `created_at`, `idtransaksi`, `idbarang`) VALUES
(1, 'P', 50, 0, 50, '2025-11-01 23:30:49', 1, 1),
(2, 'J', 0, 10, 40, '2025-11-01 23:41:10', 1, 1),
(3, 'P', 10, 0, 10, '2025-11-08 21:20:26', 4, 3),
(4, 'J', 0, 10, 0, '2025-11-08 21:21:41', 4, 3),
(5, 'P', 12, 0, 12, '2025-11-09 12:11:06', 5, 6),
(6, 'P', 9, 0, 9, '2025-11-09 12:19:39', 6, 4),
(7, 'P', 12, 0, 21, '2025-11-09 12:20:10', 6, 4),
(8, 'P', 50, 0, 90, '2025-11-15 13:10:11', 7, 1),
(9, 'P', 40, 0, 130, '2025-11-15 13:10:30', 7, 1),
(10, 'P', 70, 0, 200, '2025-11-15 13:12:16', 8, 1),
(11, 'P', 7, 0, 7, '2025-11-15 13:15:14', 9, 3),
(12, 'J', 0, 10, 190, '2025-11-15 13:18:40', 6, 1),
(13, 'P', 9, 0, 9, '2025-11-15 15:06:13', 10, 7),
(14, 'P', 1, 0, 10, '2025-11-15 15:06:34', 10, 7),
(15, 'P', 5, 0, 195, '2025-11-15 15:16:51', 11, 1),
(16, 'P', 5, 0, 200, '2025-11-15 15:18:07', 11, 1);

-- --------------------------------------------------------

--
-- Table structure for table `margin_penjualan`
--

CREATE TABLE `margin_penjualan` (
  `idmargin_penjualan` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `persen` double DEFAULT NULL,
  `status` tinyint DEFAULT NULL,
  `iduser` int DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `margin_penjualan`
--

INSERT INTO `margin_penjualan` (`idmargin_penjualan`, `created_at`, `persen`, `status`, `iduser`, `updated_at`) VALUES
(1, '2025-11-01 23:39:39', 15, 1, 1, '2025-11-01 23:39:39');

-- --------------------------------------------------------

--
-- Table structure for table `penerimaan`
--

CREATE TABLE `penerimaan` (
  `idpenerimaan` int NOT NULL,
  `create_at` timestamp NULL DEFAULT NULL,
  `status` char(1) DEFAULT NULL,
  `idpengadaan` int DEFAULT NULL,
  `iduser` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penerimaan`
--

INSERT INTO `penerimaan` (`idpenerimaan`, `create_at`, `status`, `idpengadaan`, `iduser`) VALUES
(3, '2025-11-01 23:30:29', '1', 1, 1),
(4, '2025-11-08 21:19:40', '1', 2, 1),
(5, '2025-11-09 11:45:53', '1', 3, 1),
(6, '2025-11-09 12:19:15', '1', 4, 1),
(8, '2025-11-15 13:12:04', '1', 6, 1),
(9, '2025-11-15 13:14:59', '0', 7, 1),
(10, '2025-11-15 15:05:53', '1', 8, 1),
(11, '2025-11-15 15:16:35', '0', 9, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pengadaan`
--

CREATE TABLE `pengadaan` (
  `idpengadaan` int NOT NULL,
  `timestamp` timestamp NULL DEFAULT NULL,
  `iduser` int DEFAULT NULL,
  `status` char(1) DEFAULT NULL,
  `idvendor` int DEFAULT NULL,
  `subtotal_nilai` int DEFAULT NULL,
  `ppn` int DEFAULT NULL,
  `total_nilai` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengadaan`
--

INSERT INTO `pengadaan` (`idpengadaan`, `timestamp`, `iduser`, `status`, `idvendor`, `subtotal_nilai`, `ppn`, `total_nilai`) VALUES
(1, '2025-11-01 23:30:13', 1, '1', 1, 100000, 11000, 111000),
(2, '2025-11-08 21:18:34', 1, '1', 3, 340000, 37400, 377400),
(3, '2025-11-09 11:45:13', 1, '1', 5, 100000, 11000, 111000),
(4, '2025-11-09 12:18:46', 1, '1', 4, 110000, 12100, 122100),
(6, '2025-11-15 12:51:19', 1, '1', 3, 1600000, 176000, 1776000),
(7, '2025-11-15 13:04:25', 1, '1', 3, 22000, 2420, 24420),
(8, '2025-11-15 14:55:24', 1, '1', 4, 210000, 21000, 231000),
(9, '2025-11-15 15:14:44', 1, '1', 5, 480000, 48000, 528000),
(10, '2025-11-23 17:28:14', 1, '0', 4, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `idpenjualan` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `subtotal_nilai` int DEFAULT NULL,
  `ppn` int DEFAULT NULL,
  `total_nilai` int DEFAULT NULL,
  `iduser` int DEFAULT NULL,
  `idmargin_penjualan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penjualan`
--

INSERT INTO `penjualan` (`idpenjualan`, `created_at`, `subtotal_nilai`, `ppn`, `total_nilai`, `iduser`, `idmargin_penjualan`) VALUES
(4, '2025-11-08 21:21:09', 195500, 21505, 217005, 1, 1),
(6, '2025-11-15 13:17:49', 230000, 0, 0, 1, 1),
(7, '2025-11-15 15:18:29', 0, 0, 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `retur_barang`
--

CREATE TABLE `retur_barang` (
  `idretur` int NOT NULL,
  `create_at` timestamp NULL DEFAULT NULL,
  `idpenerimaan` int DEFAULT NULL,
  `iduser` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `idrole` int NOT NULL,
  `nama_role` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`idrole`, `nama_role`) VALUES
(1, 'Super Admin'),
(2, 'Administrator');

-- --------------------------------------------------------

--
-- Table structure for table `satuan`
--

CREATE TABLE `satuan` (
  `idsatuan` int NOT NULL,
  `nama_satuan` varchar(45) DEFAULT NULL,
  `status` tinyint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `satuan`
--

INSERT INTO `satuan` (`idsatuan`, `nama_satuan`, `status`) VALUES
(1, 'Pcs', 1),
(2, 'Kg', 1),
(3, 'Liter', 1),
(4, 'Karton', 1),
(5, 'Pack', 1);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `iduser` int NOT NULL,
  `username` varchar(45) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `idrole` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`iduser`, `username`, `password`, `idrole`) VALUES
(1, 'Superadmin_adam', '123456', 1),
(2, 'Administrator_arvi', '123456', 2);

-- --------------------------------------------------------

--
-- Table structure for table `vendor`
--

CREATE TABLE `vendor` (
  `idvendor` int NOT NULL,
  `nama_vendor` varchar(100) DEFAULT NULL,
  `badan_hukum` varchar(5) DEFAULT NULL,
  `status` char(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `vendor`
--

INSERT INTO `vendor` (`idvendor`, `nama_vendor`, `badan_hukum`, `status`) VALUES
(1, 'PT.Nadine Jaya Selamanya', 'PT', '1'),
(2, 'UD. Arvi Cahaya Gemilang', 'UD', '1'),
(3, 'CV. Adam Nadine Sejahtera', 'CV', '1'),
(4, 'PT. Berkah Lusiana', 'PT', '1'),
(5, 'CV. Eca Sentosa', 'CV', '1');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_barangaktif`
-- (See below for the actual view)
--
CREATE TABLE `v_barangaktif` (
`idbarang` int
,`jenis` char(1)
,`nama_barang` varchar(45)
,`harga` int
,`nama_satuan` varchar(45)
,`status` tinyint
,`idsatuan` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_barangall`
-- (See below for the actual view)
--
CREATE TABLE `v_barangall` (
`idbarang` int
,`jenis` char(1)
,`nama_barang` varchar(45)
,`harga` int
,`nama_satuan` varchar(45)
,`status` tinyint
,`idsatuan` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_detailpenerimaanlengkap`
-- (See below for the actual view)
--
CREATE TABLE `v_detailpenerimaanlengkap` (
`iddetail_penerimaan` int
,`idpenerimaan` int
,`idbarang` int
,`nama_barang` varchar(45)
,`jumlah_terima` int
,`harga_satuan_terima` int
,`sub_total_terima` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_detailpengadaanlengkap`
-- (See below for the actual view)
--
CREATE TABLE `v_detailpengadaanlengkap` (
`iddetail_pengadaan` int
,`idpengadaan` int
,`idbarang` int
,`nama_barang` varchar(45)
,`nama_satuan` varchar(45)
,`jumlah` int
,`harga_satuan` int
,`sub_total` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_detailpenjualanlengkap`
-- (See below for the actual view)
--
CREATE TABLE `v_detailpenjualanlengkap` (
`iddetail_penjualan` int
,`idpenjualan` int
,`idbarang` int
,`nama_barang` varchar(45)
,`jumlah` int
,`harga_satuan` int
,`subtotal` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_kartustoklengkap`
-- (See below for the actual view)
--
CREATE TABLE `v_kartustoklengkap` (
`idkartu_stok` int
,`tanggal_transaksi` timestamp
,`idbarang` int
,`nama_barang` varchar(45)
,`jenis_transaksi` char(1)
,`masuk` int
,`keluar` int
,`saldo_akhir` int
,`id_referensi` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_marginaktif`
-- (See below for the actual view)
--
CREATE TABLE `v_marginaktif` (
`idmargin_penjualan` int
,`persen` double
,`status` tinyint
,`created_at` timestamp
,`updated_at` timestamp
,`ditetapkan_oleh` varchar(45)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_marginall`
-- (See below for the actual view)
--
CREATE TABLE `v_marginall` (
`idmargin_penjualan` int
,`persen` double
,`status` tinyint
,`created_at` timestamp
,`updated_at` timestamp
,`ditetapkan_oleh` varchar(45)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_pengadaanheader`
-- (See below for the actual view)
--
CREATE TABLE `v_pengadaanheader` (
`idpengadaan` int
,`tanggal_pengadaan` timestamp
,`nama_vendor` varchar(100)
,`dibuat_oleh` varchar(45)
,`total_nilai` int
,`status` char(1)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_penjualanheader`
-- (See below for the actual view)
--
CREATE TABLE `v_penjualanheader` (
`idpenjualan` int
,`tanggal_penjualan` timestamp
,`kasir` varchar(45)
,`margin_persen` double
,`total_nilai` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_roleall`
-- (See below for the actual view)
--
CREATE TABLE `v_roleall` (
`idrole` int
,`nama_role` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_satuanaktif`
-- (See below for the actual view)
--
CREATE TABLE `v_satuanaktif` (
`idsatuan` int
,`nama_satuan` varchar(45)
,`status` tinyint
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_satuanall`
-- (See below for the actual view)
--
CREATE TABLE `v_satuanall` (
`idsatuan` int
,`nama_satuan` varchar(45)
,`status` tinyint
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_userall`
-- (See below for the actual view)
--
CREATE TABLE `v_userall` (
`iduser` int
,`username` varchar(45)
,`idrole` int
,`nama_role` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_vendoraktif`
-- (See below for the actual view)
--
CREATE TABLE `v_vendoraktif` (
`idvendor` int
,`nama_vendor` varchar(100)
,`badan_hukum` varchar(5)
,`status` char(1)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_vendorall`
-- (See below for the actual view)
--
CREATE TABLE `v_vendorall` (
`idvendor` int
,`nama_vendor` varchar(100)
,`badan_hukum` varchar(5)
,`status` char(1)
);

-- --------------------------------------------------------

--
-- Structure for view `v_barangaktif`
--
DROP TABLE IF EXISTS `v_barangaktif`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_barangaktif`  AS SELECT `v_barangall`.`idbarang` AS `idbarang`, `v_barangall`.`jenis` AS `jenis`, `v_barangall`.`nama_barang` AS `nama_barang`, `v_barangall`.`harga` AS `harga`, `v_barangall`.`nama_satuan` AS `nama_satuan`, `v_barangall`.`status` AS `status`, `v_barangall`.`idsatuan` AS `idsatuan` FROM `v_barangall` WHERE (`v_barangall`.`status` = 1)  ;

-- --------------------------------------------------------

--
-- Structure for view `v_barangall`
--
DROP TABLE IF EXISTS `v_barangall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_barangall`  AS SELECT `b`.`idbarang` AS `idbarang`, `b`.`jenis` AS `jenis`, `b`.`nama` AS `nama_barang`, `b`.`harga` AS `harga`, `s`.`nama_satuan` AS `nama_satuan`, `b`.`status` AS `status`, `b`.`idsatuan` AS `idsatuan` FROM (`barang` `b` join `satuan` `s` on((`b`.`idsatuan` = `s`.`idsatuan`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_detailpenerimaanlengkap`
--
DROP TABLE IF EXISTS `v_detailpenerimaanlengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_detailpenerimaanlengkap`  AS SELECT `dtp`.`iddetail_penerimaan` AS `iddetail_penerimaan`, `dtp`.`idpenerimaan` AS `idpenerimaan`, `b`.`idbarang` AS `idbarang`, `b`.`nama` AS `nama_barang`, `dtp`.`jumlah_terima` AS `jumlah_terima`, `dtp`.`harga_satuan_terima` AS `harga_satuan_terima`, `dtp`.`sub_total_terima` AS `sub_total_terima` FROM (`detail_penerimaan` `dtp` join `barang` `b` on((`dtp`.`idbarang` = `b`.`idbarang`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_detailpengadaanlengkap`
--
DROP TABLE IF EXISTS `v_detailpengadaanlengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_detailpengadaanlengkap`  AS SELECT `dp`.`iddetail_pengadaan` AS `iddetail_pengadaan`, `dp`.`idpengadaan` AS `idpengadaan`, `b`.`idbarang` AS `idbarang`, `b`.`nama` AS `nama_barang`, `s`.`nama_satuan` AS `nama_satuan`, `dp`.`jumlah` AS `jumlah`, `dp`.`harga_satuan` AS `harga_satuan`, `dp`.`sub_total` AS `sub_total` FROM ((`detail_pengadaan` `dp` join `barang` `b` on((`dp`.`idbarang` = `b`.`idbarang`))) join `satuan` `s` on((`b`.`idsatuan` = `s`.`idsatuan`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_detailpenjualanlengkap`
--
DROP TABLE IF EXISTS `v_detailpenjualanlengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_detailpenjualanlengkap`  AS SELECT `dtj`.`iddetail_penjualan` AS `iddetail_penjualan`, `dtj`.`idpenjualan` AS `idpenjualan`, `b`.`idbarang` AS `idbarang`, `b`.`nama` AS `nama_barang`, `dtj`.`jumlah` AS `jumlah`, `dtj`.`harga_satuan` AS `harga_satuan`, `dtj`.`subtotal` AS `subtotal` FROM (`detail_penjualan` `dtj` join `barang` `b` on((`dtj`.`idbarang` = `b`.`idbarang`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_kartustoklengkap`
--
DROP TABLE IF EXISTS `v_kartustoklengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_kartustoklengkap`  AS SELECT `ks`.`idkartu_stok` AS `idkartu_stok`, `ks`.`created_at` AS `tanggal_transaksi`, `ks`.`idbarang` AS `idbarang`, `b`.`nama` AS `nama_barang`, `ks`.`jenis_transaksi` AS `jenis_transaksi`, `ks`.`masuk` AS `masuk`, `ks`.`keluar` AS `keluar`, `ks`.`stock` AS `saldo_akhir`, `ks`.`idtransaksi` AS `id_referensi` FROM (`kartu_stok` `ks` join `barang` `b` on((`ks`.`idbarang` = `b`.`idbarang`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_marginaktif`
--
DROP TABLE IF EXISTS `v_marginaktif`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_marginaktif`  AS SELECT `v_marginall`.`idmargin_penjualan` AS `idmargin_penjualan`, `v_marginall`.`persen` AS `persen`, `v_marginall`.`status` AS `status`, `v_marginall`.`created_at` AS `created_at`, `v_marginall`.`updated_at` AS `updated_at`, `v_marginall`.`ditetapkan_oleh` AS `ditetapkan_oleh` FROM `v_marginall` WHERE (`v_marginall`.`status` = 1)  ;

-- --------------------------------------------------------

--
-- Structure for view `v_marginall`
--
DROP TABLE IF EXISTS `v_marginall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_marginall`  AS SELECT `mp`.`idmargin_penjualan` AS `idmargin_penjualan`, `mp`.`persen` AS `persen`, `mp`.`status` AS `status`, `mp`.`created_at` AS `created_at`, `mp`.`updated_at` AS `updated_at`, `u`.`username` AS `ditetapkan_oleh` FROM (`margin_penjualan` `mp` join `user` `u` on((`mp`.`iduser` = `u`.`iduser`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_pengadaanheader`
--
DROP TABLE IF EXISTS `v_pengadaanheader`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_pengadaanheader`  AS SELECT `p`.`idpengadaan` AS `idpengadaan`, `p`.`timestamp` AS `tanggal_pengadaan`, `v`.`nama_vendor` AS `nama_vendor`, `u`.`username` AS `dibuat_oleh`, `p`.`total_nilai` AS `total_nilai`, `p`.`status` AS `status` FROM ((`pengadaan` `p` join `vendor` `v` on((`p`.`idvendor` = `v`.`idvendor`))) join `user` `u` on((`p`.`iduser` = `u`.`iduser`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_penjualanheader`
--
DROP TABLE IF EXISTS `v_penjualanheader`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_penjualanheader`  AS SELECT `pj`.`idpenjualan` AS `idpenjualan`, `pj`.`created_at` AS `tanggal_penjualan`, `u`.`username` AS `kasir`, `mp`.`persen` AS `margin_persen`, `pj`.`total_nilai` AS `total_nilai` FROM ((`penjualan` `pj` join `user` `u` on((`pj`.`iduser` = `u`.`iduser`))) join `margin_penjualan` `mp` on((`pj`.`idmargin_penjualan` = `mp`.`idmargin_penjualan`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_roleall`
--
DROP TABLE IF EXISTS `v_roleall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_roleall`  AS SELECT `role`.`idrole` AS `idrole`, `role`.`nama_role` AS `nama_role` FROM `role``role`  ;

-- --------------------------------------------------------

--
-- Structure for view `v_satuanaktif`
--
DROP TABLE IF EXISTS `v_satuanaktif`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_satuanaktif`  AS SELECT `v_satuanall`.`idsatuan` AS `idsatuan`, `v_satuanall`.`nama_satuan` AS `nama_satuan`, `v_satuanall`.`status` AS `status` FROM `v_satuanall` WHERE (`v_satuanall`.`status` = 1)  ;

-- --------------------------------------------------------

--
-- Structure for view `v_satuanall`
--
DROP TABLE IF EXISTS `v_satuanall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_satuanall`  AS SELECT `satuan`.`idsatuan` AS `idsatuan`, `satuan`.`nama_satuan` AS `nama_satuan`, `satuan`.`status` AS `status` FROM `satuan``satuan`  ;

-- --------------------------------------------------------

--
-- Structure for view `v_userall`
--
DROP TABLE IF EXISTS `v_userall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_userall`  AS SELECT `u`.`iduser` AS `iduser`, `u`.`username` AS `username`, `u`.`idrole` AS `idrole`, `r`.`nama_role` AS `nama_role` FROM (`user` `u` join `role` `r` on((`u`.`idrole` = `r`.`idrole`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_vendoraktif`
--
DROP TABLE IF EXISTS `v_vendoraktif`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_vendoraktif`  AS SELECT `v_vendorall`.`idvendor` AS `idvendor`, `v_vendorall`.`nama_vendor` AS `nama_vendor`, `v_vendorall`.`badan_hukum` AS `badan_hukum`, `v_vendorall`.`status` AS `status` FROM `v_vendorall` WHERE (`v_vendorall`.`status` = '1')  ;

-- --------------------------------------------------------

--
-- Structure for view `v_vendorall`
--
DROP TABLE IF EXISTS `v_vendorall`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_vendorall`  AS SELECT `vendor`.`idvendor` AS `idvendor`, `vendor`.`nama_vendor` AS `nama_vendor`, `vendor`.`badan_hukum` AS `badan_hukum`, `vendor`.`status` AS `status` FROM `vendor``vendor`  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`idbarang`),
  ADD KEY `idsatuan` (`idsatuan`);

--
-- Indexes for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD PRIMARY KEY (`iddetail_penerimaan`),
  ADD KEY `idbarang` (`idbarang`),
  ADD KEY `fk_detail_penerimaan_penerimaan` (`idpenerimaan`);

--
-- Indexes for table `detail_pengadaan`
--
ALTER TABLE `detail_pengadaan`
  ADD PRIMARY KEY (`iddetail_pengadaan`),
  ADD KEY `idbarang` (`idbarang`),
  ADD KEY `fk_detail_pengadaan_pengadaan` (`idpengadaan`);

--
-- Indexes for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD PRIMARY KEY (`iddetail_penjualan`),
  ADD KEY `idpenjualan` (`idpenjualan`),
  ADD KEY `idbarang` (`idbarang`);

--
-- Indexes for table `detail_retur`
--
ALTER TABLE `detail_retur`
  ADD PRIMARY KEY (`iddetail_retur`),
  ADD KEY `fk_detail_retur_retur` (`idretur`),
  ADD KEY `fk_detail_retur_detail_penerimaan` (`iddetail_penerimaan`);

--
-- Indexes for table `kartu_stok`
--
ALTER TABLE `kartu_stok`
  ADD PRIMARY KEY (`idkartu_stok`),
  ADD KEY `idbarang` (`idbarang`);

--
-- Indexes for table `margin_penjualan`
--
ALTER TABLE `margin_penjualan`
  ADD PRIMARY KEY (`idmargin_penjualan`),
  ADD KEY `iduser` (`iduser`);

--
-- Indexes for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD PRIMARY KEY (`idpenerimaan`),
  ADD KEY `iduser` (`iduser`),
  ADD KEY `fk_penerimaan_pengadaan` (`idpengadaan`);

--
-- Indexes for table `pengadaan`
--
ALTER TABLE `pengadaan`
  ADD PRIMARY KEY (`idpengadaan`),
  ADD KEY `iduser` (`iduser`),
  ADD KEY `idvendor` (`idvendor`);

--
-- Indexes for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`idpenjualan`),
  ADD KEY `iduser` (`iduser`),
  ADD KEY `idmargin_penjualan` (`idmargin_penjualan`);

--
-- Indexes for table `retur_barang`
--
ALTER TABLE `retur_barang`
  ADD PRIMARY KEY (`idretur`),
  ADD KEY `iduser` (`iduser`),
  ADD KEY `fk_retur_penerimaan` (`idpenerimaan`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`idrole`);

--
-- Indexes for table `satuan`
--
ALTER TABLE `satuan`
  ADD PRIMARY KEY (`idsatuan`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`iduser`),
  ADD KEY `idrole` (`idrole`);

--
-- Indexes for table `vendor`
--
ALTER TABLE `vendor`
  ADD PRIMARY KEY (`idvendor`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `idbarang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  MODIFY `iddetail_penerimaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `detail_pengadaan`
--
ALTER TABLE `detail_pengadaan`
  MODIFY `iddetail_pengadaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  MODIFY `iddetail_penjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `detail_retur`
--
ALTER TABLE `detail_retur`
  MODIFY `iddetail_retur` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kartu_stok`
--
ALTER TABLE `kartu_stok`
  MODIFY `idkartu_stok` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `margin_penjualan`
--
ALTER TABLE `margin_penjualan`
  MODIFY `idmargin_penjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `penerimaan`
--
ALTER TABLE `penerimaan`
  MODIFY `idpenerimaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `pengadaan`
--
ALTER TABLE `pengadaan`
  MODIFY `idpengadaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `idpenjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `retur_barang`
--
ALTER TABLE `retur_barang`
  MODIFY `idretur` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `idrole` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `satuan`
--
ALTER TABLE `satuan`
  MODIFY `idsatuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `iduser` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `vendor`
--
ALTER TABLE `vendor`
  MODIFY `idvendor` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`idsatuan`) REFERENCES `satuan` (`idsatuan`) ON DELETE SET NULL;

--
-- Constraints for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD CONSTRAINT `detail_penerimaan_ibfk_2` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_detail_penerimaan_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`) ON DELETE SET NULL;

--
-- Constraints for table `detail_pengadaan`
--
ALTER TABLE `detail_pengadaan`
  ADD CONSTRAINT `detail_pengadaan_ibfk_1` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_detail_pengadaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`) ON DELETE SET NULL;

--
-- Constraints for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD CONSTRAINT `detail_penjualan_ibfk_1` FOREIGN KEY (`idpenjualan`) REFERENCES `penjualan` (`idpenjualan`) ON DELETE SET NULL,
  ADD CONSTRAINT `detail_penjualan_ibfk_2` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL;

--
-- Constraints for table `detail_retur`
--
ALTER TABLE `detail_retur`
  ADD CONSTRAINT `fk_detail_retur_detail_penerimaan` FOREIGN KEY (`iddetail_penerimaan`) REFERENCES `detail_penerimaan` (`iddetail_penerimaan`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_detail_retur_retur` FOREIGN KEY (`idretur`) REFERENCES `retur_barang` (`idretur`) ON DELETE SET NULL;

--
-- Constraints for table `kartu_stok`
--
ALTER TABLE `kartu_stok`
  ADD CONSTRAINT `kartu_stok_ibfk_1` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL;

--
-- Constraints for table `margin_penjualan`
--
ALTER TABLE `margin_penjualan`
  ADD CONSTRAINT `margin_penjualan_ibfk_1` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL;

--
-- Constraints for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD CONSTRAINT `fk_penerimaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`) ON DELETE SET NULL,
  ADD CONSTRAINT `penerimaan_ibfk_2` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL;

--
-- Constraints for table `pengadaan`
--
ALTER TABLE `pengadaan`
  ADD CONSTRAINT `pengadaan_ibfk_1` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL,
  ADD CONSTRAINT `pengadaan_ibfk_2` FOREIGN KEY (`idvendor`) REFERENCES `vendor` (`idvendor`) ON DELETE SET NULL;

--
-- Constraints for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD CONSTRAINT `penjualan_ibfk_1` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL,
  ADD CONSTRAINT `penjualan_ibfk_2` FOREIGN KEY (`idmargin_penjualan`) REFERENCES `margin_penjualan` (`idmargin_penjualan`) ON DELETE SET NULL;

--
-- Constraints for table `retur_barang`
--
ALTER TABLE `retur_barang`
  ADD CONSTRAINT `fk_retur_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`) ON DELETE SET NULL,
  ADD CONSTRAINT `retur_barang_ibfk_2` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL;

--
-- Constraints for table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_ibfk_1` FOREIGN KEY (`idrole`) REFERENCES `role` (`idrole`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
