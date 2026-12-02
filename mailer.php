<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function hantarEmel($kepada, $nama, $subjek, $body_html) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'emel.admin.smartattend@gmail.com'; // Ganti dengan emel anda
        $mail->Password   = 'lkph jgei gkjt nfmy'; // App Password 16 aksara
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('emel.admin.smartattend@gmail.com', 'SmartAttend System');
        $mail->addAddress($kepada, $nama);
        $mail->isHTML(true);
        $mail->Subject = $subjek;
        $mail->Body    = $body_html;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>