<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/vendor/autoload.php";

function posljiEmail($prejemnik, $zadeva, $sporocilo) {

    $mail = new PHPMailer(true);

    try {
        // Nastavitve SMTP strežnika
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = getenv("SMTP_EMAIL");
        $mail->Password = getenv("SMTP_PASSWORD");
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Pošiljatelj in prejemnik
        $mail->setFrom(getenv("SMTP_EMAIL"), "Fitnes zapisnik");
        $mail->addAddress($prejemnik);

        // Vsebina sporočila
        $mail->CharSet = "UTF-8";
        $mail->Subject = $zadeva;
        $mail->Body = $sporocilo;

        $mail->send();

        return true;

    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}