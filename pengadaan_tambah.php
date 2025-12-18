<?php
/*
File: pengadaan_tambah.php
Tujuan: Langkah 1 - Membuat Header Pengadaan (Memanggil SP Header)
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$id_user_login = $_SESSION['user_id']; // Ambil ID user dari session
$error = '';

// --- Ambil data Vendor Aktif (Perintah Dosen: Pakai View) ---
try {
    $vendors = $pdo->query("SELECT * FROM V_VendorAktif ORDER BY nama_vendor")->fetchAll();
} catch (PDOException $e) {
    die("Error: Tidak bisa mengambil V_VendorAktif. " . $e->getMessage());
}

// --- LOGIKA SUBMIT FORM (PANGGIL SP HEADER) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_vendor = $_POST['idvendor'];
    
    if (empty($id_vendor)) {
        $error = "Vendor wajib dipilih.";
    } else {
        // Langsung redirect ke pengadaan_detail.php tanpa insert header
        header("Location: pengadaan_detail.php?vendor=" . $id_vendor);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pengadaan Baru</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Buat Pengadaan Baru (Langkah 1 dari 2)</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="pengadaan_tambah.php">
            <p>Silakan pilih vendor untuk memulai Purchase Order (PO) baru.</p>
            
            <label for="idvendor">Pilih Vendor:</label>
            <select id="idvendor" name="idvendor" required>
                <option value="">-- Pilih Vendor --</option>
                <?php foreach ($vendors as $vendor): ?>
                    <option value="<?php echo $vendor['idvendor']; ?>">
                        <?php echo htmlspecialchars($vendor['nama_vendor']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <br>
            <button type="submit" name="create_header">Lanjut: Isi Barang</button>
            <a href="pengadaan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>