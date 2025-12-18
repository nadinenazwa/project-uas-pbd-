<?php
/*
File: role_edit.php
Tujuan: Form untuk mengedit role yang ada
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$id_role_edit = $_GET['id'] ?? null; // Ambil ID dari URL

if (!$id_role_edit) {
    header("Location: role.php"); 
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_role = $_POST['nama_role'];

    if (empty($nama_role)) {
        $error = "Nama Role wajib diisi.";
    } else {
        try {
            $stmt_update = $pdo->prepare(
                "UPDATE role SET nama_role = ? WHERE idrole = ?"
            );
            $stmt_update->execute([$nama_role, $id_role_edit]);
            
            header("Location: role.php?message=Role (ID: $id_role_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            $error = "Gagal mengupdate role: " . $e->getMessage();
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    $stmt_role = $pdo->prepare("SELECT * FROM role WHERE idrole = ?");
    $stmt_role->execute([$id_role_edit]);
    $role = $stmt_role->fetch();

    if (!$role) {
        header("Location: role.php?error=Role tidak ditemukan.");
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
    <title>Edit Role</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Edit Role: <?php echo htmlspecialchars($role['nama_role']); ?></h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="role_edit.php?id=<?php echo $id_role_edit; ?>">
            
            <label for="nama_role">Nama Role:</label>
            <input type="text" id="nama_role" name="nama_role" value="<?php echo htmlspecialchars($role['nama_role']); ?>" required>
            
            <button type="submit" name="update">Update Role</button>
            <a href="role.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>