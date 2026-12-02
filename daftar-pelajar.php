<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$id_kelas = $cfg['id_kelas'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama'] ?? '');
    $no_kp   = trim($_POST['no_kp'] ?? '');
    $jantina = $_POST['jantina'] ?? 'Lelaki';

    // Auto-generate id_pelajar_kod
    $prefix = ($cfg['badge'] === '1 DVM IPD') ? 'DVM21-' : 'DVM22-';
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM pelajar WHERE id_kelas = ?");
    $stmt->bind_param('i', $id_kelas);
    $stmt->execute();
    $next = $stmt->get_result()->fetch_assoc()['c'] + 1;
    $id_kod = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

    // Handle upload gambar
    $path_gambar = null;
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
                $path_gambar = 'uploads/wajah/' . $nama_fail;
            } else {
                $error = 'Gagal upload gambar.';
            }
        }
    }

       if (empty($error) && $nama && $no_kp) {
        $semester = $cfg['semester'];
        $stmt = $conn->prepare("INSERT INTO pelajar (id_pelajar_kod, nama, no_kp, jantina, id_kelas, semester) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssis', $id_kod, $nama, $no_kp, $jantina, $id_kelas, $semester);
        
        if ($stmt->execute()) {
            $new_id = $conn->insert_id; // Ambil ID pelajar baru

            // Jika gambar di-upload, simpan path ke table data_wajah
            if ($path_gambar) {
                $stmt_wajah = $conn->prepare("INSERT INTO data_wajah (id_pelajar, data_wajah) VALUES (?, ?)");
                $stmt_wajah->bind_param('is', $new_id, $path_gambar);
                $stmt_wajah->execute();
            }

            header("Location: senarai.php?success=1");
            exit;
        } else {
            $error = 'Gagal daftar: ' . $conn->error;
        }
    } else if (empty($error)) {
        $error = 'Sila isi nama dan no. kad pengenalan.';
    }
}

$title = 'Daftar Pelajar';
$topbar = 'Daftar Pelajar Baru';
$active = 'daftar';
include 'partials/head.php';
?>

    <?php if ($error): ?>
        <div style="background:#f8d7da;color:#9e2a2a;padding:10px 14px;border-radius:10px;margin-bottom:14px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h4 style="margin-bottom:16px;">Maklumat Pelajar</h4>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Nama Penuh</label>
                    <input type="text" name="nama" placeholder="Contoh: Ahmad bin Razak" required />
                </div>
                <div class="form-group">
                    <label>No. Kad Pengenalan</label>
                    <input type="text" name="no_kp" placeholder="010101-10-1234" required />
                </div>
                <div class="form-group">
                    <label>Jantina</label>
                    <select name="jantina">
                        <option value="Lelaki">Lelaki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kelas (Auto)</label>
                    <input type="text" value="<?php echo htmlspecialchars($cfg['badge']); ?>" readonly />
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Gambar Wajah (untuk pengecaman)</label>
                    <input type="file" name="wajah" accept="image/*" style="padding:8px;" />
                    <small style="color:#5b6f8a; font-size:0.8rem;">Format JPG/PNG, maksimum 2MB</small>
                </div>
            </div>
            <div style="display:flex; gap:12px; margin-top:10px;">
                <button type="submit" class="btn btn-success">
                    <svg class="icon icon-sm"><use href="#icon-save"/></svg> Simpan
                </button>
                <a href="senarai.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

<?php include 'partials/foot.php'; ?>