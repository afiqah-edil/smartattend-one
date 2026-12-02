<?php
require 'includes/session.php';
require 'config/db.php';

if ($_SESSION['peranan'] !== 'Penasihat Kelas') {
    die("Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pelajar = (int)$_POST['id_pelajar'];
    $status = $_POST['status_amaran'];

    $stmt = $conn->prepare("UPDATE pelajar SET status_amaran = ? WHERE id_pelajar = ?");
    $stmt->bind_param('si', $status, $id_pelajar);
    $stmt->execute();
}

header("Location: kelayakan.php");
exit;
?>