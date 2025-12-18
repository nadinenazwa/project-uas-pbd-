<?php
/*
File: vendor_edit.php
Tujuan: Form untuk mengedit vendor yang ada
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$id_vendor_edit = $_GET['id'] ?? null; // Ambil ID dari URL

if (!$id_vendor_edit) {
    header("Location: vendor.php"); // Jika tidak ada ID, tendang balik
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_vendor = $_POST['nama_vendor'];
    $badan_hukum = $_POST['badan_hukum'];
    $status = $_POST['status']; // Kita butuh status di form edit

    if (empty($nama_vendor) || empty($badan_hukum)) {
        $error = "Nama dan Badan Hukum wajib diisi.";
    } else {
        try {
            $stmt_update = $pdo->prepare(
                "UPDATE vendor SET nama_vendor = ?, badan_hukum = ?, status = ?
                 WHERE idvendor = ?"
            );
            $stmt_update->execute([$nama_vendor, $badan_hukum, $status, $id_vendor_edit]);
            
            header("Location: vendor.php?message=Vendor (ID: $id_vendor_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal mengupdate vendor: " . $e->getMessage();
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    // Ambil data vendor yang mau diedit
    $stmt_vendor = $pdo->prepare("SELECT * FROM vendor WHERE idvendor = ?");
    $stmt_vendor->execute([$id_vendor_edit]);
    $vendor = $stmt_vendor->fetch();

    if (!$vendor) {
        // Jika ID tidak ditemukan
        header("Location: vendor.php?error=Vendor tidak ditemukan.");
        exit();
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Vendor</title>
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
        <h1>Edit Vendor: <?php echo htmlspecialchars($vendor['nama_vendor']); ?></h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="vendor_edit.php?id=<?php echo $id_vendor_edit; ?>">
            
            <label for="nama_vendor">Nama Vendor:</label>
            <input type="text" id="nama_vendor" name="nama_vendor" value="<?php echo htmlspecialchars($vendor['nama_vendor']); ?>" required>
            
            <label for="badan_hukum">Badan Hukum:</label>
            <select id="badan_hukum" name="badan_hukum" required>
                <option value="PT" <?php if ($vendor['badan_hukum'] == 'PT') echo 'selected'; ?>>PT</option>
                <option value="CV" <?php if ($vendor['badan_hukum'] == 'CV') echo 'selected'; ?>>CV</option>
                <option value="UD" <?php if ($vendor['badan_hukum'] == 'UD') echo 'selected'; ?>>UD</option>
                <option value="Lainnya" <?php if ($vendor['badan_hukum'] == 'Lainnya') echo 'selected'; ?>>Lainnya</option>
            </select>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="1" <?php if ($vendor['status'] == '1') echo 'selected'; ?>>Aktif</option>
                <option value="0" <?php if ($vendor['status'] == '0') echo 'selected'; ?>>Tidak Aktif</option>
            </select>

            <button type="submit" name="update">Update Vendor</button>
            <a href="vendor.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>