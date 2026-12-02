<?php
// Benarkan akses dari mana-mana (Penting untuk test dari Pi)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// ==========================================
// 1. SAMBUNGAN DATABASE
// ==========================================
// Ganti dengan setting XAMPP/Hosting anda
$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'sistem_kehadiran'; // Nama DB anda

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'DB connection failed']);
    exit;
}

// ==========================================
// 2. TERIMA DATA DARI RASPBERRY PI
// ==========================================
// Data ini nanti akan dihantar oleh Python
$no_kp = $_POST['no_kp'] ?? '';
$id_kursus = $_POST['id_kursus'] ?? 1; // Default ID kursus (untuk test)

if (empty($no_kp)) {
    echo json_encode(['status' => 'error', 'message' => 'No KP tidak diterima']);
    exit;
}

// ==========================================
// 3. CARI PELAJAR DALAM DATABASE
// ==========================================
$stmt = $conn->prepare("SELECT id_pelajar, nama FROM pelajar WHERE no_kp = ?");
$stmt->bind_param("s", $no_kp);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $pelajar = $result->fetch_assoc();
    $id_pelajar = $pelajar['id_pelajar'];
    $nama_penuh = $pelajar['nama'];
    
    $tarikh = date('Y-m-d');
    $masa = date('H:i:s');

    // ==========================================
    // 4. MASUKKAN REKOD KEHADIRAN
    // ==========================================
    // Elak duplicate: Semak kalau dah scan hari ni
    $check = $conn->prepare("SELECT id_kehadiran FROM rekod_kehadiran WHERE id_pelajar = ? AND id_kursus = ? AND tarikh = ?");
    $check->bind_param("iis", $id_pelajar, $id_kursus, $tarikh);
    $check->execute();
    
    if ($check->get_result()->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO rekod_kehadiran (id_pelajar, id_kursus, tarikh, masa_masuk, status) VALUES (?, ?, ?, ?, 'Hadir')");
        $insert->bind_param("iiss", $id_pelajar, $id_kursus, $tarikh, $masa);
        $insert->execute();
        $message = "Kehadiran berjaya direkodkan";
    } else {
        $message = "Kehadiran sudah direkodkan hari ini";
    }
    
    // ==========================================
    // 5. HANTAR RESPONSE KE RASPBERRY PI
    // ==========================================
    // Pi perlukan NAMA dan NO KP untuk papar di LCD
    echo json_encode([
        'status' => 'success',
        'message' => $message,
        'nama' => $nama_penuh,
        'no_kp' => $no_kp
    ]);
    
} else {
    echo json_encode(['status' => 'error', 'message' => 'Pelajar tidak dijumpai']);
}

$conn->close();
?>