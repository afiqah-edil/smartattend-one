<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmartAttend · <?php echo $title ?? 'Sistem'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
<?php include __DIR__ . '/icons.php'; ?>
<div class="app">
    <div class="sidebar">
        <?php echo buildSidebar($active ?? '', $cfg); ?>
    </div>
    
    <div class="main">
        <div class="topbar">
            <h2><?php echo $topbar ?? ''; ?></h2>
            
            <div style="display:flex; align-items:center; gap:16px;">
                
                <!-- Dropdown Semester (Khas Penasihat Kelas) -->
                <?php if (isset($_SESSION['peranan']) && $_SESSION['peranan'] === 'Penasihat Kelas'): ?>
                    <?php if (isset($cfg['pilihan_semester']) && is_array($cfg['pilihan_semester'])): ?>
                    <form method="POST" action="tukar-semester.php" style="margin:0;">
                        <select name="semester" onchange="this.form.submit()" style="padding:6px 12px; border-radius:20px; border:1px solid #d7dfe9; background:#f8faff; font-size:0.85rem; font-weight:600; color:#1e3a5f; cursor:pointer;">
                            
                            <?php 
                            // Loop ikut pilihan semester (1&2 atau 3&4)
                            foreach ($cfg['pilihan_semester'] as $sem): 
                            ?>
                                <option value="<?php echo $sem; ?>" <?php echo ($cfg['semester'] == $sem) ? 'selected' : ''; ?>>
                                    Semester <?php echo $sem; ?>
                                </option>
                            <?php endforeach; ?>
                            
                        </select>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Dropdown Tukar Subjek (Khas Pensyarah) -->
                <?php if (isset($_SESSION['peranan']) && $_SESSION['peranan'] === 'Pensyarah' && isset($cfg['semua_mengajar']) && count($cfg['semua_mengajar']) > 1): ?>
                <form method="POST" action="tukar-subjek.php" style="margin:0;">
                    <select name="active_key" onchange="this.form.submit()" style="padding:6px 12px; border-radius:20px; border:1px solid #d7dfe9; background:#f8faff; font-size:0.85rem; font-weight:600; color:#1e3a5f; cursor:pointer;">
                        <?php foreach ($cfg['semua_mengajar'] as $k): 
                            $key = $k['id_kursus'] . '-' . $k['id_kelas'];
                            $current_active = $cfg['id_kursus'] . '-' . $cfg['id_kelas'];
                        ?>
                            <option value="<?php echo $key; ?>" <?php echo ($current_active == $key) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($k['kod_kursus'] . ' (' . $k['nama_kelas'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php endif; ?>

                <!-- Tarikh -->
                <div class="date-badge"><?php echo formatTarikh(date('Y-m-d')); ?></div>
            </div>
        </div>
        
        <!-- INI PENTING: Tag pembuka .content -->
        <div class="content">