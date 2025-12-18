<?php
/*
File: margin_tambah.php
Tujuan: Form untuk menambah margin baru
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id_user_login = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $persen = $_POST['persen'];
    $status = $_POST['status']; // 1 = Aktif, 0 = Tidak Aktif

    if (!is_numeric($persen)) {
        $error = "Persen harus berupa angka.";
    } else {
        try {
            // Jika user memilih 'Aktif', jalankan TRG_BeforeUpdate_MarginPenjualan
            // dengan cara UPDATE semua jadi 0 dulu
            if ($status == 1) {
                $pdo->exec("UPDATE margin_penjualan SET status = 0");
            }
            
            // INSERT data baru
            $stmt_insert = $pdo->prepare(
                "INSERT INTO margin_penjualan (persen, status, iduser, created_at, updated_at) 
                 VALUES (?, ?, ?, NOW(), NOW())"
            );
            $stmt_insert->execute([$persen, $status, $id_user_login]);
            
            header("Location: margin_penjualan.php?message=Margin baru ($persen%) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal menambah margin: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Margin</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Tambah Margin Penjualan Baru</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="margin_tambah.php">
            <label for="persen">Persen Margin (cth: 15.5):</label>
            <input type="number" step="0.01" id="persen" name="persen" required>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="0">Tidak Aktif</option>
                <option value="1">Aktif</option>
            </select>
            <small><i>Jika Anda set 'Aktif', margin 'Aktif' yang lama akan otomatis 'Tidak Aktif'.</i></small>
            
            <button type="submit" name="create">Simpan Margin</button>
            <a href="margin_penjualan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>