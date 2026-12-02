<?php
require 'config/db.php';
require 'config/mailer.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Sila masukkan emel.';
    } else {
        // 1. Cari pengguna
        $stmt = $conn->prepare("SELECT id_pengguna, nama FROM pengguna WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $id_pengguna = $user['id_pengguna'];

            // 2. Jana token rawak yang selamat
            $token = bin2hex(random_bytes(32)); // 64 aksara hex
            $token_hash = hash('sha256', $token); // Simpan hash sahaja
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Luput 1 jam

            // 3. Padam token lama & simpan token baru
            $conn->query("DELETE FROM password_resets WHERE id_pengguna = $id_pengguna");
            $stmt = $conn->prepare("INSERT INTO password_resets (id_pengguna, token_hash, expires_at) VALUES (?, ?, ?)");
            $stmt->bind_param('iss', $id_pengguna, $token_hash, $expires_at);
            $stmt->execute();

            // 4. Hantar e-mel
            $link = "http://localhost/smartattend/reset-kata-laluan.php?token=" . $token;
            $body = "<p>Hai " . htmlspecialchars($user['nama']) . ",</p>
                     <p>Klik pautan di bawah untuk menukar kata laluan anda:</p>
                     <p><a href='$link'>Tukar Kata Laluan</a></p>
                     <p>Pautan ini sah selama 1 jam.</p>";

            if (hantarEmel($email, $user['nama'], 'Reset Kata Laluan SmartAttend', $body)) {
                $success = 'Pautan reset telah dihantar ke emel anda.';
            } else {
                $error = 'Gagal menghantar emel. Sila cuba lagi.';
            }
        } else {
            // Untuk keselamatan, jangan beritahu emel tak wujud
            $success = 'Jika emel berdaftar, pautan reset telah dihantar.';
        }
    }
}
?>
<!-- ... (Bahagian HTML borang kekal sama, cuma tunjuk $success atau $error) ... -->
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8" />
    <title>SmartAttend · Lupa Kata Laluan</title>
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
            <h2 class="auth-title">Lupa Kata Laluan</h2>
            <p class="auth-sub">Masukkan emel berdaftar dan kata laluan baru anda</p>

            <?php if ($error): ?>
                <div style="background:#f8d7da;color:#9e2a2a;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-size:0.85rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Emel Berdaftar</label>
                    <input type="email" name="email" placeholder="cth: ahmad@kv.edu" required />
                </div>
                <div class="form-group">
                    <label>Kata Laluan Baru</label>
                    <input type="password" name="kata_laluan" required />
                </div>
                <div class="form-group">
                    <label>Sahkan Kata Laluan Baru</label>
                    <input type="password" name="sahkan" required />
                </div>
                <button type="submit" class="btn btn-block">Kemaskini Kata Laluan</button>
            </form>

            <div class="text-center" style="margin-top: 20px;">
                Ingat semula? <a href="index.php" style="color: #0b1a33; font-weight: 600; text-decoration: none;">Kembali ke Log Masuk</a>
            </div>
        </div>
    </div>
</body>
</html>