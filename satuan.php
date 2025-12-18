<?php
/*
File: satuan.php
Tujuan: Halaman Utama Data Master Satuan (REVISI - DENGAN FILTER VIEW)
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
        $id_satuan_hapus = $_POST['idsatuan'];
        
        $stmt_hapus = $pdo->prepare("DELETE FROM satuan WHERE idsatuan = ?");
        $stmt_hapus->execute([$id_satuan_hapus]);
        
        $message = "Satuan (ID: $id_satuan_hapus) berhasil dihapus.";
        
    } catch (PDOException $e) {
        if ($e->getCode() == '1451') {
            $error = "Gagal Hapus: Satuan (ID: $id_satuan_hapus) sudah dipakai oleh Barang.";
        } else {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// --- LOGIKA TAMPILKAN DATA (REVISI - FILTER VIEW) ---
$filter_status = $_GET['status'] ?? '1'; // Default '1' (Aktif)

try {
    if ($filter_status == '1') {
        // Panggil View Aktif (View ini memfilter status = 1 TINYINT)
        $sql = "SELECT * FROM V_SatuanAktif ORDER BY nama_satuan";
        $stmt = $pdo->query($sql);
    } elseif ($filter_status == '0') {
        // Panggil View All, tapi filter status 0
        $sql = "SELECT * FROM V_SatuanAll WHERE status = 0 ORDER BY nama_satuan";
        $stmt = $pdo->query($sql);
    } else { // Jika filter_status == 'semua'
        // Panggil View All
        $sql = "SELECT * FROM V_SatuanAll ORDER BY nama_satuan";
        $stmt = $pdo->query($sql);
    }
    
    $daftar_satuan = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_SatuanAll. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Satuan</title>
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
        <h1>Data Master - Satuan</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="satuan_tambah.php" class="button-add">+ Tambah Satuan Baru</a>

        <form method="GET" action="satuan.php" class="filter-form">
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
                    <th>Nama Satuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_satuan)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">Data satuan tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_satuan as $satuan): ?>
                <tr>
                    <td><?php echo $satuan['idsatuan']; ?></td>
                    <td><?php echo htmlspecialchars($satuan['nama_satuan']); ?></td>
                    <td><?php echo ($satuan['status'] == 1) ? 'Aktif' : 'Tidak Aktif'; ?></td>
                    <td>
                        <a href="satuan_edit.php?id=<?php echo $satuan['idsatuan']; ?>" class="button-edit">Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus satuan ini?');">
                            <input type="hidden" name="idsatuan" value="<?php echo $satuan['idsatuan']; ?>">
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