<?php
/*
File: satuan_tambah.php
Tujuan: Form untuk menambah satuan baru
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';

// --- LOGIKA TAMBAH (CREATE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_satuan = $_POST['nama_satuan'];
    
    if (empty($nama_satuan)) {
        $error = "Nama Satuan wajib diisi.";
    } else {
        try {
            // INSERT biasa, status otomatis '1' (Aktif) dari DEFAULT database
            $stmt_insert = $pdo->prepare("INSERT INTO satuan (nama_satuan) VALUES (?)");
            $stmt_insert->execute([$nama_satuan]);
            
            header("Location: satuan.php?message=Satuan baru ($nama_satuan) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal menambah satuan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Satuan</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Tambah Satuan Baru</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="satuan_tambah.php">
            <label for="nama_satuan">Nama Satuan (Cth: Kg, Pcs, Liter):</label>
            <input type="text" id="nama_satuan" name="nama_satuan" required>
            
            <button type="submit" name="create">Simpan Satuan</button>
            <a href="satuan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>