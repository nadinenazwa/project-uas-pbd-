<?php
/*
File: penjualan.php
Tujuan: Halaman Utama Transaksi Penjualan (Header)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';

// --- LOGIKA HAPUS (DELETE) ---
if (isset($_POST['delete'])) {
    try {
        $id_penjualan_hapus = $_POST['idpenjualan'];
        
        // 1. Hapus detailnya dulu
        $stmt_del_detail = $pdo->prepare("DELETE FROM detail_penjualan WHERE idpenjualan = ?");
        $stmt_del_detail->execute([$id_penjualan_hapus]);
        
        // 2. Baru hapus headernya
        $stmt_del_header = $pdo->prepare("DELETE FROM penjualan WHERE idpenjualan = ?");
        $stmt_del_header->execute([$id_penjualan_hapus]);
        
        $message = "Penjualan (ID: $id_penjualan_hapus) dan detailnya berhasil dihapus.";
        
    } catch (PDOException $e) {
        $error = "Gagal Hapus: " . $e->getMessage();
    }
}

// --- LOGIKA TAMPILKAN DATA (READ) ---
// (Perintah Dosen: Pakai View V_PenjualanHeader)
try {
    $sql = "SELECT * FROM V_PenjualanHeader ORDER BY tanggal_penjualan DESC";
    $stmt = $pdo->query($sql);
    $daftar_penjualan = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_PenjualanHeader. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Penjualan</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>

    <div class="sidebar">
        <h2>Menu</h2>
        <p class="welcome-msg">Selamat datang, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</p>
        
        <ul>
            <li><a href="index.php">🏠 Dashboard</a></li>
            
            <li class="dropdown">
                <a href="#" class="dropbtn">Data Master</a>
                <div class="dropdown-content">
                    <a href="barang.php">Barang</a>
                    <a href="vendor.php">Vendor</a>
                    <a href="satuan.php">Satuan</a>
                    <a href="user.php">User</a>
                    <a href="role.php">Role</a>
                    <a href="margin_penjualan.php">Margin Penjualan</a>
                </div>
            </li>

            <li class="dropdown active"> <a href="#" class="dropbtn">Transaksi</a>
                <div class="dropdown-content" style="display: block;">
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
        <h1>Transaksi - Penjualan (SO)</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="penjualan_tambah.php" class="button-add">+ Buat Penjualan Baru</a>

        <h2>Daftar Penjualan (Header)</h2>

        <table>
            <thead>
                <tr>
                    <th>ID SO</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th>Margin (%)</th>
                    <th>Total Nilai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_penjualan)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada data penjualan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_penjualan as $so): ?>
                <tr>
                    <td><?php echo $so['idpenjualan']; ?></td>
                    <td><?php echo date('d M Y, H:i', strtotime($so['tanggal_penjualan'])); ?></td>
                    <td><?php echo htmlspecialchars($so['kasir']); ?></td>
                    <td><?php echo $so['margin_persen']; ?>%</td>
                    <td>Rp <?php echo number_format($so['total_nilai']); ?></td>
                    <td>
                        <a href="penjualan_detail.php?id=<?php echo $so['idpenjualan']; ?>" class="button-edit">
                            Lihat/Isi Detail
                        </a>
                        
                        <?php if ($so['total_nilai'] == 0): // Hanya bisa hapus jika masih 0 (Draft) ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus SO ini?');">
                            <input type="hidden" name="idpenjualan" value="<?php echo $so['idpenjualan']; ?>">
                            <button type="submit" name="delete" class="button-delete">Hapus</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <script src="script.js"></script>
</body>
</html>