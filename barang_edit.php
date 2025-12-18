<?php
/*
File: barang_edit.php
Tujuan: Form untuk mengedit barang yang ada
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$message = '';
$id_barang_edit = $_GET['id'] ?? null; // Ambil ID dari URL

if (!$id_barang_edit) {
    header("Location: barang.php"); // Jika tidak ada ID, tendang balik
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];
    $jenis = $_POST['jenis'];
    $status = $_POST['status']; // Kita butuh status di form edit

    if (empty($nama) || empty($idsatuan) || empty($harga) || empty($jenis)) {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            $stmt_update = $pdo->prepare(
                "UPDATE barang SET jenis = ?, nama = ?, idsatuan = ?, status = ?, harga = ?
                 WHERE idbarang = ?"
            );
            $stmt_update->execute([$jenis, $nama, $idsatuan, $status, $harga, $id_barang_edit]);
            
            header("Location: barang.php?message=Barang (ID: $id_barang_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal mengupdate barang: " . $e->getMessage();
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    // Ambil data barang yang mau diedit
    $stmt_barang = $pdo->prepare("SELECT * FROM barang WHERE idbarang = ?");
    $stmt_barang->execute([$id_barang_edit]);
    $barang = $stmt_barang->fetch();

    if (!$barang) {
        // Jika ID tidak ditemukan
        header("Location: barang.php?error=Barang tidak ditemukan.");
        exit();
    }
    
    // Ambil data satuan untuk dropdown
    $satuan_list = $pdo->query("SELECT * FROM V_SatuanAktif ORDER BY nama_satuan")->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang</title>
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
        <h1>Edit Barang: <?php echo htmlspecialchars($barang['nama']); ?></h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="barang_edit.php?id=<?php echo $id_barang_edit; ?>">
            <label for="nama">Nama Barang:</label>
            <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($barang['nama']); ?>" required>
            
            <label for="harga">Harga Modal (Beli):</label>
            <input type="number" id="harga" name="harga" value="<?php echo $barang['harga']; ?>" required>

            <label for="idsatuan">Satuan:</label>
            <select id="idsatuan" name="idsatuan" required>
                <option value="">-- Pilih Satuan --</option>
                <?php foreach ($satuan_list as $satuan): ?>
                    <option value="<?php echo $satuan['idsatuan']; ?>" 
                        <?php if ($satuan['idsatuan'] == $barang['idsatuan']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($satuan['nama_satuan']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jenis">Jenis Barang:</label>
            <select id="jenis" name="jenis" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="B" <?php if ($barang['jenis'] == 'B') echo 'selected'; ?>>Bahan</option>
                <option value="P" <?php if ($barang['jenis'] == 'P') echo 'selected'; ?>>Produk</option>
            </select>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="1" <?php if ($barang['status'] == 1) echo 'selected'; ?>>Aktif</option>
                <option value="0" <?php if ($barang['status'] == 0) echo 'selected'; ?>>Tidak Aktif</option>
            </select>

            <button type="submit" name="update">Update Barang</button>
            <a href="barang.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>