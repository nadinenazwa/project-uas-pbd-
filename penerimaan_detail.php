<?php
/*
File: penerimaan_detail.php
Tujuan: Langkah 2 - (REVISI: Tampilkan Sisa & Validasi Sisa)
*/

session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = $_GET['message'] ?? '';
$error = '';
$id_penerimaan = $_GET['id'] ?? null;
$id_po = $_GET['po'] ?? null;
$id_user_login = $_SESSION['user_id'];

if (!$id_penerimaan && !$id_po) {
    header("Location: penerimaan.php?error=ID Penerimaan tidak valid.");
    exit();
}

// --- ROLLBACK HEADER JIKA BELUM ADA DETAIL DAN USER BATAL ---
if (isset($_GET['batal']) && $_GET['batal'] == '1') {
    $stmt_cek = $pdo->prepare("SELECT COUNT(*) FROM detail_penerimaan WHERE idpenerimaan = ?");
    $stmt_cek->execute([$id_penerimaan]);
    $jumlah_detail = $stmt_cek->fetchColumn();
    if ($jumlah_detail == 0) {
        $stmt_del = $pdo->prepare("DELETE FROM penerimaan WHERE idpenerimaan = ?");
        $stmt_del->execute([$id_penerimaan]);
        
        // Reset auto_increment jika tabel kosong
        $stmt_cek2 = $pdo->query("SELECT COUNT(*) FROM penerimaan");
        if ($stmt_cek2->fetchColumn() == 0) {
            $pdo->query("ALTER TABLE penerimaan AUTO_INCREMENT = 1");
        }
    }
    header("Location: penerimaan.php");
    exit();
}

// --- LOGIKA FORM (TAMBAH DETAIL / SELESAIKAN PENERIMAAN) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_detail'])) {
        $idbarang = $_POST['idbarang'];
        $jumlah_terima = $_POST['jumlah_terima'];
        $harga_satuan_terima = $_POST['harga_satuan_terima'];

        if (empty($idbarang) || empty($jumlah_terima) || $harga_satuan_terima === '' || $jumlah_terima <= 0) {
            $error = "Barang, Harga, dan Jumlah (harus > 0) tidak boleh kosong.";
        } else {
            try {
                // Jika belum ada id_penerimaan, insert header + detail sekaligus
                if (!$id_penerimaan && $id_po) {
                    $pdo->beginTransaction();
                    // Insert header
                    $stmt = $pdo->prepare("CALL sp_InsertPenerimaan_Header(?, ?)");
                    $stmt->execute([$id_po, $id_user_login]);
                    $result = $stmt->fetch();
                    $id_penerimaan_baru = $result['idpenerimaan_baru'];
                    $stmt->closeCursor();
                    // Insert detail
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPenerimaan_Detail(?, ?, ?, ?)");
                    $stmt_detail->execute([$id_penerimaan_baru, $idbarang, $jumlah_terima, $harga_satuan_terima]);
                    $stmt_detail->closeCursor();
                    $pdo->commit();
                    $message = "Barang berhasil dicatat diterima.";
                    header("Location: penerimaan_detail.php?id=$id_penerimaan_baru&message=" . urlencode($message));
                    exit;
                } else {
                    // Sudah ada id_penerimaan, proses seperti biasa
                    $stmt_detail = $pdo->prepare("CALL sp_InsertPenerimaan_Detail(?, ?, ?, ?)");
                    $stmt_detail->execute([$id_penerimaan, $idbarang, $jumlah_terima, $harga_satuan_terima]);
                    $stmt_detail->closeCursor();
                    $message = "Barang berhasil dicatat diterima.";
                    header("Location: penerimaan_detail.php?id=$id_penerimaan&message=" . urlencode($message));
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Gagal menambah detail: " . $e->getMessage();
            }
        }
    }
    
    // --- B. Logika Selesaikan Penerimaan (UPDATE Status) ---
    if (isset($_POST['selesaikan_penerimaan'])) {
        try {
            $pdo->beginTransaction(); // Mulai transaksi

            // 1. Update status penerimaan jadi '1' (Selesai)
            $stmt_final = $pdo->prepare("UPDATE penerimaan SET status = '1' WHERE idpenerimaan = ?");
            $stmt_final->execute([$id_penerimaan]);
            
            // 2. (REVISI TRX 1) Ambil ID PO terkait
            $stmt_get_po = $pdo->prepare("SELECT idpengadaan FROM penerimaan WHERE idpenerimaan = ?");
            $stmt_get_po->execute([$id_penerimaan]);
            $id_po_terkait = $stmt_get_po->fetchColumn();

            // (Fitur ini dihapus sesuai permintaanmu, tapi jika diperlukan, 
            //  di sinilah kamu akan memanggil `sp_SetPengadaanStatusDiterima`)
            // $stmt_set_po = $pdo->prepare("CALL sp_SetPengadaanStatusDiterima(?)");
            // $stmt_set_po->execute([$id_po_terkait]);
            
            $pdo->commit(); // Selesaikan transaksi
            
            header("Location: penerimaan.php?message=Penerimaan (ID: $id_penerimaan) berhasil diselesaikan.");
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Gagal menyelesaikan: " . $e->getMessage();
        }
    }
}


