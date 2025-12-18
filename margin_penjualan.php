<?php
/*
File: margin_penjualan.php
Tujuan: Halaman Utama Margin Penjualan (REVISI - DENGAN FILTER VIEW)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';

// --- LOGIKA TAMPILKAN DATA (REVISI - FILTER VIEW) ---
$filter_status = $_GET['status'] ?? '1'; // Default '1' (Aktif)

try {
    if ($filter_status == '1') {
        // Panggil View Aktif (View ini memfilter status = 1 TINYINT)
        $sql = "SELECT * FROM V_MarginAktif ORDER BY created_at DESC";
        $stmt = $pdo->query($sql);
    } elseif ($filter_status == '0') {
        // Panggil View All, tapi filter status 0
        $sql = "SELECT * FROM V_MarginAll WHERE status = 0 ORDER BY created_at DESC";
        $stmt = $pdo->query($sql);
    } else { // Jika filter_status == 'semua'
        // Panggil View All
        $sql = "SELECT * FROM V_MarginAll ORDER BY created_at DESC";
        $stmt = $pdo->query($sql);
    }
    
    $daftar_margin = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_MarginAll. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Margin Penjualan</title>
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
        <h1>Data Master - Margin Penjualan</h1>
        <p>Hanya 1 margin yang bisa "Aktif" dalam satu waktu. Mengaktifkan margin baru akan otomatis menonaktifkan margin lama (diatur oleh Trigger).</p>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="margin_tambah.php" class="button-add">+ Tambah Margin Baru</a>

        <form method="GET" action="margin_penjualan.php" class="filter-form">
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
                    <th>Persen (%)</th>
                    <th>Ditetapkan Oleh</th>
                    <th>Waktu Dibuat</th>
                    <th>Waktu Diupdate</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_margin)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Data margin tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>
                
                <?php foreach ($daftar_margin as $margin): ?>
                <tr>
                    <td><?php echo $margin['idmargin_penjualan']; ?></td>
                    <td><?php echo $margin['persen']; ?>%</td>
                    <td><?php echo htmlspecialchars($margin['ditetapkan_oleh']); ?></td>
                    <td><?php echo $margin['created_at']; ?></td>
                    <td><?php echo $margin['updated_at']; ?></td>
                    <td><?php echo ($margin['status'] == 1) ? 'Aktif' : 'Tidak Aktif'; ?></td>
                    <td>
                        <?php if ($margin['status'] == 0): // Hanya bisa edit jika TIDAK AKTIF ?>
                        <a href="margin_edit.php?id=<?php echo $margin['idmargin_penjualan']; ?>" class="button-edit">Edit/Aktifkan</a>
                        <?php else: ?>
                        (Sedang Aktif)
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