<?php
/*
File: role_tambah.php
Tujuan: Form untuk menambah role baru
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
    $nama_role = $_POST['nama_role'];
    
    if (empty($nama_role)) {
        $error = "Nama Role wajib diisi.";
    } else {
        try {
            $stmt_insert = $pdo->prepare("INSERT INTO role (nama_role) VALUES (?)");
            $stmt_insert->execute([$nama_role]);
            
            header("Location: role.php?message=Role baru ($nama_role) berhasil ditambahkan.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal menambah role: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Role</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Tambah Role Baru</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="role_tambah.php">
            <label for="nama_role">Nama Role:</label>
            <input type="text" id="nama_role" name="nama_role" required>
            
            <button type="submit" name="create">Simpan Role</button>
            <a href="role.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>