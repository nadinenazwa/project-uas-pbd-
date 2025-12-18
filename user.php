<?php
/*
File: user.php
Tujuan: Halaman Utama Data Master User (List, Search, Delete)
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
        $id_user_hapus = $_POST['iduser'];
        
        // Cek agar user tidak bisa hapus diri sendiri
        if ($id_user_hapus == $_SESSION['user_id']) {
            throw new Exception("Anda tidak bisa menghapus akun Anda sendiri.");
        }

        $stmt_hapus = $pdo->prepare("DELETE FROM user WHERE iduser = ?");
        $stmt_hapus->execute([$id_user_hapus]);
        
        $message = "User (ID: $id_user_hapus) berhasil dihapus.";
        
    } catch (PDOException $e) {
        if ($e->getCode() == '1451') {
            $error = "Gagal Hapus: User (ID: $id_user_hapus) sudah pernah dipakai di transaksi (Pengadaan, Penjualan, dll).";
        } else {
            $error = "Error: " . $e->getMessage();
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// --- LOGIKA TAMPILKAN DATA (READ) ---
$search_nama = $_GET['search_nama'] ?? '';
$sql_where = "";

if (!empty($search_nama)) {
    $sql_where = " WHERE username LIKE ?"; // 'username' adalah dari View
}

// (Perintah Dosen: Pakai View V_UserAll)
try {
    $sql = "SELECT * FROM V_UserAll " . $sql_where . " ORDER BY iduser DESC";
    $stmt = $pdo->prepare($sql);
    
    if (!empty($search_nama)) {
        $stmt->execute(["%$search_nama%"]);
    } else {
        $stmt->execute();
    }
    
    $daftar_user = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ERROR: Tidak bisa mengambil data dari V_UserAll. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - User</title>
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
        <h1>Data Master - User</h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <a href="user_tambah.php" class="button-add">+ Tambah User Baru</a>

        <form method="GET" action="user.php" class="filter-form">
            <div>
                <label>Cari Username:</label>
                <input type="text" name="search_nama" value="<?php echo htmlspecialchars($search_nama); ?>">
            </div>
            <button type="submit">Cari</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_user)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">Data user tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($daftar_user as $user): ?>
                <tr>
                    <td><?php echo $user['iduser']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['nama_role']); ?></td>
                    <td>
                        <a href="user_edit.php?id=<?php echo $user['iduser']; ?>" class="button-edit">Edit</a>
                        
                        <?php if ($user['iduser'] != $_SESSION['user_id']): // Jangan tampilkan tombol Hapus untuk diri sendiri ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus user ini?');">
                            <input type="hidden" name="iduser" value="<?php echo $user['iduser']; ?>">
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