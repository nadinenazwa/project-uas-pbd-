<?php
/*
File: index.php
Tujuan: Halaman dashboard utama
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? 'User';

// --- Panggil SP Dashboard (sp_GetDashboardSummary) ---
try {
    $stmt_summary = $pdo->prepare("CALL sp_GetDashboardSummary()");
    $stmt_summary->execute();
    $summary = $stmt_summary->fetch();
    $stmt_summary->closeCursor();
    
} catch (PDOException $e) {
    // Jika SP belum ada, buat data palsu
    $summary = ['total_barang' => 'N/A', 'total_vendor' => 'N/A', 'penjualan_bulan_ini' => 'N/A'];
    $dashboard_error = "Error: SP 'sp_GetDashboardSummary' tidak ditemukan. " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        /* Style khusus untuk widget dashboard */
        .dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }
        .widget {
            background: #f9f9f9;
            border: 1px solid #eee;
            border-left: 5px solid #FFB6C1; /* Soft Pink */
            padding: 20px;
            border-radius: 8px;
        }
        .widget h3 {
            margin: 0 0 10px 0; font-size: 18px; color: #555;
        }
        .widget-value {
            font-size: 32px;
            font-weight: bold;
            color: #D9534F; /* Merah */
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Menu</h2>
        <p class="welcome-msg">Selamat datang, <?php echo htmlspecialchars($username); ?>!</p>
        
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
        <h1>Dashboard</h1>
        
        <?php if (isset($dashboard_error)): ?>
            <p class="message-error"><?php echo $dashboard_error; ?></p>
        <?php endif; ?>

        <div class="dashboard-widgets">
            <div class="widget">
                <h3>Total Barang</h3>
                <p class="widget-value"><?php echo $summary['total_barang']; ?></p>
            </div>
            <div class="widget">
                <h3>Total Vendor</h3>
                <p class="widget-value"><?php echo $summary['total_vendor']; ?></p>
            </div>
            <div class="widget">
                <h3>Penjualan Bulan Ini</h3>
                <p class="widget-value">Rp <?php echo number_format($summary['penjualan_bulan_ini'] ?? 0); ?></p>
            </div>
        </div>
        
    </div>
    
    <script src="script.js"></script>
</body>
</html>