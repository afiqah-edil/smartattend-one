<?php
session_start();

if (isset($_POST['id_kursus'])) {
    $_SESSION['active_kursus_id'] = (int)$_POST['id_kursus'];
}

// Redirect balik ke page asal
$referer = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
header("Location: " . $referer);
exit;
?>