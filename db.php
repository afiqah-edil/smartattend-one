<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$port = 3307;   // ⚠️ Pastikan port ni sama dengan phpMyAdmin anda
$user = 'root';
$pass = '';
$db   = 'sistem_kehadiran';

$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
date_default_timezone_set('Asia/Kuala_Lumpur');
?>