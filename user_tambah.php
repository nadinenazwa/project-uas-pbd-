<?php
/*
File: user_tambah.php
Tujuan: Form untuk menambah user baru
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';

// Ambil data Role untuk dropdown (Perintah Dosen: Pakai View)
try {
    $role_list = $pdo->query("SELECT * FROM V_RoleAll ORDER BY nama_role")->fetchAll();
} catch (PDOException $e) {
    die("Error: Tidak bisa mengambil data V_RoleAll. " . $e->getMessage());
}


// --- LOGIKA TAMBAH (CREATE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $idrole = $_POST['idrole'];
    
    if (empty($username) || empty($password) || empty($idrole)) {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            // (PERINGATAN! Ini menyimpan password plaintext - TIDAK AMAN)
            // Ganti ini dengan password_hash() jika dosenmu sudah mengizinkan
            
            $stmt_insert = $pdo->prepare(
                "INSERT INTO user (username, password, idrole) 
                 VALUES (?, ?, ?)"
            );
            $stmt_insert->execute([$username, $password, $idrole]);
            
            header("Location: user.php?message=User baru ($username) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            if ($e->getCode() == '1062') { // Error Duplikat
                $error = "Gagal: Username '$username' sudah ada. Silakan pilih username lain.";
            } else {
                $error = "Gagal menambah user: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah User</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        <p class="welcome-msg">Selamat datang, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</p>
        <ul>
            <li><a href="index.php">🏠 Dashboard</a></li>
            <li class="dropdown active">
                <a href="#" class="dropbtn">Data Master</a>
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
        <h1>Tambah User Baru</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="user_tambah.php">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            
            <label for="idrole">Role:</label>
            <select id="idrole" name="idrole" required>
                <option value="">-- Pilih Role --</option>
                <?php foreach ($role_list as $role): ?>
                    <option value="<?php echo $role['idrole']; ?>">
                        <?php echo htmlspecialchars($role['nama_role']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" name="create">Simpan User</button>
            <a href="user.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>