<?php

require_once __DIR__ . "/email_config.php";

require_once __DIR__ . "/../vendor/phpmailer/src/Exception.php";
require_once __DIR__ . "/../vendor/phpmailer/src/PHPMailer.php";
require_once __DIR__ . "/../vendor/phpmailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($recipientEmail, $subject, $htmlBody, $altBody = "")
{
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        error_log("Aapatma Saath: Invalid recipient email address.");
        return false;
    }

    $mail = new PHPMailer(true);

    try {

        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        $mail->Timeout = 10;
        $mail->CharSet = "UTF-8";

        // Sender
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);

        // Recipient
        $mail->addAddress($recipientEmail);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $altBody ?: strip_tags($htmlBody);

        // Send email
        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log("Aapatma Saath Email Error: " . $mail->ErrorInfo);

        return false;
    }
}