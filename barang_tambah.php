<?php
/*
File: barang_tambah.php
Tujuan: Form untuk menambah barang baru
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$message = '';

// Ambil data satuan untuk dropdown (Perintah Dosen: Pakai View)
try {
    $satuan_list = $pdo->query("SELECT * FROM V_SatuanAktif ORDER BY nama_satuan")->fetchAll();
} catch (PDOException $e) {
    die("Error: Tidak bisa mengambil data V_SatuanAktif. " . $e->getMessage());
}


// --- LOGIKA TAMBAH (CREATE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];
    $jenis = $_POST['jenis'];

    // Validasi sederhana
    if (empty($nama) || empty($idsatuan) || empty($harga) || empty($jenis)) {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            // Ini INSERT biasa, BUKAN SP (karena Data Master)
            // Kolom 'status' tidak perlu diisi, akan otomatis '1' (Aktif)
            // sesuai DEFAULT yang kita atur di database.
            $stmt_insert = $pdo->prepare(
                "INSERT INTO barang (jenis, nama, idsatuan, harga) 
                 VALUES (?, ?, ?, ?)"
            );
            $stmt_insert->execute([$jenis, $nama, $idsatuan, $harga]);
            
            // Redirect kembali ke halaman daftar dengan pesan sukses
            header("Location: barang.php?message=Barang baru ($nama) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal menambah barang: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang</title>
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
        <h1>Tambah Barang Baru</h1>
        <p>Halaman ini untuk menambah data barang baru ke database.</p>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="barang_tambah.php">
            <label for="nama">Nama Barang:</label>
            <input type="text" id="nama" name="nama" required>
            
            <label for="harga">Harga Modal (Beli):</label>
            <input type="number" id="harga" name="harga" required>

            <label for="idsatuan">Satuan:</label>
            <select id="idsatuan" name="idsatuan" required>
                <option value="">-- Pilih Satuan --</option>
                <?php foreach ($satuan_list as $satuan): ?>
                    <option value="<?php echo $satuan['idsatuan']; ?>">
                        <?php echo htmlspecialchars($satuan['nama_satuan']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jenis">Jenis Barang:</label>
            <select id="jenis" name="jenis" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="B">Bahan</option>
                <option value="P">Produk</option>
            </select>
            
            <button type="submit" name="create">Simpan Barang</button>
            <a href="barang.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>