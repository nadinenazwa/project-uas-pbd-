<?php
/*
File: vendor.php
Tujuan: Halaman Utama Data Master Vendor (REVISI - DENGAN FILTER VIEW)
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? ''; // Untuk notifikasi
$error = '';

// --- LOGIKA HAPUS (DELETE) ---
if (isset($_POST['delete'])) {
    try {
        $id_vendor_hapus = $_POST['idvendor'];
        
        $stmt_hapus = $pdo->prepare("DELETE FROM vendor WHERE idvendor = ?");
        $stmt_hapus->execute([$id_vendor_hapus]);
        
        $message = "Vendor (ID: $id_vendor_hapus) berhasil dihapus.";
        
    } catch (PDOException $e) {
        if ($e->getCode() == '1451') {
            $error = "Gagal Hapus: Vendor (ID: $id_vendor_hapus) sudah pernah dipakai di tabel Pengadaan.";
        } else {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// --- LOGIKA TAMPILKAN DATA (REVISI - FILTER VIEW) ---
$filter_status = $_GET['status'] ?? '1'; // Default '1' (Aktif)

try {
    if ($filter_status == '1') {
        // Panggil View Aktif (View ini memfilter status = '1' CHAR)
        $sql = "SELECT * FROM V_VendorAktif ORDER BY nama_vendor";
        $stmt = $pdo->query($sql);
    } elseif ($filter_status == '0') {
        // Panggil View All, tapi filter status '0'
        $sql = "SELECT * FROM V_VendorAll WHERE status = '0' ORDER BY nama_vendor";
        $stmt = $pdo->query($sql);
    } else { // Jika filter_status == 'semua'
        // Panggil View All
        $sql = "SELECT * FROM V_VendorAll ORDER BY nama_vendor";
        $stmt = $pdo->query($sql);
    }
    
    $daftar_vendor = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data V_VendorAll. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Vendor</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>

    <div class="sidebar">
        <h2>Menu</h2>
        <p class="welcome-msg">Selamat datang, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</p>
        <ul>
            <li><a href="index.php">🏠 Dashboard</a></li>
            <li class="dropdown active"> <a href="#" class="dropbtn">Data Master</a>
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
        <h1>Data Master - Vendor</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="vendor_tambah.php" class="button-add">+ Tambah Vendor Baru</a>

        <form method="GET" action="vendor.php" class="filter-form">
            <div>
                <label>Tampilkan Status:</label>
                <select name="status" onchange="this.form.submit()">
                    <option value="1" <?php if ($filter_status == '1') echo 'selected'; ?>>Aktif (Default)</option>
                    <option value="0" <?php if ($filter_status == '0') echo 'selected'; ?>>Tidak Aktif</option>
                    <option value="semua" <?php if ($filter_status == 'semua') echo 'selected'; ?>>Semua</option>
                </select>
            </div>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Vendor</th>
                    <th>Badan Hukum</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_vendor)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">Data vendor tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_vendor as $vendor): ?>
                <tr>
                    <td><?php echo $vendor['idvendor']; ?></td>
                    <td><?php echo htmlspecialchars($vendor['nama_vendor']); ?></td>
                    <td><?php echo htmlspecialchars($vendor['badan_hukum']); ?></td>
                    <td><?php echo ($vendor['status'] == '1') ? 'Aktif' : 'Tidak Aktif'; ?></td>
                    <td>
                        <a href="vendor_edit.php?id=<?php echo $vendor['idvendor']; ?>" class="button-edit">Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus vendor ini?');">
                            <input type="hidden" name="idvendor" value="<?php echo $vendor['idvendor']; ?>">
                            <button type="submit" name="delete" class="button-delete">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <script src="script.js"></script>
</body>
</html>