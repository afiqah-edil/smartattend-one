<?php
require 'includes/session.php';
require 'config/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM pelajar WHERE id_pelajar = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}
header("Location: senarai.php?deleted=1");
exit;
?>