<?php
require 'includes/session.php';
require 'config/db.php';
require 'includes/functions.php';

$cfg = getConfig($conn);

// Tambah pengesahan ni supaya tak crash
if (!$cfg || !isset($cfg['id_kelas']) || $cfg['id_kelas'] === 0) {
    die("Ralat: Data kelas anda tidak dijumpai dalam sistem. Sila hubungi admin atau Log Keluar.");
}

$id_kelas = $cfg['id_kelas'];

// Kira jumlah pelajar
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM pelajar WHERE id_kelas = ?");
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$jumlah_pelajar = $stmt->get_result()->fetch_assoc()['c'];

// Kehadiran hari ini
$stmt = $conn->prepare("SELECT 
        SUM(CASE WHEN r.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
        SUM(CASE WHEN r.status = 'Tidak Hadir' THEN 1 ELSE 0 END) AS tidak_hadir,
        SUM(CASE WHEN r.status = 'Lewat' THEN 1 ELSE 0 END) AS lewat
    FROM rekod_kehadiran r
    JOIN pelajar p ON r.id_pelajar = p.id_pelajar
    WHERE r.tarikh = CURDATE() AND p.id_kelas = ?");
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$stat = $stmt->get_result()->fetch_assoc();
$hadir = $stat['hadir'] ?? 0;
$tidak_hadir = $stat['tidak_hadir'] ?? 0;
$lewat = $stat['lewat'] ?? 0;

// Senarai 5 pelajar
$stmt = $conn->prepare("SELECT p.*, k.nama_kelas FROM pelajar p
    JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.id_kelas = ? LIMIT 5");
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$pelajar_list = $stmt->get_result();

$title = 'Dashboard';
$topbar = 'Dashboard '.$cfg['label'].' · '.$cfg['nama'];
$active = 'dashboard';
include 'partials/head.php';
?>

    <!-- INFO KONTEKS -->
    <div class="info-box">
        <div>
            <h4>
                <svg class="icon icon-sm" style="vertical-align:middle;margin-right:6px;">
                    <use href="#<?php echo $cfg['badgeIcon']; ?>"/>
                </svg>
                <?php echo $_SESSION['peranan'] === 'Pensyarah' ? 'Kursus Diajar' : 'Kelas Penasihat'; ?>
            </h4>
            <p><strong><?php echo htmlspecialchars($cfg['konteks']); ?></strong></p>
        </div>
        <span class="badge badge-green">
            <svg class="icon icon-sm"><use href="#<?php echo $cfg['badgeIcon']; ?>"/></svg>
            <?php echo htmlspecialchars($cfg['badge']); ?>
        </span>
    </div>

    <!-- STATUS KEHADIRAN -->
    <div class="info-box" style="border-left-color:#1f7840;">
        <div>
            <h4>Status Kehadiran Hari Ini</h4>
            <p><?php echo $hadir; ?> pelajar hadir, <?php echo $tidak_hadir; ?> tidak hadir, <?php echo $lewat; ?> lewat</p>
        </div>
        <button class="btn" onclick="window.location.href='kehadiran.php'">
            <svg class="icon icon-sm"><use href="#icon-kehadiran"/></svg> Lihat Status Penuh
        </button>
    </div>

    <!-- SENARAI PELAJAR -->
    <div class="card">
        <div class="card-header">
            <h4>Senarai Pelajar · <?php echo htmlspecialchars($cfg['badge']); ?></h4>
            <?php if ($cfg['showDaftar']): ?>
            <button class="btn btn-sm btn-success" onclick="window.location.href='daftar-pelajar.php'">
                <svg class="icon icon-sm"><use href="#icon-daftar"/></svg> Daftar
            </button>
            <?php endif; ?>
        </div>
        <table>
            <thead><tr><th>Nama</th><th>No. KP</th><th>Jantina</th><th>Kelas</th></tr></thead>
            <tbody>
                <?php while ($p = $pelajar_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['nama']); ?></td>
                    <td><?php echo htmlspecialchars($p['no_kp']); ?></td>
                    <td><?php echo htmlspecialchars($p['jantina']); ?></td>
                    <td><?php echo htmlspecialchars($p['nama_kelas']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

<?php include 'partials/foot.php'; ?>