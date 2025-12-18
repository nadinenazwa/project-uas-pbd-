<?php
/*
File: kartu_stok.php
Tujuan: Halaman Laporan (Read-Only) Kartu Stok
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// --- LOGIKA AMBIL DATA (READ) ---
try {
    // 1. Ambil daftar barang untuk filter
    $barang_list = $pdo->query("SELECT * FROM V_BarangAll ORDER BY nama_barang")->fetchAll();
    
    // 2. Logika Filter
    $id_barang_filter = $_GET['idbarang'] ?? null;
    $params = [];
    $sql_where = "";

    if (!empty($id_barang_filter)) {
        $sql_where = " WHERE idbarang = ?";
        $params[] = $id_barang_filter;
    }

    // 3. Ambil data stok (dari VIEW BARU)
    $sql = "SELECT * FROM V_KartuStokLengkap" . $sql_where . " ORDER BY tanggal_transaksi DESC, idkartu_stok DESC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $kartu_stok = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data kartu stok. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Kartu Stok</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .info-box { background: #fff0f5; border-left: 5px solid #FFB6C1; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .stok-highlight { font-size: 20px; font-weight: bold; color: #D9534F; }
    </style>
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
        <h1>Laporan Kartu Stok</h1>
        <form method="GET" action="kartu_stok.php" class="filter-form">
            <div>
                <label>Filter berdasarkan Barang:</label>
                <select name="idbarang" onchange="this.form.submit()">
                    <option value="">-- Tampilkan Semua Riwayat --</option>
                    <?php foreach ($barang_list as $barang): ?>
                    <option value="<?php echo $barang['idbarang']; ?>" 
                        <?php if ($id_barang_filter == $barang['idbarang']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($barang['nama_barang']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <?php if (!empty($id_barang_filter)): ?>
            <div class="po-info"> <?php
                // Panggil Function Stok Terkini
                $stmt_stok = $pdo->prepare("SELECT fn_GetStokTerkini(?)");
                $stmt_stok->execute([$id_barang_filter]);
                $stok_terkini = $stmt_stok->fetchColumn();
                ?>
                <p>Stok Terkini (dihitung oleh `fn_GetStokTerkini`): 
                    <span class="stok-highlight"><?php echo $stok_terkini; ?></span>
                </p>
            </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID Stok</th>
                    <th>Tanggal</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Masuk</th>
                    <th>Keluar</th>
                    <th>Stok Akhir</th>
                    <th>ID Ref.</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kartu_stok)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">
                            <?php if (!empty($id_barang_filter)): ?>
                                Tidak ada riwayat stok untuk barang ini.
                            <?php else: ?>
                                Belum ada riwayat transaksi stok.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($kartu_stok as $ks): ?>
                <tr>
                    <td><?php echo $ks['idkartu_stok']; ?></td>
                    <td><?php echo date('d M Y, H:i:s', strtotime($ks['tanggal_transaksi'])); ?></td>
                    <td><?php echo htmlspecialchars($ks['nama_barang']); ?></td>
                    <td>
                        <?php 
                            if ($ks['jenis_transaksi'] == 'P') echo 'Penerimaan';
                            else if ($ks['jenis_transaksi'] == 'J') echo 'Penjualan';
                            else echo htmlspecialchars($ks['jenis_transaksi']);
                        ?>
                    </td>
                    <td><?php echo $ks['masuk']; ?></td>
                    <td><?php echo $ks['keluar']; ?></td>
                    <td><strong><?php echo $ks['saldo_akhir']; ?></strong></td>
                    <td><?php echo $ks['id_referensi']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <script src="script.js"></script>
</body>
</html>