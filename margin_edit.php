<?php
/*
File: margin_edit.php
Tujuan: Form untuk mengedit margin yang ada
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$id_user_login = $_SESSION['user_id'];
$error = '';
$id_margin_edit = $_GET['id'] ?? null;

if (!$id_margin_edit) {
    header("Location: margin_penjualan.php"); 
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $persen = $_POST['persen'];
    $status = $_POST['status'];

    if (!is_numeric($persen)) {
        $error = "Persen harus berupa angka.";
    } else {
        try {
            // Trigger trg_BeforeUpdate_MarginPenjualan akan otomatis
            // berjalan jika kita UPDATE status ke '1'
            $stmt_update = $pdo->prepare(
                "UPDATE margin_penjualan SET persen = ?, status = ?, iduser = ?, updated_at = NOW() 
                 WHERE idmargin_penjualan = ?"
            );
            $stmt_update->execute([$persen, $status, $id_user_login, $id_margin_edit]);
            
            header("Location: margin_penjualan.php?message=Margin (ID: $id_margin_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal mengupdate margin: " . $e->getMessage();
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    $stmt_margin = $pdo->prepare("SELECT * FROM margin_penjualan WHERE idmargin_penjualan = ?");
    $stmt_margin->execute([$id_margin_edit]);
    $margin = $stmt_margin->fetch();

    if (!$margin || $margin['status'] == 1) {
        // Jika tidak ditemukan ATAU statusnya SUDAH AKTIF (tidak boleh diedit)
        header("Location: margin_penjualan.php?error=Margin tidak ditemukan atau sedang Aktif.");
        exit();
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Margin</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Edit Margin Penjualan</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="margin_edit.php?id=<?php echo $id_margin_edit; ?>">
            
            <label for="persen">Persen Margin (cth: 15.5):</label>
            <input type="number" step="0.01" id="persen" name="persen" value="<?php echo $margin['persen']; ?>" required>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="0" <?php if ($margin['status'] == 0) echo 'selected'; ?>>Tidak Aktif</option>
                <option value="1" <?php if ($margin['status'] == 1) echo 'selected'; ?>>Aktif</option>
            </select>
            <small><i>Jika Anda set 'Aktif', margin 'Aktif' yang lama akan otomatis 'Tidak Aktif'.</i></small>
            
            <button type="submit" name="update">Update Margin</button>
            <a href="margin_penjualan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>