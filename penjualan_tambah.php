<?php
/*
File: penjualan_tambah.php
Tujuan: Langkah 1 - Membuat Header Penjualan (Memanggil SP Header)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$id_user_login = $_SESSION['user_id'];
$error = '';

// --- LOGIKA SUBMIT FORM (PANGGIL SP HEADER) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Tidak insert header di sini, hanya redirect ke detail dengan flag new=1
    header("Location: penjualan_detail.php?new=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Penjualan Baru</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Buat Penjualan Baru (Langkah 1 dari 2)</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="penjualan_tambah.php">
            <p>Klik tombol di bawah untuk mulai membuat Sales Order (SO) baru.</p>
            <p>Kasir akan otomatis diisi sebagai <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>.</p>
            <p>Margin harga akan otomatis diambil dari margin yang sedang 'Aktif'.</p>
            <button type="submit" name="start_so">Buat Penjualan & Isi Barang</button>
            <a href="penjualan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>