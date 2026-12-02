<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$id_kelas = $cfg['id_kelas'];

// Header untuk download fail
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Senarai_Pelajar_' . date('Ymd') . '.csv');

$output = fopen('php://output', 'w');

// Header Column
fputcsv($output, array('ID Pelajar', 'Nama', 'No. KP', 'Jantina', 'Kelas'));

// Data
$stmt = $conn->prepare("SELECT p.id_pelajar_kod, p.nama, p.no_kp, p.jantina, k.nama_kelas 
    FROM pelajar p JOIN kelas k ON p.id_kelas = k.id_kelas 
    WHERE p.id_kelas = ? ORDER BY p.nama");
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
exit;
?>