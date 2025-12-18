<?php
/*
File: penjualan_detail.php
Tujuan: Langkah 2 & 3 - Mengisi/Edit Detail & Finalisasi (Panggil SP Detail & SP Finalize)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';

$id_penjualan = $_GET['id'] ?? null;
$is_new = isset($_GET['new']) && $_GET['new'] == '1';

if (!$id_penjualan && !$is_new) {
    header("Location: penjualan.php?error=ID Penjualan tidak valid.");
    exit();
}

// --- ROLLBACK HEADER JIKA BELUM ADA DETAIL DAN USER BATAL ---
if (isset($_GET['batal']) && $_GET['batal'] == '1') {
    $stmt_cek = $pdo->prepare("SELECT COUNT(*) FROM detail_penjualan WHERE idpenjualan = ?");
    $stmt_cek->execute([$id_penjualan]);
    $jumlah_detail = $stmt_cek->fetchColumn();
    if ($jumlah_detail == 0) {
        $stmt_del = $pdo->prepare("DELETE FROM penjualan WHERE idpenjualan = ?");
        $stmt_del->execute([$id_penjualan]);
        
        // Reset auto_increment jika tabel kosong
        $stmt_cek2 = $pdo->query("SELECT COUNT(*) FROM penjualan");
        if ($stmt_cek2->fetchColumn() == 0) {
            $pdo->query("ALTER TABLE penjualan AUTO_INCREMENT = 1");
        }
    }
    header("Location: penjualan.php");
    exit();
}

// --- LOGIKA FORM (TAMBAH DETAIL / FINALISASI) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- A. Logika Tambah Detail Barang (Panggil SP Detail) ---
    if (isset($_POST['tambah_detail'])) {
        $idbarang = $_POST['idbarang'];
        $jumlah = $_POST['jumlah'];

        if (empty($idbarang) || empty($jumlah) || $jumlah <= 0) {
            $error = "Barang dan Jumlah (harus > 0) wajib diisi.";
        } else {
            try {
                // Jika ini pembuatan SO baru (belum ada header), insert header + detail sekaligus
                if ($is_new && !$id_penjualan) {
                    $pdo->beginTransaction();
                    // Insert header (ambil margin aktif di SP)
                    $stmt = $pdo->prepare("CALL sp_InsertPenjualan_Header(?)");
                    $stmt->execute([$_SESSION['user_id']]);
                    $result = $stmt->fetch();
                    $id_penjualan_baru = $result['idpenjualan_baru'];
                    $stmt->closeCursor();
                    // Insert detail
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPenjualan_Detail(?, ?, ?)");
                    $stmt_detail->execute([$id_penjualan_baru, $idbarang, $jumlah]);
                    $stmt_detail->closeCursor();
                    $pdo->commit();
                    $message = "Barang berhasil ditambahkan ke SO.";
                    header("Location: penjualan_detail.php?id=$id_penjualan_baru&message=" . urlencode($message));
                    exit;
                } else {
                    // Sudah ada header, proses seperti biasa
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPenjualan_Detail(?, ?, ?)");
                    $stmt_detail->execute([$id_penjualan, $idbarang, $jumlah]);
                    $stmt_detail->closeCursor();
                    $message = "Barang berhasil ditambahkan ke SO.";
                    header("Location: penjualan_detail.php?id=$id_penjualan&message=" . urlencode($message));
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                // Cek jika error-nya adalah dari function fn_AmbilHargaJual_Otomatis
                if (strpos($e->getMessage(), 'fn_ambil_harga_beli_terakhir') !== false || strpos($e->getMessage(), 'returned NULL') !== false) {
                     $error = "Gagal: Barang ini belum punya harga modal (belum pernah diterima/dibeli).";
                } else if (strpos($e->getMessage(), 'V_MarginAktif') !== false || strpos($e->getMessage(), 'returned NULL') !== false) {
                    $error = "Gagal: Tidak ada Margin Penjualan yang 'Aktif'. Harap set 1 margin di Data Master.";
                } else {
                    $error = "Gagal menambah detail: " . $e->getMessage();
                }
            }
        }
    }
    
    // --- B. Logika Finalisasi SO (Panggil SP Finalize) ---
    if (isset($_POST['finalisasi'])) {
        try {
            // Panggil SP 'sp_FinalizePenjualan'
            $stmt_final = $pdo->prepare("CALL sp_FinalizePenjualan(?)");
            $stmt_final->execute([$id_penjualan]);
            $stmt_final->closeCursor();
            
            header("Location: penjualan.php?message=SO (ID: $id_penjualan) berhasil difinalisasi.");
            exit;
            
        } catch (PDOException $e) {
            $error = "Gagal finalisasi: " . $e->getMessage();
        }
    }
    
    // --- C. Logika Hapus Detail Barang (Biasa) ---
    if (isset($_POST['hapus_detail'])) {
        $iddetail = $_POST['iddetail'];
        $subtotal_detail = $_POST['subtotal_detail']; // Ambil subtotal yg dihapus
        
        try {
            // 1. Hapus dari detail
            $stmt_del = $pdo->prepare("DELETE FROM detail_penjualan WHERE iddetail_penjualan = ?");
            $stmt_del->execute([$iddetail]);
            
            // 2. Update (kurangi) subtotal di header
            $stmt_update_header = $pdo->prepare(
                "UPDATE penjualan SET subtotal_nilai = subtotal_nilai - ? WHERE idpenjualan = ?"
            );
            $stmt_update_header->execute([$subtotal_detail, $id_penjualan]);
            
            $message = "Detail barang berhasil dihapus.";
            header("Location: penjualan_detail.php?id=$id_penjualan&message=" . urlencode($message));
            exit;
            
        } catch (PDOException $e) {
            $error = "Gagal hapus detail: " . $e->getMessage();
        }
    }
}



// --- AMBIL DATA UNTUK TAMPILAN (READ) ---
if ($id_penjualan) {
    try {
        // Ambil data Header Penjualan (dari V_PenjualanHeader)
        $stmt_header = $pdo->prepare("SELECT * FROM V_PenjualanHeader WHERE idpenjualan = ?");
        $stmt_header->execute([$id_penjualan]);
        $so_header = $stmt_header->fetch();

        if (!$so_header) {
            throw new Exception("Header Penjualan (ID: $id_penjualan) tidak ditemukan.");
        }
        // Ambil data Detail Penjualan (dari V_DetailPenjualanLengkap)
        $stmt_detail = $pdo->prepare("SELECT * FROM V_DetailPenjualanLengkap WHERE idpenjualan = ?");
        $stmt_detail->execute([$id_penjualan]);
        $so_detail = $stmt_detail->fetchAll();
        // Ambil daftar Barang Aktif untuk dropdown (dari V_BarangAktif)
        $barang_list = $pdo->query("SELECT * FROM V_BarangAktif ORDER BY nama_barang")->fetchAll();
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
    // Cek apakah SO sudah Selesai (Final)
    $is_finalized = ($so_header['total_nilai'] > 0);
} else {
    // Belum ada header, siapkan barang_list saja
    $so_header = null;
    $so_detail = [];
    $barang_list = $pdo->query("SELECT * FROM V_BarangAktif ORDER BY nama_barang")->fetchAll();
    $is_finalized = false;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan SO #<?php echo $id_penjualan; ?></title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .so-info { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .so-info p { margin-bottom: 5px; }
        .so-info strong { color: #333; }
        .form-final { background: #dff0d8; border: 1px solid #d6e9c6; }
        .form-final button { background-color: #4CAF50; }
        .form-final button:hover { background-color: #45a049; }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <h2>Menu</h2>
        </div>

    <div class="main-content">
        <a href="penjualan.php" class="button-secondary" style="float: right;">&laquo; Kembali ke Daftar SO</a>
        <?php if ($id_penjualan): ?>
        <a href="penjualan_detail.php?id=<?php echo $id_penjualan; ?>&batal=1" class="button-secondary" style="float: right; margin-right: 10px;">Batal & Hapus Header</a>
        <?php endif; ?>
        <h1>Detail Penjualan SO <?php echo $id_penjualan ? ("#" . $so_header['idpenjualan']) : "(Baru)"; ?></h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($id_penjualan && $so_header): ?>
        <div class="so-info">
            <p><strong>Kasir:</strong> <?php echo htmlspecialchars($so_header['kasir']); ?></p>
            <p><strong>Tanggal:</strong> <?php echo date('d M Y, H:i', strtotime($so_header['tanggal_penjualan'])); ?></p>
            <p><strong>Margin:</strong> <?php echo $so_header['margin_persen']; ?>% (Otomatis)</p>
            <p><strong>Status:</strong> <?php echo $is_finalized ? 'Selesai (Final)' : 'Draft (Belum Selesai)'; ?></p>
            <hr style="margin: 10px 0;">
            <p><strong>Subtotal (Sementara): Rp <?php 
                $subtotal_sementara = 0;
                foreach($so_detail as $detail) { $subtotal_sementara += $detail['subtotal']; }
                echo number_format($subtotal_sementara);
            ?></strong></p>
        </div>
        <?php endif; ?>

        <?php if (!$is_finalized): // Tampilkan form ini HANYA JIKA status masih 'Draft' ?>
        <h2>Tambah Barang (Otomatis Ambil Harga)</h2>
        <form method="POST" action="penjualan_detail.php<?php echo $id_penjualan ? ('?id=' . $id_penjualan) : '?new=1'; ?>">
            
            <label for="idbarang">Barang:</label>
            <select id="idbarang" name="idbarang" required>
                <option value="">-- Pilih Barang --</option>
                <?php foreach ($barang_list as $barang): ?>
                    <option value="<?php echo $barang['idbarang']; ?>">
                        <?php echo htmlspecialchars($barang['nama_barang']); ?> 
                        (Stok: <?php 
                            // Panggil fn_GetStokTerkini di sini
                            try {
                                $stmt_stok = $pdo->prepare("SELECT fn_GetStokTerkini(?)");
                                $stmt_stok->execute([$barang['idbarang']]);
                                echo $stmt_stok->fetchColumn();
                            } catch (PDOException $e) { echo 'N/A'; }
                        ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="jumlah">Jumlah Jual:</label>
            <input type="number" id="jumlah" name="jumlah" required>
            
            <small><i>Harga jual & subtotal akan dihitung otomatis oleh SP/Function.</i></small>

            <button type="submit" name="tambah_detail">Tambah Barang</button>
        </form>
        <?php endif; ?>


        <h2>Daftar Barang di SO Ini</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan (Otomatis)</th>
                    <th>Sub Total (Otomatis)</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($so_detail)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada barang di SO ini.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($so_detail as $detail): ?>
                <tr>
                    <td><?php echo $detail['iddetail_penjualan']; ?></td>
                    <td><?php echo htmlspecialchars($detail['nama_barang']); ?></td>
                    <td><?php echo $detail['jumlah']; ?></td>
                    <td>Rp <?php echo number_format($detail['harga_satuan']); ?></td>
                    <td>Rp <?php echo number_format($detail['subtotal']); ?></td>
                    <td>
                        <?php if (!$is_finalized): // Hanya bisa hapus jika masih 'Draft' ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus barang ini dari SO?');">
                            <input type="hidden" name="iddetail" value="<?php echo $detail['iddetail_penjualan']; ?>">
                            <input type="hidden" name="subtotal_detail" value="<?php echo $detail['subtotal']; ?>">
                            <button type="submit" name="hapus_detail" class="button-delete">Hapus</button>
                        </form>
                        <?php else: echo 'Final'; endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!$is_finalized && !empty($so_detail)): // Tampilkan tombol Finalisasi HANYA JIKA masih 'Draft' DAN sudah ada isinya ?>
        <form method="POST" action="penjualan_detail.php?id=<?php echo $id_penjualan; ?>" class="form-final" onsubmit="return confirm('Anda yakin ingin memfinalisasi SO ini?');">
            <h2>Finalisasi Penjualan</h2>
            <p>Total SO (sebelum PPN): Rp <?php echo number_format($subtotal_sementara); ?></p>
            <p>Setelah difinalisasi, PPN (10%) dan Total Akhir akan dihitung.</p>
            <button type="submit" name="finalisasi">Kunci dan Finalisasi SO Ini</button>
        </form>
        <?php endif; ?>

    </div>
    
    <script src="script.js"></script>
</body>
</html>