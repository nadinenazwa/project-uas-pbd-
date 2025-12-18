<?php
/*
File: pengadaan_detail.php
Tujuan: Langkah 2 - (REVISI: Autofill & HARGA TERKUNCI)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';
$id_pengadaan = $_GET['id'] ?? null;
$id_vendor = $_GET['vendor'] ?? null;
$id_user_login = $_SESSION['user_id'];

if (!$id_pengadaan && !$id_vendor) {
    header("Location: pengadaan.php?error=ID Pengadaan tidak valid.");
    exit();
}

// --- ROLLBACK HEADER JIKA BELUM ADA DETAIL DAN USER BATAL ---
if (isset($_GET['batal']) && $_GET['batal'] == '1') {
    $stmt_cek = $pdo->prepare("SELECT COUNT(*) FROM detail_pengadaan WHERE idpengadaan = ?");
    $stmt_cek->execute([$id_pengadaan]);
    $jumlah_detail = $stmt_cek->fetchColumn();
    if ($jumlah_detail == 0) {
        $stmt_del = $pdo->prepare("DELETE FROM pengadaan WHERE idpengadaan = ?");
        $stmt_del->execute([$id_pengadaan]);
        
        // Reset auto_increment jika tabel kosong
        $stmt_cek2 = $pdo->query("SELECT COUNT(*) FROM pengadaan");
        if ($stmt_cek2->fetchColumn() == 0) {
            $pdo->query("ALTER TABLE pengadaan AUTO_INCREMENT = 1");
        }
    }
    header("Location: pengadaan.php");
    exit();
}

// --- LOGIKA FORM (TAMBAH DETAIL / FINALISASI) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_detail'])) {
        $idbarang = $_POST['idbarang'];
        $harga_satuan = $_POST['harga_satuan'];
        $jumlah = $_POST['jumlah'];

        if (empty($idbarang) || $harga_satuan === '' || empty($jumlah) || $jumlah <= 0) {
            $error = "Barang, Harga (otomatis), dan Jumlah (harus > 0) tidak boleh kosong.";
        } else {
            try {
                // Jika belum ada id_pengadaan, insert header + detail sekaligus
                if (!$id_pengadaan && $id_vendor) {
                    $pdo->beginTransaction();
                    // Insert header
                    $stmt = $pdo->prepare("CALL sp_InsertPengadaan_Header(?, ?)");
                    $stmt->execute([$id_user_login, $id_vendor]);
                    $result = $stmt->fetch();
                    $id_pengadaan_baru = $result['idpengadaan_baru'];
                    $stmt->closeCursor();
                    // Insert detail
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPengadaan_Detail(?, ?, ?, ?)");
                    $stmt_detail->execute([$id_pengadaan_baru, $idbarang, $harga_satuan, $jumlah]);
                    $stmt_detail->closeCursor();
                    $pdo->commit();
                    $message = "Barang berhasil ditambahkan ke PO.";
                    header("Location: pengadaan_detail.php?id=$id_pengadaan_baru&message=" . urlencode($message));
                    exit;
                } else {
                    // Sudah ada id_pengadaan, proses seperti biasa
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPengadaan_Detail(?, ?, ?, ?)");
                    $stmt_detail->execute([$id_pengadaan, $idbarang, $harga_satuan, $jumlah]);
                    $stmt_detail->closeCursor();
                    $message = "Barang berhasil ditambahkan ke PO.";
                    header("Location: pengadaan_detail.php?id=$id_pengadaan&message=" . urlencode($message));
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Gagal menambah detail: " . $e->getMessage();
            }
        }
    }
    
    // --- B. Logika Finalisasi PO (Panggil SP Finalize) ---
    if (isset($_POST['finalisasi'])) {
        try {
            $stmt_final = $pdo->prepare("CALL sp_FinalizePengadaan(?)");
            $stmt_final->execute([$id_pengadaan]);
            $stmt_final->closeCursor();
            
            header("Location: pengadaan.php?message=PO (ID: $id_pengadaan) berhasil difinalisasi.");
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
            $stmt_del = $pdo->prepare("DELETE FROM detail_pengadaan WHERE iddetail_pengadaan = ?");
            $stmt_del->execute([$iddetail]);
            
            // 2. Update (kurangi) subtotal di header
            $stmt_update_header = $pdo->prepare(
                "UPDATE pengadaan SET subtotal_nilai = subtotal_nilai - ? WHERE idpengadaan = ?"
            );
            $stmt_update_header->execute([$subtotal_detail, $id_pengadaan]);
            
            $message = "Detail barang berhasil dihapus.";
            header("Location: pengadaan_detail.php?id=$id_pengadaan&message=" . urlencode($message));
            exit;
            
        } catch (PDOException $e) {
            $error = "Gagal hapus detail: " . $e->getMessage();
        }
    }
}

// --- AMBIL DATA UNTUK TAMPILAN (READ) ---
if ($id_pengadaan) {
    try {
        // Ambil data Header Pengadaan (dari V_PengadaanHeader)
        $stmt_header = $pdo->prepare("SELECT * FROM V_PengadaanHeader WHERE idpengadaan = ?");
        $stmt_header->execute([$id_pengadaan]);
        $po_header = $stmt_header->fetch();

        if (!$po_header) {
            throw new Exception("Header Pengadaan (ID: $id_pengadaan) tidak ditemukan.");
        }
        // Ambil data Detail Pengadaan (dari V_DetailPengadaanLengkap)
        $stmt_detail = $pdo->prepare("SELECT * FROM V_DetailPengadaanLengkap WHERE idpengadaan = ?");
        $stmt_detail->execute([$id_pengadaan]);
        $po_detail = $stmt_detail->fetchAll();
        // Ambil daftar Barang Aktif untuk dropdown (dari V_BarangAktif)
        $barang_list = $pdo->query("SELECT * FROM V_BarangAktif ORDER BY nama_barang")->fetchAll();
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
    $is_finalized = ($po_header['status'] == '1');
} else {
    // Belum ada header, siapkan barang_list saja
    $po_header = null;
    $po_detail = [];
    $barang_list = $pdo->query("SELECT * FROM V_BarangAktif ORDER BY nama_barang")->fetchAll();
    $is_finalized = false;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengadaan PO #<?php echo $id_pengadaan; ?></title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .po-info { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .po-info p { margin-bottom: 5px; }
        .po-info strong { color: #333; }
        .form-final { background: #dff0d8; border: 1px solid #d6e9c6; }
        .form-final button { background-color: #4CAF50; }
        .form-final button:hover { background-color: #45a049; }
        
        /* Style untuk input yang terkunci */
        input[readonly] {
            background-color: #eee; /* Abu-abu */
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        </div>

    <div class="main-content">

        <a href="pengadaan.php" class="button-secondary" style="float: right;">&laquo; Kembali ke Daftar PO</a>
        <?php if ($id_pengadaan): ?>
        <a href="pengadaan_detail.php?id=<?php echo $id_pengadaan; ?>&batal=1" class="button-secondary" style="float: right; margin-right: 10px;">Batal & Hapus Header</a>
        <?php endif; ?>
        <h1>Detail Pengadaan PO <?php echo $id_pengadaan ? ("#" . $po_header['idpengadaan']) : "(Baru)"; ?></h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($id_pengadaan && $po_header): ?>
        <div class="po-info">
            <p><strong>Vendor:</strong> <?php echo htmlspecialchars($po_header['nama_vendor']); ?></p>
            <p><strong>Dibuat Oleh:</strong> <?php echo htmlspecialchars($po_header['dibuat_oleh']); ?></p>
            <p><strong>Tanggal:</strong> <?php echo date('d M Y, H:i', strtotime($po_header['tanggal_pengadaan'])); ?></p>
            <p><strong>Status:</strong> <?php echo ($is_finalized) ? 'Selesai (Final)' : 'Draft (Belum Selesai)'; ?></p>
            <hr style="margin: 10px 0;">
            <p><strong>Subtotal (Sementara): Rp <?php 
                $subtotal_sementara = 0;
                foreach($po_detail as $detail) { $subtotal_sementara += $detail['sub_total']; }
                echo number_format($subtotal_sementara);
            ?></strong></p>
        </div>
        <?php endif; ?>

        <?php if (!$is_finalized): // Tampilkan form ini HANYA JIKA status masih 'Draft' ?>
        <h2>Tambah Barang ke PO</h2>
        <form method="POST" action="pengadaan_detail.php<?php echo $id_pengadaan ? ('?id=' . $id_pengadaan) : ('?vendor=' . $id_vendor); ?>">
            
            <label for="idbarang">Barang:</label>
            <select id="idbarang" name="idbarang" required onchange="autofillHargaBeli(this)">
                <option value="">-- Pilih Barang --</option>
                <?php foreach ($barang_list as $barang): ?>
                    <option value="<?php echo $barang['idbarang']; ?>" 
                            data-harga="<?php echo $barang['harga']; ?>">
                        <?php echo htmlspecialchars($barang['nama_barang']); ?> (Harga Modal Terakhir: Rp <?php echo number_format($barang['harga']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="harga_satuan">Harga Satuan Beli (Otomatis):</label>
            <input type="number" id="harga_satuan" name="harga_satuan" required readonly>
            <small><i>Harga otomatis terisi dari harga modal terakhir di tabel barang.</i></small>
            
            <label for="jumlah">Jumlah:</label>
            <input type="number" id="jumlah" name="jumlah" required>

            <button type="submit" name="tambah_detail">Tambah Barang</button>
        </form>
        <?php endif; ?>


        <h2>Daftar Barang di PO Ini</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>Nama Barang</th>
                    <th>Satuan</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th>Sub Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($po_detail as $detail): ?>
                <tr>
                    <td><?php echo $detail['iddetail_pengadaan']; ?></td>
                    <td><?php echo htmlspecialchars($detail['nama_barang']); ?></td>
                    <td><?php echo htmlspecialchars($detail['nama_satuan']); ?></td>
                    <td><?php echo $detail['jumlah']; ?></td>
                    <td>Rp <?php echo number_format($detail['harga_satuan']); ?></td>
                    <td>Rp <?php echo number_format($detail['sub_total']); ?></td>
                    <td>
                        <?php if (!$is_finalized): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus barang ini dari PO?');">
                            <input type="hidden" name="iddetail" value="<?php echo $detail['iddetail_pengadaan']; ?>">
                            <input type="hidden" name="subtotal_detail" value="<?php echo $detail['sub_total']; ?>">
                            <button type="submit" name="hapus_detail" class="button-delete">Hapus</button>
                        </form>
                        <?php else: echo 'Final'; endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!$is_finalized && !empty($po_detail)): ?>
        <form method="POST" action="pengadaan_detail.php?id=<?php echo $id_pengadaan; ?>" class="form-final" onsubmit="return confirm('Anda yakin ingin memfinalisasi PO ini?');">
            <h2>Finalisasi Pengadaan</h2>
            <p>Total PO (sebelum PPN 10%): Rp <?php echo number_format($subtotal_sementara); ?></p>
            <p>Setelah difinalisasi, PPN (10%) dan Total Akhir akan dihitung. PO akan dikunci.</p>
            <button type="submit" name="finalisasi">Kunci dan Finalisasi PO Ini</button>
        </form>
        <?php endif; ?>

    </div>
    
    <script src="script.js"></script>

    <script>
        function autofillHargaBeli(selectElement) {
            var selectedOption = selectElement.options[selectElement.selectedIndex];
            var harga = selectedOption.getAttribute('data-harga');
            var hargaInput = document.getElementById('harga_satuan');
            
            if (harga) {
                hargaInput.value = harga;
            } else {
                hargaInput.value = '';
            }
        }
    </script>
</body>
</html>