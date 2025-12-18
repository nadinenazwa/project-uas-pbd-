<?php
/*
File: penerimaan_tambah.php
Tujuan: Langkah 1 - Membuat Header Penerimaan (Memanggil SP Header)
*/

session_start();
include 'db.php';

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$id_user_login = $_SESSION['user_id'];
$error = '';

// --- Ambil data PO yang sudah 'Selesai' (status '1')
//     DAN masih ada barang yang belum diterima semua (sisa > 0)
try {
    $sql = "
        SELECT p.*, v.nama_vendor
        FROM pengadaan p
        JOIN vendor v ON p.idvendor = v.idvendor
        WHERE p.status = '1'
        AND EXISTS (
            SELECT 1 FROM detail_pengadaan dp
            LEFT JOIN (
                SELECT pr.idpengadaan, dpr.idbarang, SUM(dpr.jumlah_terima) AS total_terima
                FROM penerimaan pr
                JOIN detail_penerimaan dpr ON pr.idpenerimaan = dpr.idpenerimaan
                GROUP BY pr.idpengadaan, dpr.idbarang
            ) diterima
            ON dp.idpengadaan = diterima.idpengadaan AND dp.idbarang = diterima.idbarang
            WHERE dp.idpengadaan = p.idpengadaan
            AND (COALESCE(diterima.total_terima,0) < dp.jumlah)
        )
        ORDER BY p.timestamp DESC
    ";
    $daftar_po = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    die("Error: Tidak bisa mengambil data PO. " . $e->getMessage());
}

// --- LOGIKA SUBMIT FORM (PANGGIL SP HEADER) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengadaan = $_POST['idpengadaan'];
    if (empty($id_pengadaan)) {
        $error = "PO (Pengadaan) wajib dipilih.";
    } else {
        // Langsung redirect ke penerimaan_detail.php tanpa insert header
        header("Location: penerimaan_detail.php?po=" . $id_pengadaan);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Penerimaan Baru</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="sidebar">
        </div>

    <div class="main-content">
        <h1>Buat Penerimaan Baru (Langkah 1 dari 2)</h1>

        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="penerimaan_tambah.php">
            <p>Pilih Purchase Order (PO) yang sudah difinalisasi untuk dicatat penerimaan barangnya.</p>
            
            <label for="idpengadaan">Pilih PO (Pengadaan):</label>
            <select id="idpengadaan" name="idpengadaan" required>
                <option value="">-- Pilih PO --</option>
                <?php if (empty($daftar_po)): ?>
                    <option value="" disabled>Tidak ada PO yang siap diterima</option>
                <?php endif; ?>
                <?php foreach ($daftar_po as $po): ?>
                    <option value="<?php echo $po['idpengadaan']; ?>">
                        PO #<?php echo $po['idpengadaan']; ?> - (<?php echo htmlspecialchars($po['nama_vendor']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <br>
            <button type="submit" name="create_header">Lanjut: Catat Barang Diterima</button>
            <a href="penerimaan.php" class="button-secondary">Batal</a>
        </form>
    </div>
    
    <script src="script.js"></script>
</body>
</html>