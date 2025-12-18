<?php
/*
File: penerimaan.php
Tujuan: Halaman Utama Transaksi Penerimaan (Header)
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';

// --- LOGIKA HAPUS (DELETE) ---
if (isset($_POST['delete'])) {
    try {
        $id_penerimaan_hapus = $_POST['idpenerimaan'];
        
        // 1. Hapus detailnya dulu
        // (Perhatian: Ini TIDAK akan mengembalikan stok! Logika Retur beda lagi)
        $stmt_del_detail = $pdo->prepare("DELETE FROM detail_penerimaan WHERE idpenerimaan = ?");
        $stmt_del_detail->execute([$id_penerimaan_hapus]);
        
        // 2. Baru hapus headernya
        $stmt_del_header = $pdo->prepare("DELETE FROM penerimaan WHERE idpenerimaan = ?");
        $stmt_del_header->execute([$id_penerimaan_hapus]);
        
        $message = "Penerimaan (ID: $id_penerimaan_hapus) dan detailnya berhasil dihapus.";
        
    } catch (PDOException $e) {
        $error = "Gagal Hapus: " . $e->getMessage();
    }
}

// --- LOGIKA TAMPILKAN DATA (READ) ---
try {
    $sql = "SELECT 
                pr.idpenerimaan,
                pr.create_at AS tanggal_penerimaan,
                pr.idpengadaan,
                u.username AS diterima_oleh,
                pr.status
            FROM penerimaan pr
            JOIN user u ON pr.iduser = u.iduser
            ORDER BY pr.create_at DESC";
            
    $stmt = $pdo->query($sql);
    $daftar_penerimaan = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data penerimaan. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Penerimaan</title>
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
        <h1>Transaksi - Penerimaan Barang</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="penerimaan_tambah.php" class="button-add">+ Buat Penerimaan Baru</a>
        
        <h2>Daftar Penerimaan (Header)</h2>

        <table>
            <thead>
                <tr>
                    <th>ID Penerimaan</th>
                    <th>ID PO</th>
                    <th>Tanggal</th>
                    <th>Diterima Oleh</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_penerimaan)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada data penerimaan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_penerimaan as $pr): ?>
                <tr>
                    <td><?php echo $pr['idpenerimaan']; ?></td>
                    <td><?php echo $pr['idpengadaan']; ?></td>
                    <td><?php echo date('d M Y, H:i', strtotime($pr['tanggal_penerimaan'])); ?></td>
                    <td><?php echo htmlspecialchars($pr['diterima_oleh']); ?></td>
                    <td>
                        <?php 
                            if ($pr['status'] == '1') {
                                echo 'Selesai';
                            } else if ($pr['status'] == '0') {
                                echo 'Proses (Draft)';
                            } else {
                                echo htmlspecialchars($pr['status']);
                            }
                        ?>
                    </td>
                    <td>
                        <a href="penerimaan_detail.php?id=<?php echo $pr['idpenerimaan']; ?>" class="button-edit">
                            <?php echo ($pr['status'] == '0') ? 'Isi/Edit Detail' : 'Lihat Detail'; ?>
                        </a>
                        
                        <?php if ($pr['status'] == '0'): // Hanya bisa hapus jika masih draft ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus? Ini akan hapus semua detail penerimaan.');">
                            <input type="hidden" name="idpenerimaan" value="<?php echo $pr['idpenerimaan']; ?>">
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