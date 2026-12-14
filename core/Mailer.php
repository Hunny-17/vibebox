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
            $mail->Timeout    = 15;

            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Vibebox — Reset your password';
            $mail->Body    = '<p>You requested a password reset.</p>'
                           . '<p>Click the link below to reset your password:</p>'
                           . '<p><a href="' . BASE_URL . '/reset-password?token=' . urlencode($token) . '">Reset Password</a></p>'
                           . '<p>This link expires in 1 hour.</p>'
                           . '<p>If you did not request this, ignore this email.</p>';
            $mail->AltBody = 'Reset your Vibebox password: ' . BASE_URL
                           . '/reset-password?token=' . urlencode($token)
                           . ' (expires in 1 hour)';

            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function sendVerificationEmail(string $email, string $token): bool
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
            $mail->Timeout    = 15;

            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Vibebox — Verify your email';
            $mail->Body    = '<p>Welcome to Vibebox!</p>'
                           . '<p>Click the link below to verify your email address:</p>'
                           . '<p><a href="' . BASE_URL . '/verify-email?token=' . urlencode($token) . '">Verify Email</a></p>'
                           . '<p>This link expires in 24 hours.</p>'
                           . '<p>If you did not create an account, ignore this email.</p>';
            $mail->AltBody = 'Verify your Vibebox email: ' . BASE_URL
                           . '/verify-email?token=' . urlencode($token)
                           . ' (expires in 24 hours)';

            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
