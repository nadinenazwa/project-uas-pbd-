<?php
/*
File: role.php
Tujuan: Halaman Utama Data Master Role (List, Search, Delete)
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
        $id_role_hapus = $_POST['idrole'];
        
        $stmt_hapus = $pdo->prepare("DELETE FROM role WHERE idrole = ?");
        $stmt_hapus->execute([$id_role_hapus]);
        
        $message = "Role (ID: $id_role_hapus) berhasil dihapus.";
        
    } catch (PDOException $e) {
        if ($e->getCode() == '1451') {
            $error = "Gagal Hapus: Role (ID: $id_role_hapus) sudah dipakai oleh User.";
        } else {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// --- LOGIKA TAMPILKAN DATA (READ) ---
$search_nama = $_GET['search_nama'] ?? '';
$sql_where = "";

if (!empty($search_nama)) {
    $sql_where = " WHERE nama_role LIKE ?";
}

// (Perintah Dosen: Pakai View V_RoleAll)
try {
    $sql = "SELECT * FROM V_RoleAll " . $sql_where . " ORDER BY idrole DESC";
    $stmt = $pdo->prepare($sql);
    
    if (!empty($search_nama)) {
        $stmt->execute(["%$search_nama%"]);
    } else {
        $stmt->execute();
    }
    
    $daftar_role = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_RoleAll. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Role</title>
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
        <h1>Data Master - Role</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="role_tambah.php" class="button-add">+ Tambah Role Baru</a>

        <form method="GET" action="role.php" class="filter-form">
            <div>
                <label>Cari Nama Role:</label>
                <input type="text" name="search_nama" value="<?php echo htmlspecialchars($search_nama); ?>">
            </div>
            <button type="submit">Cari</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_role)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center;">Data role tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_role as $role): ?>
                <tr>
                    <td><?php echo $role['idrole']; ?></td>
                    <td><?php echo htmlspecialchars($role['nama_role']); ?></td>
                    <td>
                        <a href="role_edit.php?id=<?php echo $role['idrole']; ?>" class="button-edit">Edit</a>
                        
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus role ini?');">
                            <input type="hidden" name="idrole" value="<?php echo $role['idrole']; ?>">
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