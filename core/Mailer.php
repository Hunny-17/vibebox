<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    public static function sendResetLink(string $email, string $token): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;

            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Vibebox — Reset your password';
            $mail->Body    = '<p>You requested a password reset.</p>'
                           . '<p>Click the link below to reset your password:</p>'
                           . '<p><a href="' . BASE_URL . '/reset-password?token=' . urlencode($token) . '">Reset Password</a></p>'
                           . '<p>This link expires in 1 hour.</p>'
                           . '<p>If you did not request this, ignore this email.</p>';

            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
