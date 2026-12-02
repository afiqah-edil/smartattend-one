<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

function getConfig($conn) {
    $role = $_SESSION['peranan'] ?? 'Tiada';
    $nama = $_SESSION['nama'] ?? 'Pengguna';
    $id   = $_SESSION['id_pengguna'] ?? 0;

    if ($role === 'Pensyarah') {
        $sql = "SELECT k.id_kursus, k.kod_kursus, k.nama_kursus, k.lab, k.semester, kl.id_kelas, kl.kod_kelas, kl.nama_kelas
                FROM pensyarah_kursus pk
                JOIN kursus k ON pk.id_kursus = k.id_kursus
                JOIN kelas kl ON pk.id_kelas = kl.id_kelas
                WHERE pk.id_pengguna = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $senarai_mengajar = [];
        $kelas_ids = [];
        while ($row = $result->fetch_assoc()) {
            $senarai_mengajar[] = $row;
            $kelas_ids[] = $row['id_kelas'];
        }

        $active_key = $_SESSION['active_key'] ?? null;
        $active_row = $senarai_mengajar[0] ?? null;
        foreach ($senarai_mengajar as $sk) {
            $key = $sk['id_kursus'] . '-' . $sk['id_kelas'];
            if ($key === $active_key) {
                $active_row = $sk;
                break;
            }
        }

        return [
            'label'         => 'Pensyarah',
            'nama'          => $nama,
            'konteks'       => ($active_row['kod_kursus'] ?? '-') . ' - ' . ($active_row['nama_kursus'] ?? '-'),
            'badge'         => ($active_row['nama_kelas'] ?? '-') . ' · ' . ($active_row['lab'] ?? 'Lab'),
            'badgeIcon'     => 'icon-lab',
            'showDaftar'    => false,
            'id_kelas'      => $active_row['id_kelas'] ?? 0,
            'id_kelas_all'  => implode(',', array_unique($kelas_ids)),
            'id_kursus'     => $active_row['id_kursus'] ?? 0,
            'semester'      => $active_row['semester'] ?? '1',
            'semua_mengajar'=> $senarai_mengajar
        ];
            } else {
        // PENASIHAT KELAS
        $sql = "SELECT kl.id_kelas, kl.kod_kelas, kl.nama_kelas, kl.semester
                FROM penasihat_kelas pk
                JOIN kelas kl ON pk.id_kelas = kl.id_kelas
                WHERE pk.id_pengguna = ?
                LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        
        $kod_kelas = $row['kod_kelas'] ?? '';
        $sem_penasihat = $_SESSION['semester_penasihat'] ?? null;

        // --- INI BAHAGIAN PALING PENTING ---
        if ($kod_kelas === '1DVM-IPD') {
            $pilihan_semester = ['1', '2']; // 1 DVM = Sem 1 & 2 SAHAJA
            if (!in_array($sem_penasihat, $pilihan_semester)) $sem_penasihat = '1';
        } elseif ($kod_kelas === '2DVM-IPD') {
            $pilihan_semester = ['3', '4']; // 2 DVM = Sem 3 & 4 SAHAJA
            if (!in_array($sem_penasihat, $pilihan_semester)) $sem_penasihat = '3';
        } else {
            $pilihan_semester = ['1']; 
            $sem_penasihat = '1';
        }
        // -----------------------------------

        return [
            'label'      => 'Penasihat Kelas',
            'nama'       => $nama,
            'konteks'    => ($row['nama_kelas'] ?? '-') . ' (Semester ' . $sem_penasihat . ')',
            'badge'      => $row['nama_kelas'] ?? '-',
            'badgeIcon'  => 'icon-kelas',
            'showDaftar' => true,
            'id_kelas'   => $row['id_kelas'] ?? 0,
            'id_kelas_all' => $row['id_kelas'] ?? '0',
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'id_kursus'  => null,
            'semester'   => $sem_penasihat,
            'kod_kelas'  => $kod_kelas,
            'pilihan_semester' => $pilihan_semester, 
            'semua_mengajar' => []
        ];
    }
        }  