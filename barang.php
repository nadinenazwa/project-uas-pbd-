<?php
/*
File: barang.php
Tujuan: Halaman Utama Data Master Barang (REVISI - DENGAN FILTER VIEW)
*/

session_start();
include 'db.php'; // Koneksi PDO

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';

// --- LOGIKA HAPUS (DELETE) ---
if (isset($_POST['delete'])) {
    try {
        $id_barang_hapus = $_POST['idbarang'];
        $stmt_hapus = $pdo->prepare("DELETE FROM barang WHERE idbarang = ?");
        $stmt_hapus->execute([$id_barang_hapus]);
        $message = "Barang (ID: $id_barang_hapus) berhasil dihapus.";
    } catch (PDOException $e) {
        if ($e->getCode() == '1451') {
            $error = "Gagal Hapus: Barang (ID: $id_barang_hapus) sudah pernah dipakai di transaksi.";
        } else { $error = "Error: " . $e->getMessage(); }
    }
}

// --- LOGIKA TAMPILKAN DATA (REVISI - FILTER VIEW) ---
// (Perintah Dosen: Tampilan default adalah 'Aktif')
$filter_status = $_GET['status'] ?? '1'; // Default '1' (Aktif)

try {
    if ($filter_status == '1') {
        // Panggil View Aktif
        $sql = "SELECT * FROM V_BarangAktif ORDER BY nama_barang";
        $stmt = $pdo->query($sql);
    } elseif ($filter_status == '0') {
        // Panggil View All, tapi filter status 0
        $sql = "SELECT * FROM V_BarangAll WHERE status = 0 ORDER BY nama_barang";
        $stmt = $pdo->query($sql);
    } else { // Jika filter_status == 'semua'
        // Panggil View All
        $sql = "SELECT * FROM V_BarangAll ORDER BY nama_barang";
        $stmt = $pdo->query($sql);
    }
    
    $daftar_barang = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data barang. " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Barang</title>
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
        <h1>Data Master - Barang</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="barang_tambah.php" class="button-add">+ Tambah Barang Baru</a>

        <form method="GET" action="barang.php" class="filter-form">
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
                    <th>Nama Barang</th>
                    <th>Satuan</th>
                    <th>Harga Modal</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_barang)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Tidak ada barang dengan status yang dipilih.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_barang as $barang): ?>
                <tr>
                    <td><?php echo $barang['idbarang']; ?></td>
                    <td><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
                    <td><?php echo htmlspecialchars($barang['nama_satuan']); ?></td>
                    <td><?php echo number_format($barang['harga']); ?></td>
                    <td>
                        <?php
                        // Panggil Function Stok
                        try {
                            $stmt_stok = $pdo->prepare("SELECT fn_GetStokTerkini(?)");
                            $stmt_stok->execute([$barang['idbarang']]);
                            echo $stmt_stok->fetchColumn();
                        } catch (PDOException $e) { echo "Err"; }
                        ?>
                    </td>
                    <td><?php echo ($barang['status'] == 1) ? 'Aktif' : 'Tidak Aktif'; ?></td>
                    <td>
                        <a href="barang_edit.php?id=<?php echo $barang['idbarang']; ?>" class="button-edit">Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin?');">
                            <input type="hidden" name="idbarang" value="<?php echo $barang['idbarang']; ?>">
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