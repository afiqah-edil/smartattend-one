<?php
session_start();

if (isset($_POST['semester'])) {
    $_SESSION['semester_penasihat'] = $_POST['semester'];
}

$referer = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
header("Location: " . $referer);
exit;
?>