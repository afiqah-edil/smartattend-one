<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$id_kelas = $cfg['id_kelas'];
$bulan = $_GET['bulan'] ?? date('Y-m');

$stmt = $conn->prepare("SELECT 
        p.id_pelajar, p.nama, p.id_pelajar_kod,
        SUM(CASE WHEN r.status='Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
        SUM(CASE WHEN r.status='Lewat' THEN 1 ELSE 0 END) AS jml_lewat,
        SUM(CASE WHEN r.status='Tidak Hadir' THEN 1 ELSE 0 END) AS jml_tidak_hadir,
        SUM(CASE WHEN r.status='Cuti Bersebab' THEN 1 ELSE 0 END) AS jml_cuti
    FROM pelajar p
    LEFT JOIN rekod_kehadiran r ON p.id_pelajar = r.id_pelajar
        AND DATE_FORMAT(r.tarikh, '%Y-%m') = ?
    WHERE p.id_kelas = ?
    GROUP BY p.id_pelajar
    ORDER BY p.nama");
$stmt->bind_param('si', $bulan, $id_kelas);
$stmt->execute();
$analisis = $stmt->get_result();

$title = 'Analisis Kehadiran';
$topbar = 'Laporan Analisis Kehadiran · '.$cfg['badge'];
$active = 'analisis';
include 'partials/head.php';
?>

    <div class="notif-bar">
        <span><strong>Analisis Kehadiran</strong> · <?php echo htmlspecialchars($cfg['konteks']); ?></span>
        <span class="role-tag"><?php echo $cfg['label']; ?></span>
    </div>

    <form method="GET" class="filter-row">
        <input type="month" name="bulan" value="<?php echo $bulan; ?>" onchange="this.form.submit()" />
    </form>

    <div class="card">
        <div class="card-header">
            <h4>Analisis Bulan <?php echo date('F Y', strtotime($bulan.'-01')); ?></h4>
            <a href="cetak-laporan.php?jenis=analisis" class="btn btn-sm btn-success" target="_blank">
    <svg class="icon icon-sm"><use href="#icon-pdf"/></svg> Jana PDF
</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Nama Pelajar</th><th>ID Pelajar</th><th>Peratus</th>
                    <th>Hadir</th><th>Tidak Hadir</th><th>Lewat</th><th>Cuti</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($a = $analisis->fetch_assoc()): 
                $peratus = kiraPeratus($a['jml_hadir'], $a['jml_lewat'], $a['jml_tidak_hadir']);
                $baik = $peratus >= 80;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['nama']); ?></td>
                    <td><?php echo htmlspecialchars($a['id_pelajar_kod']); ?></td>
                    <td><strong style="color:<?php echo $baik?'#0e5a2b':'#b13e3e'; ?>;"><?php echo $peratus; ?>%</strong></td>
                    <td><?php echo $a['jml_hadir']; ?></td>
                    <td><?php echo $a['jml_tidak_hadir']; ?></td>
                    <td><?php echo $a['jml_lewat']; ?></td>
                    <td><?php echo $a['jml_cuti']; ?></td>
                    <td><span class="status-badge <?php echo $baik?'status-hadir':'status-tidak-hadir'; ?>">
                        <?php echo $baik?'Baik':'Perlu Perhatian'; ?>
                    </span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

<?php include 'partials/foot.php'; ?>