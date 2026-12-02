<?php
require 'config/db.php';
require 'includes/session.php';
require 'includes/functions.php';
require 'vendor/autoload.php'; // Autoload DomPDF

use Dompdf\Dompdf;

$cfg = getConfig($conn);
$id_kelas = $cfg['id_kelas'];
$jenis = $_GET['jenis'] ?? 'analisis'; // 'analisis' atau 'kelayakan'

// Ambil data
$stmt = $conn->prepare("SELECT 
    p.nama, p.id_pelajar_kod,
    SUM(CASE WHEN r.status='Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
    SUM(CASE WHEN r.status='Lewat' THEN 1 ELSE 0 END) AS jml_lewat,
    SUM(CASE WHEN r.status='Tidak Hadir' THEN 1 ELSE 0 END) AS jml_tidak_hadir,
    SUM(CASE WHEN r.status='Cuti Bersebab' THEN 1 ELSE 0 END) AS jml_cuti
    FROM pelajar p
    LEFT JOIN rekod_kehadiran r ON p.id_pelajar = r.id_pelajar
    WHERE p.id_kelas = ?
    GROUP BY p.id_pelajar ORDER BY p.nama");
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$data = $stmt->get_result();

// Bina HTML untuk PDF
$html = '
<html><head><style>
    body { font-family: Arial, sans-serif; font-size: 12px; }
    h2 { text-align: center; color: #0b1a33; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border: 1px solid #333; padding: 8px; text-align: left; }
    th { background-color: #0b1a33; color: white; }
</style></head><body>';

$tajuk_pdf = ($jenis === 'kelayakan') ? 'Laporan Kelayakan Peperiksaan' : 'Laporan Analisis Kehadiran';
$html .= '<h2>' . $tajuk_pdf . '<br>' . htmlspecialchars($cfg['konteks']) . '</h2>';
$html .= '<p>Tarikh Cetak: ' . date('d/m/Y') . '</p>';

$html .= '<table>
    <thead>
        <tr>
            <th>Nama Pelajar</th><th>ID Pelajar</th><th>Hadir</th><th>Lewat</th><th>Tidak Hadir</th>';
if ($jenis === 'kelayakan') $html .= '<th>Status Kelayakan</th>';
$html .= '</tr>
    </thead>
    <tbody>';

while ($row = $data->fetch_assoc()) {
    $peratus = kiraPeratus($row['jml_hadir'], $row['jml_lewat'], $row['jml_tidak_hadir']);
    $html .= '<tr>
        <td>' . htmlspecialchars($row['nama']) . '</td>
        <td>' . htmlspecialchars($row['id_pelajar_kod']) . '</td>
        <td>' . $row['jml_hadir'] . '</td>
        <td>' . $row['jml_lewat'] . '</td>
        <td>' . $row['jml_tidak_hadir'] . '</td>';
    
    if ($jenis === 'kelayakan') {
        $status = ($peratus >= 80) ? 'Layak' : 'Tidak Layak';
        $html .= '<td>' . $status . ' (' . $peratus . '%)</td>';
    }
    $html .= '</tr>';
}
$html .= '</tbody></table></body></html>';

// Generate PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Laporan_" . $jenis . ".pdf", array("Attachment" => 1));
exit;
?>