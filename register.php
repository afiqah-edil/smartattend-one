<?php
require 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $no_pkj    = trim($_POST['no_pekerja'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $pass      = $_POST['kata_laluan'] ?? '';
    $sahkan    = $_POST['sahkan'] ?? '';
    $peranan   = $_POST['peranan'] ?? '';
    $kelas_id  = (int)($_POST['kelas_id'] ?? 0); // Untuk Penasihat Kelas

    // Ambil checkbox dari dua kumpulan berbeza
    $id_kursus_1dvm = $_POST['id_kursus_1dvm'] ?? [];
    $id_kursus_2dvm = $_POST['id_kursus_2dvm'] ?? [];

    if (empty($nama) || empty($no_pkj) || empty($email) || empty($pass) || empty($peranan)) {
        $error = 'Sila isi semua medan yang wajib.';
    } elseif ($pass !== $sahkan) {
        $error = 'Kata laluan dan Sahkan Kata Laluan tidak sepadan.';
    } else {
        // Check kalau email atau no pekerja dah wujud
        $stmt = $conn->prepare("SELECT id_pengguna FROM pengguna WHERE email = ? OR no_pekerja = ?");
        $stmt->bind_param('ss', $email, $no_pkj);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Emel atau No. Pekerja sudah berdaftar.';
        } else {
            // 1. Masukkan ke table pengguna
            $stmt = $conn->prepare("INSERT INTO pengguna (nama, no_pekerja, email, kata_laluan, peranan) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', $nama, $no_pkj, $email, $pass, $peranan);
            
            if ($stmt->execute()) {
                $new_id = $conn->insert_id;

                // 2. Masukkan ke mapping table ikut peranan
                if ($peranan === 'Penasihat Kelas' && $kelas_id > 0) {
                    $stmt2 = $conn->prepare("INSERT INTO penasihat_kelas (id_pengguna, id_kelas) VALUES (?, ?)");
                    $stmt2->bind_param('ii', $new_id, $kelas_id);
                    $stmt2->execute();
                } 
                elseif ($peranan === 'Pensyarah') {
                    // Dapatkan ID Kelas yang sebenar dari database
                    $q_k1 = $conn->query("SELECT id_kelas FROM kelas WHERE kod_kelas = '1DVM-IPD' LIMIT 1")->fetch_assoc();
                    $id_kelas_1 = $q_k1['id_kelas'] ?? 1;

                    $q_k2 = $conn->query("SELECT id_kelas FROM kelas WHERE kod_kelas = '2DVM-IPD' LIMIT 1")->fetch_assoc();
                    $id_kelas_2 = $q_k2['id_kelas'] ?? 2;

                    // Simpan subjek untuk 1 DVM
                    if (!empty($id_kursus_1dvm)) {
                        foreach ($id_kursus_1dvm as $kid) {
                            $kid = (int)$kid;
                            $stmt2 = $conn->prepare("INSERT INTO pensyarah_kursus (id_pengguna, id_kursus, id_kelas) VALUES (?, ?, ?)");
                            $stmt2->bind_param('iii', $new_id, $kid, $id_kelas_1);
                            $stmt2->execute();
                        }
                    }

                    // Simpan subjek untuk 2 DVM
                    if (!empty($id_kursus_2dvm)) {
                        foreach ($id_kursus_2dvm as $kid) {
                            $kid = (int)$kid;
                            $stmt2 = $conn->prepare("INSERT INTO pensyarah_kursus (id_pengguna, id_kursus, id_kelas) VALUES (?, ?, ?)");
                            $stmt2->bind_param('iii', $new_id, $kid, $id_kelas_2);
                            $stmt2->execute();
                        }
                    }
                }
                // Berjaya, redirect ke login
                header("Location: index.php?registered=1");
                exit;
            } else {
                $error = 'Gagal mendaftar: ' . $conn->error;
            }
        }
    }
}

// Ambil senarai kelas & kursus untuk dropdown
$kelas_list = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas");
$kursus_list = $conn->query("SELECT id_kursus, kod_kursus, nama_kursus FROM kursus ORDER BY id_kursus");
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8" />
    <title>SmartAttend · Daftar Akaun</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
    <?php include 'partials/icons.php'; ?>

    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-logo">
                <div class="logo-icon"><svg><use href="#icon-logo"/></svg></div>
                <span>SmartAttend</span>
            </div>
            <h2 class="auth-title">Daftar Akaun</h2>
            <p class="auth-sub">Isi maklumat untuk mendaftar masuk ke sistem</p>

            <?php if ($error): ?>
                <div style="background:#f8d7da; color:#9e2a2a; padding:10px 14px; border-radius:10px; margin-bottom:14px; font-size:0.85rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nama Penuh</label>
                    <input type="text" name="nama" placeholder="Contoh: Dr. Ahmad Fauzi" required />
                </div>
                <div class="form-group">
                    <label>No. Pekerja</label>
                    <input type="text" name="no_pekerja" placeholder="KV-2024-0003" required />
                </div>
                <div class="form-group">
                    <label>Emel</label>
                    <input type="email" name="email" placeholder="ahmad@kv.edu" required />
                </div>
                <div class="form-group">
                    <label>Kata Laluan</label>
                    <input type="password" name="kata_laluan" required />
                </div>
                <div class="form-group">
                    <label>Sahkan Kata Laluan</label>
                    <input type="password" name="sahkan" required />
                </div>
                
                <div class="form-group">
                    <label>Peranan</label>
                    <select name="peranan" id="roleSelect" onchange="toggleFields()" required>
                        <option value="">-- Pilih Peranan --</option>
                        <option value="Pensyarah">Pensyarah</option>
                        <option value="Penasihat Kelas">Penasihat Kelas</option>
                    </select>
                </div>

                <!-- Untuk Penasihat Kelas -->
                <div class="form-group" id="penasihatFields" style="display:none;">
                    <label>Pilih Kelas Penasihat</label>
                    <select name="kelas_id">
                        <?php while ($k = $kelas_list->fetch_assoc()): ?>
                            <option value="<?php echo $k['id_kelas']; ?>"><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Untuk Pensyarah -->
                <div id="pensyarahFields" style="display:none;">
                    <div class="form-group">
                        <label>Pilih Kelas (Untuk paparan senarai subjek)</label>
                        <select id="kelasPensyarah" onchange="tukarSubjek()" style="margin-bottom:10px;">
                            <option value="1">1 DVM IPD (Semester 1 & 2)</option>
                            <option value="2">2 DVM IPD (Semester 3 & 4)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Subjek Diajar (Boleh pilih dari kedua-dua kelas)</label>
                        
                        <!-- Kumpulan Subjek 1 DVM (Sem 1 & 2) -->
                        <div id="list-kursus-1" style="background:#f8faff; padding:12px; border-radius:12px; border:1px solid #d7dfe9; max-height:150px; overflow-y:auto; margin-bottom:10px;">
                            <strong style="font-size:0.85rem; color:#0b1a33; display:block; margin-bottom:8px;">1 DVM IPD (Sem 1 & 2)</strong>
                            <?php 
                            $kursus_list->data_seek(0); 
                            while ($k = $kursus_list->fetch_assoc()): 
                                if ($k['id_kursus'] <= 9): 
                            ?>
                                <label style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-weight:normal; cursor:pointer;">
                                    <input type="checkbox" name="id_kursus_1dvm[]" value="<?php echo $k['id_kursus']; ?>" style="width:16px; height:16px;">
                                    <?php echo htmlspecialchars($k['kod_kursus'].' - '.$k['nama_kursus']); ?>
                                </label>
                            <?php endif; endwhile; ?>
                        </div>
                        
                        <!-- Kumpulan Subjek 2 DVM (Sem 3 & 4) -->
                        <div id="list-kursus-2" style="display:none; background:#f8faff; padding:12px; border-radius:12px; border:1px solid #d7dfe9; max-height:150px; overflow-y:auto;">
                            <strong style="font-size:0.85rem; color:#0b1a33; display:block; margin-bottom:8px;">2 DVM IPD (Sem 3 & 4)</strong>
                            <?php 
                            $kursus_list->data_seek(0); 
                            while ($k = $kursus_list->fetch_assoc()): 
                                if ($k['id_kursus'] > 9): 
                            ?>
                                <label style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-weight:normal; cursor:pointer;">
                                    <input type="checkbox" name="id_kursus_2dvm[]" value="<?php echo $k['id_kursus']; ?>" style="width:16px; height:16px;">
                                    <?php echo htmlspecialchars($k['kod_kursus'].' - '.$k['nama_kursus']); ?>
                                </label>
                            <?php endif; endwhile; ?>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-block" style="margin-top:10px;">Daftar Akaun</button>
            </form>

            <div class="text-center">
                Sudah ada akaun? <span class="text-link" onclick="window.location.href='index.php'">Log Masuk</span>
            </div>
        </div>
    </div>

    <script>
    function toggleFields() {
        const role = document.getElementById('roleSelect').value;
        
        // Sembunyikan semua dulu
        document.getElementById('penasihatFields').style.display = 'none';
        document.getElementById('pensyarahFields').style.display = 'none';

        // Tunjuk ikut role
        if (role === 'Penasihat Kelas') {
            document.getElementById('penasihatFields').style.display = 'block';
        } else if (role === 'Pensyarah') {
            document.getElementById('pensyarahFields').style.display = 'block';
        }
    }

    function tukarSubjek() {
        var kelas = document.getElementById('kelasPensyarah').value;
        if (kelas == '1') {
            // Tunjuk senarai 1 DVM, sorok 2 DVM
            document.getElementById('list-kursus-1').style.display = 'block';
            document.getElementById('list-kursus-2').style.display = 'none';
        } else {
            // Tunjuk senarai 2 DVM, sorok 1 DVM
            document.getElementById('list-kursus-1').style.display = 'none';
            document.getElementById('list-kursus-2').style.display = 'block';
        }
    }
    </script>
</body>
</html>