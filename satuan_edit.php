<?php
/*
File: satuan_edit.php
Tujuan: Form untuk mengedit satuan yang ada
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$id_satuan_edit = $_GET['id'] ?? null; // Ambil ID dari URL

if (!$id_satuan_edit) {
    header("Location: satuan.php"); 
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_satuan = $_POST['nama_satuan'];
    $status = $_POST['status'];

    if (empty($nama_satuan)) {
        $error = "Nama Satuan wajib diisi.";
    } else {
        try {
            $stmt_update = $pdo->prepare(
                "UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?"
            );
            $stmt_update->execute([$nama_satuan, $status, $id_satuan_edit]);
            
            header("Location: satuan.php?message=Satuan (ID: $id_satuan_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal mengupdate satuan: " . $e->getMessage();
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    $stmt_satuan = $pdo->prepare("SELECT * FROM satuan WHERE idsatuan = ?");
    $stmt_satuan->execute([$id_satuan_edit]);
    $satuan = $stmt_satuan->fetch();

    if (!$satuan) {
        header("Location: satuan.php?error=Satuan tidak ditemukan.");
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
    <title>Edit Satuan</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Edit Satuan: <?php echo htmlspecialchars($satuan['nama_satuan']); ?></h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="satuan_edit.php?id=<?php echo $id_satuan_edit; ?>">
            
            <label for="nama_satuan">Nama Satuan:</label>
            <input type="text" id="nama_satuan" name="nama_satuan" value="<?php echo htmlspecialchars($satuan['nama_satuan']); ?>" required>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="1" <?php if ($satuan['status'] == 1) echo 'selected'; ?>>Aktif</option>
                <option value="0" <?php if ($satuan['status'] == 0) echo 'selected'; ?>>Tidak Aktif</option>
            </select>
            
            <button type="submit" name="update">Update Satuan</button>
            <a href="satuan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>