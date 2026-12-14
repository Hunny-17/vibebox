<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../core/Mailer.php';
require_once __DIR__ . '/../../core/Validator.php';

class PasswordController extends Controller
{
    public function forgotForm(): void
    {
        $this->cleanupExpiredTokens();
        $this->view('auth/forgot', ['title' => 'Forgot Password']);
    }

    private function cleanupExpiredTokens(): void
    {
        try {
            $this->db->exec('DELETE FROM password_resets WHERE expires_at <= NOW()');
        } catch (PDOException $e) {
            ErrorHandler::log('PASSWORD', 'Cleanup expired tokens failed: ' . $e->getMessage());
        }
    }

    public function forgot(): void
    {
        $this->validateCsrf();
        $email = trim($_POST['email'] ?? '');
        RateLimiter::check('forgot_password_v2', 3, 600, strtolower($email)) || $this->fail('Too many requests. Please wait 10 minutes and try again.');

        $emailError = Validator::email($email);
        if ($emailError !== null) {
            $this->view('auth/forgot', ['title' => 'Forgot Password', 'error' => $emailError]);
            return;
        }

        try {
            $stmt = $this->db->prepare('SELECT id, email_verified FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            ErrorHandler::log('PASSWORD', 'DB error in forgot: ' . $e->getMessage());
            $this->view('auth/forgot', ['title' => 'Forgot Password', 'error' => 'Something went wrong. Please try again.']);
            return;
        }

        if ($user && (int) $user['email_verified'] === 1) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            try {
                $this->db->beginTransaction();
                $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
                $stmt->execute(['email' => $email]);
                $stmt = $this->db->prepare(
                    'INSERT INTO password_resets (email, token, expires_at)
                     VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                );
                $stmt->execute(['email' => $email, 'token' => $tokenHash]);
                $this->db->commit();
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                ErrorHandler::log('PASSWORD', 'Insert reset token failed: ' . $e->getMessage());
                $this->view('auth/forgot', ['title' => 'Forgot Password', 'error' => 'Something went wrong. Please try again.']);
                return;
            }

            if (!Mailer::sendResetLink($email, $token)) {
                ErrorHandler::log('PASSWORD', 'Reset email delivery failed.');
                $stmt = $this->db->prepare('DELETE FROM password_resets WHERE token = :token');
                $stmt->execute(['token' => $tokenHash]);
            }
        }

        Flash::success('If a verified account exists for that email, a reset link has been sent.');
        $this->redirect('/forgot-password');
    }

    public function resetForm(): void
    {
        $token = $_GET['token'] ?? '';

        if ($token === '') {
            $this->redirect('/login');
            return;
        }

        try {
            $row = $this->findResetByToken($token);
        } catch (PDOException $e) {
            ErrorHandler::log('PASSWORD', 'DB error opening reset form: ' . $e->getMessage());
            Flash::error('Something went wrong. Please request a new reset link.');
            $this->redirect('/forgot-password');
        }

        if (!$row) {
            Flash::error('Invalid or expired reset link.');
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token]);
    }

    public function reset(): void
    {
        $this->validateCsrf();
        RateLimiter::check('reset_password', 5, 600) || $this->fail('Too many reset attempts. Please request a new link.');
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

        $passwordError = Validator::password($newPassword);
        if ($passwordError !== null) {
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => $passwordError]);
            return;
        }

        try {
            $this->db->beginTransaction();
            $row = $this->findResetByToken($token, true);
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            ErrorHandler::log('PASSWORD', 'DB error in reset: ' . $e->getMessage());
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => 'Something went wrong. Please try again.']);
            return;
        }

        if (!$row) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::error('Invalid or expired reset link.');
            $this->redirect('/forgot-password');
            return;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        try {
            $stmt = $this->db->prepare(
                'UPDATE users
                 SET password = :password, remember_token = NULL,
                     session_version = session_version + 1, password_changed_at = NOW()
                 WHERE email = :email'
            );
            $stmt->execute(['password' => $hashedPassword, 'email' => $row['email']]);
            $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
            $stmt->execute(['email' => $row['email']]);
            $this->db->commit();
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            ErrorHandler::log('PASSWORD', 'Reset update failed: ' . $e->getMessage());
            $this->view('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'error' => 'Something went wrong. Please try again.']);
            return;
        }

        Flash::success('Password reset successfully. Please login.');
        RateLimiter::reset('reset_password');
        $this->redirect('/login');
    }

    private function findResetByToken(string $token, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT email FROM password_resets
                WHERE token IN (:token_hash, :legacy_token) AND expires_at > NOW()
                LIMIT 1';
        if ($forUpdate) $sql .= ' FOR UPDATE';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'token_hash' => hash('sha256', $token),
            'legacy_token' => $token,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
