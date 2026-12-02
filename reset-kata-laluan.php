<?php
require 'config/db.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$token_sah = false;
$id_pengguna = null;

if (empty($token)) {
    die("Token tidak sah.");
}

$token_hash = hash('sha256', $token);

// Semak token dalam database
$stmt = $conn->prepare("SELECT id_pengguna, expires_at, used_at FROM password_resets WHERE token_hash = ?");
$stmt->bind_param('s', $token_hash);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $reset = $result->fetch_assoc();
    
    // Semak sama ada token dah luput atau dah digunakan
    if ($reset['used_at'] !== null) {
        $error = 'Token ini telah digunakan.';
    } elseif (strtotime($reset['expires_at']) < time()) {
        $error = 'Token ini telah luput. Sila minta pautan baru.';
    } else {
        $token_sah = true;
        $id_pengguna = $reset['id_pengguna'];
    }
} else {
    $error = 'Token tidak sah.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_sah) {
    $pass   = $_POST['kata_laluan'] ?? '';
    $sahkan = $_POST['sahkan'] ?? '';

    if (empty($pass) || $pass !== $sahkan) {
        $error = 'Kata laluan tidak sepadan.';
    } else {
        // 1. Kemaskini kata laluan pengguna
        $stmt = $conn->prepare("UPDATE pengguna SET kata_laluan = ? WHERE id_pengguna = ?");
        $stmt->bind_param('si', $pass, $id_pengguna);
        $stmt->execute();

        // 2. Tandakan token sebagai telah digunakan
        $stmt = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?");
        $stmt->bind_param('s', $token_hash);
        $stmt->execute();

        header("Location: index.php?reset=1");
        exit;
    }
}
?>
<!-- ... (Borang HTML untuk masukkan kata laluan baru) ... -->