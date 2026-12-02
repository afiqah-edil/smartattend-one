<?php
session_start();
require 'config/db.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['kata_laluan'] ?? '';

    if (empty($email) || empty($pass)) {
        $error = 'Sila isi emel dan kata laluan.';
    } else {
        $stmt = $conn->prepare("SELECT id_pengguna, nama, email, kata_laluan, peranan FROM pengguna WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $u = $res->fetch_assoc();
            if ($pass === $u['kata_laluan']) {
                $_SESSION['id_pengguna'] = $u['id_pengguna'];
                $_SESSION['nama']        = $u['nama'];
                $_SESSION['email']       = $u['email'];
                $_SESSION['peranan']     = $u['peranan'];
                header("Location: dashboard.php");
                exit;
            } else { $error = 'Kata laluan salah.'; }
        } else { $error = 'Emel tidak dijumpai.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8" />
    <title>SmartAttend · Log Masuk</title>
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
            <h2 class="auth-title">Log Masuk</h2>
            <p class="auth-sub">Masukkan emel dan kata laluan</p>

            <?php if ($error): ?>
                <div style="background:#f8d7da;color:#9e2a2a;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-size:0.85rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

                        <!-- Letak Alert Reset di sini (Atas Form) -->
            <?php if (isset($_GET['reset'])): ?>
                <div style="background:#d4edda; color:#0e5a2b; padding:10px 14px; border-radius:10px; margin-bottom:14px; font-size:0.85rem;">
                    Kata laluan berjaya ditukar! Sila log masuk semula.
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Emel</label>
                    <input type="email" name="email" value="pensyarah@kv.edu" required />
                </div>
                
                <div class="form-group">
                    <label>Kata Laluan</label>
                    <input type="password" name="kata_laluan" value="123456" required />
                    
                    <!-- Link Lupa Kata Laluan diletak di sini -->
                    <div style="text-align: right; margin-top: 8px;">
                        <a href="lupa-kata-laluan.php" style="font-size: 0.85rem; color: #4b5e7a; text-decoration: none;">Lupa Kata Laluan?</a>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-block">Log Masuk</button>
            </form>
            <!-- Pastikan HANYA SATU </form> di sini -->

            <!-- TAMBAH BAHAGIAN INI -->
            <div style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: #4b5e7a;">
                Belum ada akaun? 
                <a href="register.php" style="color: #0b1a33; font-weight: 600; text-decoration: none;">
                    Daftar di sini
                </a>
            </div>

        </div>
    </div>
</body>
</html>
       