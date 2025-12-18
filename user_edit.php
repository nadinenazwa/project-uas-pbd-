<?php
/*
File: user_edit.php
Tujuan: Form untuk mengedit user yang ada
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$id_user_edit = $_GET['id'] ?? null; // Ambil ID dari URL

if (!$id_user_edit) {
    header("Location: user.php"); // Jika tidak ada ID, tendang balik
    exit();
}

// --- LOGIKA UPDATE (JIKA FORM DISUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $idrole = $_POST['idrole'];
    $password = $_POST['password']; // Ambil password dari form

    if (empty($username) || empty($idrole)) {
        $error = "Username dan Role wajib diisi.";
    } else {
        try {
            // Logika Password: Jika password dikosongi, JANGAN di-update
            if (!empty($password)) {
                // Jika password diisi, update passwordnya
                // (PERINGATAN! Ini menyimpan password plaintext - TIDAK AMAN)
                $stmt_update = $pdo->prepare(
                    "UPDATE user SET username = ?, password = ?, idrole = ? 
                     WHERE iduser = ?"
                );
                $stmt_update->execute([$username, $password, $idrole, $id_user_edit]);
            } else {
                // Jika password dikosongi, JANGAN update passwordnya
                $stmt_update = $pdo->prepare(
                    "UPDATE user SET username = ?, idrole = ? 
                     WHERE iduser = ?"
                );
                $stmt_update->execute([$username, $idrole, $id_user_edit]);
            }
            
            header("Location: user.php?message=User (ID: $id_user_edit) berhasil diupdate.");
            exit();

        } catch (PDOException $e) {
            if ($e->getCode() == '1062') { // Error Duplikat
                $error = "Gagal: Username '$username' sudah ada. Silakan pilih username lain.";
            } else {
                $error = "Gagal mengupdate user: " . $e->getMessage();
            }
        }
    }
}

// --- LOGIKA AMBIL DATA (UNTUK MENGISI FORM) ---
try {
    // Ambil data user yang mau diedit
    $stmt_user = $pdo->prepare("SELECT * FROM user WHERE iduser = ?");
    $stmt_user->execute([$id_user_edit]);
    $user = $stmt_user->fetch();

    if (!$user) {
        header("Location: user.php?error=User tidak ditemukan.");
        exit();
    }
    
    // Ambil data Role untuk dropdown
    $role_list = $pdo->query("SELECT * FROM V_RoleAll ORDER BY nama_role")->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <h1>Edit User: <?php echo htmlspecialchars($user['username']); ?></h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="user_edit.php?id=<?php echo $id_user_edit; ?>">
            
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password">
            <small><i>Kosongi jika tidak ingin mengubah password.</i></small>
            
            <label for="idrole">Role:</label>
            <select id="idrole" name="idrole" required>
                <option value="">-- Pilih Role --</option>
                <?php foreach ($role_list as $role): ?>
                    <option value="<?php echo $role['idrole']; ?>" 
                        <?php if ($role['idrole'] == $user['idrole']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($role['nama_role']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" name="update">Update User</button>
            <a href="user.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>