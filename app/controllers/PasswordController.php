<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../core/Mailer.php';

class PasswordController extends Controller
{
    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['title' => 'Forgot Password']);
    }

    public function forgot(): void
    {
        $this->validateCsrf();
        RateLimiter::check('forgot_password', 3, 600) || $this->fail('Too many requests. Please try again later.');
        $email = trim($_POST['email'] ?? '');

        if ($email === '') {
            $this->view('auth/forgot', ['title' => 'Forgot Password', 'error' => 'Please enter your email.']);
            return;
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        if (!$stmt->fetch()) {
            $this->view('auth/forgot', ['title' => 'Forgot Password', 'error' => 'No account found with that email.']);
            return;
        }

        $token = bin2hex(random_bytes(32));

        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
        );
        $stmt->execute(['email' => $email, 'token' => $token]);

        Mailer::sendResetLink($email, $token);

        $_SESSION['flash_success'] = 'Check your email for the reset link.';
        $this->redirect('/forgot-password');
    }

    public function resetForm(): void
    {
        $token = $_GET['token'] ?? '';

        if ($token === '') {
            $this->redirect('/login');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT email FROM password_resets WHERE token = :token AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        if (!$row) {
            $_SESSION['flash_success'] = 'Invalid or expired reset link.';
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token]);
    }

    public function reset(): void
    {
        $this->validateCsrf();
        $token            = $_POST['token'] ?? '';
        $newPassword      = $_POST['password'] ?? '';
        $confirmPassword  = $_POST['password_confirm'] ?? '';

        if ($token === '' || $newPassword === '' || $confirmPassword === '') {
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => 'All fields are required.']);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => 'Passwords do not match.']);
            return;
        }

        if (strlen($newPassword) < 6) {
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => 'Password must be at least 6 characters.']);
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT email FROM password_resets WHERE token = :token AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        if (!$row) {
            $_SESSION['flash_success'] = 'Invalid or expired reset link.';
            $this->redirect('/forgot-password');
            return;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE email = :email');
        $stmt->execute(['password' => $hashedPassword, 'email' => $row['email']]);

        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
        $stmt->execute(['email' => $row['email']]);

        session_regenerate_id(true);
        $_SESSION['flash_success'] = 'Password reset successfully.';
        $this->redirect('/login');
    }
}
