<?php
require 'config/db.php';
require 'includes/session.php';
require 'includes/functions.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;

$cfg = getConfig($conn);
$id_pelajar = (int)($_GET['id'] ?? 0);

// Ambil data pelajar & peratus
$stmt = $conn->prepare("SELECT p.*, k.nama_kelas, 
    SUM(CASE WHEN r.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
    SUM(CASE WHEN r.status='Lewat' THEN 1 ELSE 0 END) AS lewat,
    SUM(CASE WHEN r.status='Tidak Hadir' THEN 1 ELSE 0 END) AS tidak_hadir
    FROM pelajar p 
    JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN rekod_kehadiran r ON p.id_pelajar = r.id_pelajar
    WHERE p.id_pelajar = ? GROUP BY p.id_pelajar");
$stmt->bind_param('i', $id_pelajar);
$stmt->execute();
$pelajar = $stmt->get_result()->fetch_assoc();

if (!$pelajar) die("Pelajar tidak dijumpai.");

$peratus = kiraPeratus($pelajar['hadir'], $pelajar['lewat'], $pelajar['tidak_hadir']);

// Bina HTML Surat
$html = '
<html><head><style>
    body { font-family: "Times New Roman", serif; font-size: 14px; line-height: 1.5; }
    .header { text-align: center; border-bottom: 3px double black; padding-bottom: 10px; margin-bottom: 20px; }
    .header h3 { margin: 0; }
    .content { margin: 0 40px; }
    .data-table { margin: 20px 0; }
    .data-table td { padding: 5px; }
    .footer { margin-top: 50px; text-align: right; }
</style></head><body>';

$html .= '
<div class="header">
    <h3>KOLEJ VOKASIONAL SHAH ALAM</h3>
    <h2>SURAT AMARAN KEHADIRAN</h2>
    <p>Berdasarkan Sistem Sahsiah Disiplin Murid (SSDM)</p>
</div>
<div class="content">
    <p>Tarikh: ' . date('d/m/Y') . '</p>
    <p>Kepada:<br><strong>' . htmlspecialchars($pelajar['nama']) . '</strong><br>
    No. Kad Pengenalan: ' . htmlspecialchars($pelajar['no_kp']) . '<br>
    Kelas: ' . htmlspecialchars($pelajar['nama_kelas']) . '</p>
    
    <p>Tuan/Puan,</p>
    <p><strong>PERKARA: AMARAN KEHADIRAN DI BAWAH 80%</strong></p>
    <p>Adalah dimaklumkan bahawa berdasarkan rekod kehadiran dalam Sistem Kehadiran Pelajar KVSA (SmartAttend), anda telah didapati tidak memenuhi syarat kehadiran minimum (80%) untuk layak menduduki peperiksaan.</p>
    
    <table class="data-table">
        <tr><td>Jumlah Hadir</td><td>: ' . $pelajar['hadir'] . ' hari</td></tr>
        <tr><td>Jumlah Lewat</td><td>: ' . $pelajar['lewat'] . ' hari</td></tr>
        <tr><td>Jumlah Tidak Hadir</td><td>: ' . $pelajar['tidak_hadir'] . ' hari</td></tr>
        <tr><td><strong>Peratus Kehadiran</strong></td><td>: <strong style="color:red;">' . $peratus . '%</strong></td></tr>
    </table>

    <p>Sehubungan dengan itu, anda dikehendaki hadir ke pejabat HEP untuk sesi kaunseling dalam tempoh 3 hari bekerja dari tarikh surat ini dikeluarkan. Kegagalan berbuat demikian akan menyebabkan tindakan tatatertib diambil.</p>
    <p>Sekian, terima kasih.</p>
</div>
<div class="footer">
    <p>"BERKHIDMAT UNTUK NEGARA"<br><br><br>
    .........................................<br>
    <br>
    Kolej Vokasional Shah Alam</p>
</div>
</body></html>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Surat_Amaran_" . $pelajar['id_pelajar_kod'] . ".pdf", array("Attachment" => 1));
exit;
?>