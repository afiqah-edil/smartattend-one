<?php
function buildSidebar($active, $cfg) {
    $items = [
        ['icon'=>'icon-dashboard', 'label'=>'Dashboard',                     'link'=>'dashboard.php', 'key'=>'dashboard'],
        ['icon'=>'icon-kehadiran', 'label'=>'Status Kehadiran',              'link'=>'kehadiran.php', 'key'=>'kehadiran'],
        ['icon'=>'icon-analisis',  'label'=>'Laporan Analisis Kehadiran',    'link'=>'analisis.php',  'key'=>'analisis'],
        ['icon'=>'icon-kelayakan', 'label'=>'Laporan Kelayakan Peperiksaan', 'link'=>'kelayakan.php', 'key'=>'kelayakan'],
        ['icon'=>'icon-senarai',   'label'=>'Senarai Pelajar',               'link'=>'senarai.php',   'key'=>'senarai'],
    ];
    if ($cfg['showDaftar']) {
        $items[] = ['icon'=>'icon-daftar', 'label'=>'Daftar Pelajar', 'link'=>'daftar-pelajar.php', 'key'=>'daftar'];
    }

    $html  = '<div class="sidebar-brand">';
    $html .= '<div class="logo-icon"><svg><use href="#icon-logo"/></svg></div>';
    $html .= '<span>SmartAttend</span></div>';
    $html .= '<ul class="nav-list">';
    foreach ($items as $it) {
        $cls = ($it['key'] === $active) ? 'active' : '';
        $html .= '<li class="'.$cls.'" onclick="window.location.href=\''.$it['link'].'\'">';
        $html .= '<svg class="icon"><use href="#'.$it['icon'].'"/></svg> '.$it['label'].'</li>';
    }
    $html .= '</ul>';
    $html .= '<div class="logout-btn" onclick="if(confirm(\'Log keluar?\')) window.location.href=\'logout.php\'">';
    $html .= '<svg class="icon"><use href="#icon-logout"/></svg> Log Keluar</div>';
    return $html;
}

function kiraPeratus($hadir, $lewat, $tidak_hadir) {
    $dikira = $hadir + $lewat + $tidak_hadir;
    if ($dikira == 0) return 0;
    return round((($hadir + $lewat) / $dikira) * 100);
}

function formatTarikh($tarikh) {
    $bulan = ['Januari','Februari','Mac','April','Mei','Jun',
              'Julai','Ogos','September','Oktober','November','Disember'];
    $d = new DateTime($tarikh);
    return $d->format('j').' '.$bulan[(int)$d->format('n') - 1].' '.$d->format('Y');
}

function badgeStatus($status) {
    switch ($status) {
        case 'Hadir':         return '<span class="status-badge status-hadir">Hadir</span>';
        case 'Lewat':         return '<span class="status-badge status-lewat">Lewat</span>';
        case 'Tidak Hadir':   return '<span class="status-badge status-tidak-hadir">Tidak Hadir</span>';
        case 'Cuti Bersebab': return '<span class="status-badge" style="background:#e8edf5;color:#1e3a5f;">Cuti Bersebab</span>';
        default:              return '<span class="status-badge" style="background:#f1f5f9;color:#94a3b8;">Tiada Rekod</span>';
    }
}
?>