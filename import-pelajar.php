<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$id_kelas = $cfg['id_kelas'];
$error = '';
$success_count = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Semak jika ada fail yang dihantar
    if (isset($_FILES['csv_file'])) {
        $file_error = $_FILES['csv_file']['error'];
        $file_tmp   = $_FILES['csv_file']['tmp_name'];
        $file_name  = $_FILES['csv_file']['name'];
        
        // Semak ralat upload
        if ($file_error !== UPLOAD_ERR_OK) {
            if ($file_error === UPLOAD_ERR_NO_FILE) {
                $error = 'Sila pilih fail CSV untuk di-import.';
            } elseif ($file_error === UPLOAD_ERR_INI_SIZE || $file_error === UPLOAD_ERR_FORM_SIZE) {
                $error = 'Saiz fail terlalu besar. Maksimum 2MB.';
            } else {
                $error = 'Ralat upload (Kod: ' . $file_error . '). Sila cuba lagi.';
            }
        } else {
            // Fail berjaya di-upload, semak extension
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($ext === 'csv') {
                if (($handle = fopen($file_tmp, "r")) !== FALSE) {
                    
                    // --- LOGIK IMPORT CSV ---
                    fgetcsv($handle, 1000, ","); // Skip header

                   $semester_aktif = $cfg['semester'];
                    $stmt = $conn->prepare("INSERT INTO pelajar (id_pelajar_kod, nama, no_kp, jantina, id_kelas, semester) VALUES (?, ?, ?, ?, ?, ?)");

                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $nama = trim($data[0] ?? '');
                        $no_kp = trim($data[1] ?? '');
                        $jantina = trim($data[2] ?? 'Lelaki');

                        if (empty($nama) || empty($no_kp)) continue;

                        $prefix = ($cfg['badge'] === '1 DVM IPD') ? 'DVM21-' : 'DVM22-';
                        $stmt_kira = $conn->prepare("SELECT COUNT(*) AS c FROM pelajar WHERE id_kelas = ?");
                        $stmt_kira->bind_param('i', $id_kelas);
                        $stmt_kira->execute();
                        $next = $stmt_kira->get_result()->fetch_assoc()['c'] + 1;
                        $id_kod = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

                        if (!in_array($jantina, ['Lelaki', 'Perempuan'])) {
                            $jantina = 'Lelaki';
                        }

                        $stmt->bind_param('ssssis', $id_kod, $nama, $no_kp, $jantina, $id_kelas, $semester_aktif);
                    
                    try {
                        if ($stmt->execute()) {
                            $success_count++;
                        }
                    } catch (mysqli_sql_exception $e) {
                        // Kalau error sebab duplicate no_kp, kita skip dan teruskan loop
                        $skip_count++; 
                    }
                    }
                    fclose($handle);
                    header("Location: senarai.php?imported=" . $success_count);
                    exit;
                    
                } else {
                    $error = 'Gagal membuka fail. Fail mungkin rosak.';
                }
            } else {
                $error = 'Fail mesti berformat .csv. Fail anda: ' . $ext;
            }
        }
    } else {
        $error = 'Tiada fail diterima oleh pelayan.';
    }
}

$title = 'Import Pelajar';
$topbar = 'Import Pelajar';
$active = 'senarai';
include 'partials/head.php';
?>

    <?php if ($error): ?>
        <div style="background:#f8d7da;color:#9e2a2a;padding:10px 14px;border-radius:10px;margin-bottom:14px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h4 style="margin-bottom:16px;">Upload Fail CSV</h4>
        <div style="background:#e8edf5; padding:16px; border-radius:12px; margin-bottom:20px; font-size:0.9rem; color:#4b5e7a;">
            <strong>Panduan Format Fail (Excel):</strong><br>
            Sila buat fail dalam Microsoft Excel dengan turutan kolum ini:<br>
            <ul style="margin-left:20px; margin-top:8px;">
                <li><strong>Kolum A:</strong> Nama Penuh</li>
                <li><strong>Kolum B:</strong> No. Kad Pengenalan</li>
                <li><strong>Kolum C:</strong> Jantina (Lelaki / Perempuan)</li>
            </ul>
            <p style="margin-top:8px;">Kemudian, pergi ke <strong>File > Save As</strong>, dan pilih format <strong>CSV (Comma delimited) (*.csv)</strong>.</p>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Pilih Fail (.csv)</label>
                <input type="file" name="csv_file" accept=".csv" required style="padding:8px;" />
            </div>
            <div style="display:flex; gap:12px; margin-top:10px;">
                <button type="submit" class="btn btn-success">
                    <svg class="icon icon-sm"><use href="#icon-upload"/></svg> Mula Import
                </button>
                <a href="senarai.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

<?php include 'partials/foot.php'; ?>