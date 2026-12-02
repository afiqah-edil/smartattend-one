<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);
$semester = $cfg['semester'];
$id_kelas_all = $cfg['id_kelas_all'];

// Query baharu: Guna IN(...) untuk multi-kelas, dan tapis ikut semester
$stmt = $conn->prepare("SELECT p.*, k.nama_kelas FROM pelajar p
    JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.id_kelas IN ($id_kelas_all) AND p.semester = ?
    ORDER BY p.nama");
$stmt->bind_param('s', $semester);
$stmt->execute();
$pelajar_list = $stmt->get_result();

$title = 'Senarai Pelajar';
$topbar = 'Senarai Pelajar · '.$cfg['badge'] . ' (Semester ' . $semester . ')';
$active = 'senarai';
include 'partials/head.php';
?>

    <div class="notif-bar">
        <span><strong>Senarai Pelajar</strong> · <?php echo htmlspecialchars($cfg['konteks']); ?></span>
        <span class="badge"><svg class="icon icon-sm"><use href="#<?php echo $cfg['badgeIcon']; ?>"/></svg> <?php echo htmlspecialchars($cfg['badge']); ?></span>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Senarai Pelajar (Semester <?php echo $semester; ?>)</h4>
            <div style="display:flex;gap:8px;">
                <input class="search-box" placeholder="Cari pelajar..." style="min-width:200px;" />
                
                <?php if ($cfg['showDaftar']): ?>
                
                <!-- Butang Daftar Manual -->
                <button class="btn btn-sm btn-success" onclick="window.location.href='daftar-pelajar.php'">
                    <svg class="icon icon-sm"><use href="#icon-daftar"/></svg> Daftar
                </button>
                
                <!-- Butang Import CSV -->
                <a href="import-pelajar.php" class="btn btn-sm btn-outline" style="border-color:#1f7840; color:#1f7840; font-weight:600;">
                    <svg class="icon icon-sm"><use href="#icon-upload"/></svg> Import CSV
                </a>

                <!-- Butang Export Excel -->
                <a href="export-excel.php" class="btn btn-sm btn-outline" style="background:#1f7840; color:white; border:none;">
                    <svg class="icon icon-sm"><use href="#icon-save"/></svg> Export Excel
                </a>
                
                <?php endif; ?>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>No. KP</th>
                    <th>Jantina</th>
                    <th>Kelas</th>
                    <?php if ($cfg['showDaftar']): ?>
                    <th>Tindakan</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($pelajar_list->num_rows > 0): ?>
                <?php while ($p = $pelajar_list->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['nama']); ?></td>
                        <td><?php echo htmlspecialchars($p['no_kp']); ?></td>
                        <td><?php echo htmlspecialchars($p['jantina']); ?></td>
                        <td><?php echo htmlspecialchars($p['nama_kelas']); ?></td>
                        
                        <?php if ($cfg['showDaftar']): ?>
                        <td>
                            <a href="kemaskini.php?id=<?php echo $p['id_pelajar']; ?>" class="btn btn-sm btn-outline">
                                <svg class="icon icon-sm"><use href="#icon-edit"/></svg> Kemaskini
                            </a>
                            <a href="padam-pelajar.php?id=<?php echo $p['id_pelajar']; ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Padam pelajar ini?')">
                                <svg class="icon icon-sm"><use href="#icon-delete"/></svg> Padam
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo $cfg['showDaftar'] ? '5' : '4'; ?>" style="text-align: center; color: #5b6f8a;">
                        Tiada pelajar dijumpai untuk Semester <?php echo $semester; ?>.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php include 'partials/foot.php'; ?>