<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$semester = $cfg['semester'];
$id_kelas_all = $cfg['id_kelas_all'];

// Query baharu: Guna IN(...), tapis ikut semester, dan ambil status_amaran
$stmt = $conn->prepare("SELECT 
        p.id_pelajar, p.nama, p.id_pelajar_kod, p.status_amaran,
        SUM(CASE WHEN r.status='Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
        SUM(CASE WHEN r.status='Lewat' THEN 1 ELSE 0 END) AS jml_lewat,
        SUM(CASE WHEN r.status='Tidak Hadir' THEN 1 ELSE 0 END) AS jml_tidak_hadir,
        SUM(CASE WHEN r.status='Cuti Bersebab' THEN 1 ELSE 0 END) AS jml_cuti
    FROM pelajar p
    LEFT JOIN rekod_kehadiran r ON p.id_pelajar = r.id_pelajar
    WHERE p.id_kelas IN ($id_kelas_all) AND p.semester = ?
    GROUP BY p.id_pelajar
    ORDER BY p.nama");
$stmt->bind_param('s', $semester);
$stmt->execute();
$kelayakan = $stmt->get_result();

$title = 'Kelayakan Peperiksaan';
$topbar = 'Laporan Kelayakan Peperiksaan · '.$cfg['badge'] . ' (Semester ' . $semester . ')';
$active = 'kelayakan';
include 'partials/head.php';
?>

    <div class="notif-bar">
        <span><strong>Kelayakan Peperiksaan</strong> · <?php echo htmlspecialchars($cfg['konteks']); ?></span>
        <span class="role-tag"><?php echo $cfg['label']; ?></span>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Semakan Kelayakan · Sesi 2025/2026</h4>
            <a href="cetak-laporan.php?jenis=kelayakan" class="btn btn-sm btn-success" target="_blank">
                <svg class="icon icon-sm"><use href="#icon-pdf"/></svg> Jana PDF
            </a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Nama Pelajar</th>
                    <th>ID Pelajar</th>
                    <th>Peratus</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($kelayakan->num_rows > 0): ?>
                <?php while ($k = $kelayakan->fetch_assoc()): 
                    $peratus = kiraPeratus($k['jml_hadir'], $k['jml_lewat'], $k['jml_tidak_hadir']);
                    $layak = $peratus >= 80;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($k['nama']); ?></td>
                        <td><?php echo htmlspecialchars($k['id_pelajar_kod']); ?></td>
                        <td style="color:<?php echo $layak?'#0e5a2b':'#b13e3e'; ?>; font-weight:600;">
                            <?php echo $peratus; ?>%
                        </td>
                        <td><span class="status-badge <?php echo $layak?'status-layak':'status-tidak-layak'; ?>">
                            <?php echo $layak?'Layak':'Tidak Layak'; ?>
                        </span></td>
                        <td><?php echo $layak ? '—' : 'Kehadiran di bawah 80%'; ?></td>
                        
                        <!-- Kolum Tindakan -->
                        <td>
                            <?php if (!$layak): ?>
                                <?php if ($_SESSION['peranan'] === 'Penasihat Kelas'): ?>
                                    
                                    <!-- Penasihat Kelas: Boleh kawal status melalui dropdown -->
                                    <form method="POST" action="update-amaran.php" style="display:inline;">
                                        <input type="hidden" name="id_pelajar" value="<?php echo $k['id_pelajar']; ?>">
                                        <select name="status_amaran" onchange="this.form.submit()" style="padding:6px 10px; border-radius:20px; border:1px solid #d7dfe9; font-size:0.8rem; background:white; cursor:pointer;">
                                            <option value="Tiada" <?php echo $k['status_amaran'] == 'Tiada' ? 'selected' : ''; ?>>Tiada Amaran</option>
                                            <option value="Akan Dikeluarkan" <?php echo $k['status_amaran'] == 'Akan Dikeluarkan' ? 'selected' : ''; ?>>Akan Dikeluarkan</option>
                                            <option value="Telah Dikeluarkan" <?php echo $k['status_amaran'] == 'Telah Dikeluarkan' ? 'selected' : ''; ?>>Telah Dikeluarkan</option>
                                        </select>
                                    </form>
                                    <br>
                                    <a href="surat-amaran.php?id=<?php echo $k['id_pelajar']; ?>" class="btn btn-sm btn-danger" target="_blank" style="margin-top:5px;">
                                        <svg class="icon icon-sm"><use href="#icon-print"/></svg> Cetak Surat
                                    </a>

                                <?php else: ?>
                                    
                                    <!-- Pensyarah: Hanya boleh lihat sahaja -->
                                    <span class="status-badge" style="background:#fff3cd; color:#856404; border:1px solid #ffeeba;">
                                        <?php echo $k['status_amaran']; ?>
                                    </span>

                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #5b6f8a;">
                        Tiada pelajar dijumpai untuk Semester <?php echo $semester; ?>.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php include 'partials/foot.php'; ?>