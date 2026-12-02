<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$id = (int)($_GET['id'] ?? 0);

// Ambil data pelajar & data wajah semasa
$stmt = $conn->prepare("SELECT p.*, w.data_wajah 
    FROM pelajar p 
    LEFT JOIN data_wajah w ON p.id_pelajar = w.id_pelajar 
    WHERE p.id_pelajar = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$pelajar = $stmt->get_result()->fetch_assoc();

if (!$pelajar) {
    header("Location: senarai.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama']);
    $no_kp   = trim($_POST['no_kp']);
    $jantina = $_POST['jantina'];
    
    // Semak jika ada gambar baru di-upload
    $path_gambar_baru = null;
    if (isset($_FILES['wajah']) && $_FILES['wajah']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['wajah']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['wajah']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];

        if (!in_array($ext, $allowed)) {
            $error = 'Format gambar mesti JPG/PNG.';
        } elseif ($_FILES['wajah']['size'] > 2 * 1024 * 1024) {
            $error = 'Saiz gambar maksimum 2MB.';
        } else {
            $nama_fail = 'wajah_' . time() . '_' . uniqid() . '.' . $ext;
            $dir = __DIR__ . '/uploads/wajah/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            
            if (move_uploaded_file($tmp, $dir . $nama_fail)) {
                $path_gambar_baru = 'uploads/wajah/' . $nama_fail;
            } else {
                $error = 'Gagal upload gambar baru.';
            }
        }
    }

    if (empty($error)) {
        // 1. Kemaskini table pelajar
        $stmt = $conn->prepare("UPDATE pelajar SET nama=?, no_kp=?, jantina=? WHERE id_pelajar=?");
        $stmt->bind_param('sssi', $nama, $no_kp, $jantina, $id);
        $stmt->execute();

        // 2. Kemaskini table data_wajah (kalau ada gambar baru)
        if ($path_gambar_baru) {
            // Check kalau pelajar ni dah ada rekod dalam data_wajah
            if ($pelajar['data_wajah']) {
                $stmt_w = $conn->prepare("UPDATE data_wajah SET data_wajah=? WHERE id_pelajar=?");
                $stmt_w->bind_param('si', $path_gambar_baru, $id);
                $stmt_w->execute();
            } else {
                $stmt_w = $conn->prepare("INSERT INTO data_wajah (data_wajah, id_pelajar) VALUES (?, ?)");
                $stmt_w->bind_param('si', $path_gambar_baru, $id);
                $stmt_w->execute();
            }
        }

        header("Location: senarai.php?updated=1");
        exit;
    }
}

$title = 'Kemaskini Pelajar';
$topbar = 'Kemaskini Pelajar';
$active = 'senarai';
include 'partials/head.php';
?>

    <div class="card">
        <h4 style="margin-bottom:16px;">Kemaskini Maklumat Pelajar</h4>
        
        <?php if ($error): ?>
            <div style="background:#f8d7da;color:#9e2a2a;padding:10px 14px;border-radius:10px;margin-bottom:14px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- PENTING: Tambah enctype untuk upload fail -->
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Nama Penuh</label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($pelajar['nama']); ?>" required />
                </div>
                <div class="form-group">
                    <label>No. Kad Pengenalan</label>
                    <input type="text" name="no_kp" value="<?php echo htmlspecialchars($pelajar['no_kp']); ?>" required />
                </div>
                <div class="form-group">
                    <label>Jantina</label>
                    <select name="jantina">
                        <option value="Lelaki" <?php echo $pelajar['jantina'] === 'Lelaki' ? 'selected' : ''; ?>>Lelaki</option>
                        <option value="Perempuan" <?php echo $pelajar['jantina'] === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <input type="text" value="<?php echo htmlspecialchars($cfg['badge']); ?>" readonly />
                </div>
                
                <div class="form-group" style="grid-column: span 2;">
                    <label>Gambar Wajah Semasa</label>
                    <?php if (!empty($pelajar['data_wajah'])): ?>
                        <div style="margin-bottom:10px;">
                            <img src="<?php echo htmlspecialchars($pelajar['data_wajah']); ?>" alt="Wajah" style="width: 100px; height: 100px; object-fit: cover; border-radius: 10px; border: 1px solid #d7dfe9;">
                        </div>
                    <?php else: ?>
                        <p style="font-size:0.85rem; color:#b13e3e;">Tiada gambar disimpan.</p>
                    <?php endif; ?>

                    <label>Ganti Gambar Wajah (Biarkan kosong jika tak nak tukar)</label>
                    <input type="file" name="wajah" accept="image/*" style="padding:8px;" />
                </div>
            </div>
            <div style="display:flex; gap:12px; margin-top:10px;">
                <button type="submit" class="btn btn-success">
                    <svg class="icon icon-sm"><use href="#icon-save"/></svg> Kemaskini
                </button>
                <a href="senarai.php" class="btn btn-outline">Batal</a>
                <a href="padam-pelajar.php?id=<?php echo $id; ?>" class="btn btn-danger"
                   onclick="return confirm('Padam pelajar ini?')">
                    <svg class="icon icon-sm"><use href="#icon-delete"/></svg> Padam
                </a>
            </div>
        </form>
    </div>

<?php include 'partials/foot.php'; ?>