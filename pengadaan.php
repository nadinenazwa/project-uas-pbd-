<?php
/*
File: pengadaan.php
Tujuan: Halaman Utama Transaksi Pengadaan (Header)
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
        $id_pengadaan_hapus = $_POST['idpengadaan'];
        
        // 1. Hapus detailnya dulu
        $stmt_del_detail = $pdo->prepare("DELETE FROM detail_pengadaan WHERE idpengadaan = ?");
        $stmt_del_detail->execute([$id_pengadaan_hapus]);
        
        // 2. Baru hapus headernya
        $stmt_del_header = $pdo->prepare("DELETE FROM pengadaan WHERE idpengadaan = ?");
        $stmt_del_header->execute([$id_pengadaan_hapus]);
        
        $message = "Pengadaan (ID: $id_pengadaan_hapus) dan detailnya berhasil dihapus.";
        
    } catch (PDOException $e) {
        $error = "Gagal Hapus: Pastikan data penerimaan terkait sudah dihapus. Error: " . $e->getMessage();
    }
}

// --- LOGIKA TAMPILKAN DATA (READ) ---
// (Perintah Dosen: Pakai View V_PengadaanHeader)
try {
    $sql = "SELECT * FROM V_PengadaanHeader ORDER BY tanggal_pengadaan DESC";
    $stmt = $pdo->query($sql);
    $daftar_pengadaan = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_PengadaanHeader. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Pengadaan</title>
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
        <h1>Transaksi - Pengadaan (PO)</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="pengadaan_tambah.php" class="button-add">+ Buat Pengadaan Baru</a>

        <h2>Daftar Pengadaan (Header)</h2>

        <table>
            <thead>
                <tr>
                    <th>ID PO</th>
                    <th>Tanggal</th>
                    <th>Vendor</th>
                    <th>Dibuat Oleh</th>
                    <th>Total Nilai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_pengadaan)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Belum ada data pengadaan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_pengadaan as $po): ?>
                <tr>
                    <td><?php echo $po['idpengadaan']; ?></td>
                    <td><?php echo date('d M Y, H:i', strtotime($po['tanggal_pengadaan'])); ?></td>
                    <td><?php echo htmlspecialchars($po['nama_vendor']); ?></td>
                    <td><?php echo htmlspecialchars($po['dibuat_oleh']); ?></td>
                    <td>Rp <?php echo number_format($po['total_nilai']); ?></td>
                    <td>
                        <?php 
                            if ($po['status'] == '1') {
                                echo 'Selesai (Final)';
                            } else if ($po['status'] == '0') {
                                echo 'Draft (Belum Selesai)';
                            } else {
                                echo htmlspecialchars($po['status']);
                            }
                        ?>
                    </td>
                    <td>
                        <a href="pengadaan_detail.php?id=<?php echo $po['idpengadaan']; ?>" class="button-edit">
                            <?php echo ($po['status'] == '0') ? 'Isi/Edit Detail' : 'Lihat Detail'; ?>
                        </a>
                        
                        <?php if ($po['status'] == '0'): // Hanya bisa hapus jika masih draft ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus PO ini?');">
                            <input type="hidden" name="idpengadaan" value="<?php echo $po['idpengadaan']; ?>">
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