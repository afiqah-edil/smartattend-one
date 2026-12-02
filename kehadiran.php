<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$semester = $cfg['semester'];
$id_kelas_all = $cfg['id_kelas_all'];
$tarikh = $_GET['tarikh'] ?? date('Y-m-d');

// Query baharu: Guna IN(...) untuk multi-kelas, dan tapis ikut semester
$stmt = $conn->prepare("SELECT p.nama, p.id_pelajar_kod, p.id_pelajar,
        r.tarikh, r.masa_masuk, r.status
    FROM pelajar p
    LEFT JOIN rekod_kehadiran r ON p.id_pelajar = r.id_pelajar AND r.tarikh = ?
    WHERE p.id_kelas IN ($id_kelas_all) AND p.semester = ?
    ORDER BY p.nama");
$stmt->bind_param('ss', $tarikh, $semester);
$stmt->execute();
$rekod = $stmt->get_result();

$title = 'Status Kehadiran';
$topbar = 'Status Kehadiran · '.$cfg['badge'] . ' (Semester ' . $semester . ')';
$active = 'kehadiran';
include 'partials/head.php';
?>

    <div class="notif-bar">
        <span><strong><?php echo htmlspecialchars($cfg['konteks']); ?></strong></span>
        <span class="badge"><svg class="icon icon-sm"><use href="#<?php echo $cfg['badgeIcon']; ?>"/></svg> <?php echo htmlspecialchars($cfg['badge']); ?></span>
    </div>

    <form method="GET" class="filter-row">
        <input type="date" name="tarikh" value="<?php echo $tarikh; ?>" onchange="this.form.submit()" />
        <input class="search-box" placeholder="Cari pelajar..." />
    </form>

    <div class="card">
        <div class="card-header">
            <h4>Rekod Kehadiran · <?php echo formatTarikh($tarikh); ?></h4>
            <span style="font-size:0.8rem; color:#5b6f8a; display:inline-flex; align-items:center; gap:6px;">
                <svg class="icon icon-sm"><use href="#icon-face"/></svg>
                Auto-rekod oleh FaceID AI
            </span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Nama Pelajar</th>
                    <th>ID Pelajar</th>
                    <th>Tarikh</th>
                    <th>Masa Masuk</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($rekod->num_rows > 0): ?>
                <?php while ($r = $rekod->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r['nama']); ?></td>
                        <td><?php echo htmlspecialchars($r['id_pelajar_kod']); ?></td>
                        <td><?php echo $r['tarikh'] ? date('d M Y', strtotime($r['tarikh'])) : '—'; ?></td>
                        <td><?php echo $r['masa_masuk'] ? date('h:i A', strtotime($r['masa_masuk'])) : '--:--'; ?></td>
                        <td><?php echo badgeStatus($r['status']); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #5b6f8a;">
                        Tiada pelajar dijumpai untuk Semester <?php echo $semester; ?>.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php include 'partials/foot.php'; ?>