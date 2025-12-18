<?php
/*
File: vendor_tambah.php
Tujuan: Form untuk menambah vendor baru
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';

// --- LOGIKA TAMBAH (CREATE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_vendor = $_POST['nama_vendor'];
    $badan_hukum = $_POST['badan_hukum'];
    
    if (empty($nama_vendor) || empty($badan_hukum)) {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            // INSERT biasa, BUKAN SP (karena Data Master)
            // Kolom 'status' otomatis '1' (Aktif) dari DEFAULT database
            $stmt_insert = $pdo->prepare(
                "INSERT INTO vendor (nama_vendor, badan_hukum) 
                 VALUES (?, ?)"
            );
            $stmt_insert->execute([$nama_vendor, $badan_hukum]);
            
            header("Location: vendor.php?message=Vendor baru ($nama_vendor) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal menambah vendor: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Vendor</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        <p class="welcome-msg">Selamat datang, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</p>
        <ul>
            <li><a href="index.php">🏠 Dashboard</a></li>
            <li class="dropdown active">
                <a href="#" class="dropbtn">Data Master</a>
                <div class="dropdown-content" style="display: block;">
                    <a href="barang.php">Barang</a>
                    <a href="vendor.php">Vendor</a>
                    <a href="satuan.php">Satuan</a>
                    <a href="user.php">User</a>
                    <a href="role.php">Role</a>
                    <a href="margin_penjualan.php">Margin Penjualan</a>
                </div>
            </li>
            <li class="dropdown">
                <a href="#" class="dropbtn">Transaksi</a>
                <div class="dropdown-content">
                    <a href="pengadaan.php">Pengadaan (PO)</a>
                    <a href="penerimaan.php">Penerimaan</a>
                    <a href="penjualan.php">Penjualan (SO)</a>
                    <a href="kartu_stok.php">Kartu Stok</a>
                </div>
            </li>
        </ul>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <div class="main-content">
        <h1>Tambah Vendor Baru</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="vendor_tambah.php">
            <label for="nama_vendor">Nama Vendor:</label>
            <input type="text" id="nama_vendor" name="nama_vendor" required>
            
            <label for="badan_hukum">Badan Hukum:</label>
            <select id="badan_hukum" name="badan_hukum" required>
                <option value="">-- Pilih Badan Hukum --</option>
                <option value="PT">PT</option>
                <option value="CV">CV</option>
                <option value="UD">UD</option>
                <option value="Lainnya">Lainnya</option>
            </select>
            
            <button type="submit" name="create">Simpan Vendor</button>
            <a href="vendor.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>