// --- AMBIL DATA UNTUK TAMPILAN (READ) ---

if ($id_penerimaan) {
    try {
        // 1. Ambil data Header Penerimaan
        $stmt_header = $pdo->prepare("
            SELECT pr.*, u.username AS diterima_oleh, po.idpengadaan, po.timestamp AS tgl_po, v.nama_vendor
            FROM penerimaan pr
            JOIN user u ON pr.iduser = u.iduser
            JOIN pengadaan po ON pr.idpengadaan = po.idpengadaan
            JOIN vendor v ON po.idvendor = v.idvendor
            WHERE pr.idpenerimaan = ?
        ");
        $stmt_header->execute([$id_penerimaan]);
        $penerimaan_header = $stmt_header->fetch();

        if (!$penerimaan_header) {
            throw new Exception("Header Penerimaan (ID: $id_penerimaan) tidak ditemukan.");
        }
        $id_po_terkait = $penerimaan_header['idpengadaan'];

        // 2. Ambil data Detail Penerimaan (YANG SUDAH DICATAT)
        $stmt_detail_terima = $pdo->prepare("SELECT * FROM V_DetailPenerimaanLengkap WHERE idpenerimaan = ?");
        $stmt_detail_terima->execute([$id_penerimaan]);
        $penerimaan_detail_list = $stmt_detail_terima->fetchAll();

        // REVISI TRX 2: Buat "Lookup Map" jumlah sudah diterima
        $sudah_diterima_map = [];
        foreach ($penerimaan_detail_list as $item) {
            $id_brg = $item['idbarang'];
            if (!isset($sudah_diterima_map[$id_brg])) {
                $sudah_diterima_map[$id_brg] = 0;
            }
            $sudah_diterima_map[$id_brg] += $item['jumlah_terima'];
        }
        // 3. Ambil data Detail Pengadaan (YANG DIPESAN DI PO)
        $stmt_detail_pesan = $pdo->prepare("SELECT * FROM V_DetailPengadaanLengkap WHERE idpengadaan = ?");
        $stmt_detail_pesan->execute([$id_po_terkait]);
        $po_detail = $stmt_detail_pesan->fetchAll();
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
    $is_finalized = ($penerimaan_header['status'] == '1');
} else {
    // Belum ada header, siapkan data kosong dan po_detail dari id_po
    $penerimaan_header = null;
    $penerimaan_detail_list = [];
    $sudah_diterima_map = [];
    $stmt_detail_pesan = $pdo->prepare("SELECT * FROM V_DetailPengadaanLengkap WHERE idpengadaan = ?");
    $stmt_detail_pesan->execute([$id_po]);
    $po_detail = $stmt_detail_pesan->fetchAll();
    $is_finalized = false;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penerimaan #<?php echo $id_penerimaan; ?></title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .po-info { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .po-info p { margin-bottom: 5px; }
        .po-info strong { color: #333; }
        .form-final { background: #dff0d8; border: 1px solid #d6e9c6; }
        .form-final button { background-color: #4CAF50; }
        .form-final button:hover { background-color: #45a049; }
    </style>
</head>
<body>
    
    <div class="sidebar">
        </div>

    <div class="main-content">

        <a href="penerimaan.php" class="button-secondary" style="float: right;">&laquo; Kembali ke Daftar</a>
        <?php if ($id_penerimaan): ?>
        <a href="penerimaan_detail.php?id=<?php echo $id_penerimaan; ?>&batal=1" class="button-secondary" style="float: right; margin-right: 10px;">Batal & Hapus Header</a>
        <?php endif; ?>
        <h1>Detail Penerimaan Barang <?php echo $id_penerimaan ? ("#" . $id_penerimaan) : "(Baru)"; ?></h1>

        <?php if ($message): ?>
            <p class="message-success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="message-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($id_penerimaan && $penerimaan_header): ?>
        <div class="po-info">
            <p><strong>Terkait PO ID:</strong> <?php echo $penerimaan_header['idpengadaan']; ?></p>
            <p><strong>Vendor:</strong> <?php echo htmlspecialchars($penerimaan_header['nama_vendor']); ?></p>
            <p><strong>Diterima Oleh:</strong> <?php echo htmlspecialchars($penerimaan_header['diterima_oleh']); ?></p>
            <p><strong>Status:</strong> <?php echo $is_finalized ? 'Selesai' : 'Proses (Draft)'; ?></p>
        </div>
        <?php endif; ?>

        <?php if (!$is_finalized): // Tampilkan form ini HANYA JIKA status masih 'Draft' ?>
        <h2>Catat Barang yang Diterima</h2>
        <form method="POST" action="penerimaan_detail.php<?php echo $id_penerimaan ? ('?id=' . $id_penerimaan) : ('?po=' . $id_po); ?>" onsubmit="return validasiJumlahSisa()">
            
            <label for="idbarang">Barang (Sesuai PO):</label>
            <select id="idbarang" name="idbarang" required onchange="autofillHarga(this)">
                <option value="">-- Pilih Barang yang Dipesan --</option>
                <?php foreach ($po_detail as $barang_dipesan): ?>
                    <?php
                        // =========================================
                        // REVISI TRX 2: Logika Hitung Sisa
                        // =========================================
                        $id_brg = $barang_dipesan['idbarang'];
                        $jumlah_dipesan = $barang_dipesan['jumlah'];
                        $jumlah_sdh_diterima = $sudah_diterima_map[$id_brg] ?? 0;
                        $sisa = $jumlah_dipesan - $jumlah_sdh_diterima;
                    ?>
                    <option value="<?php echo $id_brg; ?>" 
                            data-harga="<?php echo $barang_dipesan['harga_satuan']; ?>"
                            data-sisa="<?php echo $sisa; ?>">
                        <?php 
                            echo htmlspecialchars($barang_dipesan['nama_barang']);
                            echo " (Dipesan: $jumlah_dipesan, Sisa: $sisa)";
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="jumlah_terima">Jumlah Diterima:</label>
            <input type="number" id="jumlah_terima" name="jumlah_terima" required>
            
            <label for="harga_satuan_terima">Harga Satuan Terima (Harga Beli Aktual):</label>
            <input type="number" id="harga_satuan_terima" name="harga_satuan_terima" required>
            <small><i>Harga ini akan menjadi basis harga jual otomatis (HPP).</i></small>

            <button type="submit" name="tambah_detail">Catat Barang</button>
        </form>
        <?php endif; ?>


        <h2>Daftar Barang yang Sudah Dicatat Diterima</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>Nama Barang</th>
                    <th>Jumlah Terima</th>
                    <th>Harga Satuan Terima</th>
                    <th>Sub Total Terima</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($penerimaan_detail_list)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">Belum ada barang yang dicatat diterima.</td>
                    </tr>
                <?php endif; ?>
                
                <?php foreach ($penerimaan_detail_list as $detail): ?>
                <tr>
                    <td><?php echo $detail['iddetail_penerimaan']; ?></td>
                    <td><?php echo htmlspecialchars($detail['nama_barang']); ?></td>
                    <td><?php echo $detail['jumlah_terima']; ?></td>
                    <td>Rp <?php echo number_format($detail['harga_satuan_terima']); ?></td>
                    <td>Rp <?php echo number_format($detail['sub_total_terima']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!$is_finalized && !empty($penerimaan_detail_list)): ?>
        <form method="POST" action="penerimaan_detail.php?id=<?php echo $id_penerimaan; ?>" class="form-final" onsubmit="return confirm('Anda yakin ingin menyelesaikan penerimaan ini?');">
            <h2>Selesaikan Penerimaan</h2>
            <p>Klik tombol ini jika semua barang sudah selesai dicatat.</p>
            <button type="submit" name="selesaikan_penerimaan">Selesaikan Penerimaan</button>
        </form>
        <?php endif; ?>

    </div>
    
    <script src="script.js"></script>
    <script>
        // Fungsi ini untuk autofill harga (tetap sama)
        function autofillHarga(selectElement) {
            var selectedOption = selectElement.options[selectElement.selectedIndex];
            var harga = selectedOption.getAttribute('data-harga');
            var hargaInput = document.getElementById('harga_satuan_terima');
            
            if (harga) {
                hargaInput.value = harga;
            } else {
                hargaInput.value = '';
            }
        }

        // =========================================
        // REVISI: Ganti nama fungsi & logikanya
        // =========================================
        function validasiJumlahSisa() {
            var selectBarang = document.getElementById('idbarang');
            var inputJumlah = document.getElementById('jumlah_terima');
            
            var selectedOption = selectBarang.options[selectBarang.selectedIndex];
            
            if (!selectBarang.value) {
                alert("Silakan pilih barang terlebih dahulu.");
                return false;
            }

            // Ambil data 'SISA' dari atribut data-sisa
            var jumlahSisa = parseInt(selectedOption.getAttribute('data-sisa'));
            var jumlahDiterima = parseInt(inputJumlah.value);

            // Validasi 1: Tidak boleh 0 atau negatif
            if (jumlahDiterima <= 0) {
                alert("Jumlah terima harus lebih dari 0.");
                return false; // Stop submit
            }

            // Validasi 2: Cek Over-receive (dibandingkan dengan SISA)
            if (jumlahDiterima > jumlahSisa) {
                var konfirmasi = confirm(
                    "PERINGATAN: Jumlah diterima (" + jumlahDiterima + ") lebih besar dari sisa yang dipesan (" + jumlahSisa + ").\n\n" +
                    "Ini adalah Over-Receive. Apakah Anda yakin ingin melanjutkan?"
                );
                
                if (konfirmasi) {
                    return true; // Lanjutkan submit
                } else {
                    return false; // Batalkan submit
                }
            }
            
            // Jika jumlah <= sisa (Normal atau Partial), Lanjutkan
            return true;
        }
    </script>
</body>
</html>