<?php

// ========================================
// AuthController - Xu ly xac thuc nguoi dung
// Chuc nang: dang ky, dang nhap, dang xuat,
// xac thuc email (PHPMailer), quen mat khau, rate limiting
// ========================================

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../core/Mailer.php';
require_once __DIR__ . '/../../core/Middleware.php';
require_once __DIR__ . '/../../core/Validator.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller
{
    public function loginForm(): void
    {
        $oldEmail = $_SESSION['_auth_old_email'] ?? '';
        unset($_SESSION['_auth_old_email']);
        $this->view('auth/login', [
            'title' => 'Login',
            'oldEmail' => $oldEmail,
        ]);
    }

    public function login(): void
    {
        $this->validateCsrf();
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);
        $_SESSION['_auth_old_email'] = $email;
        RateLimiter::check('login', 5, 300, strtolower($email)) || $this->fail('Too many login attempts. Please try again later.');

        if ($email === '' || $password === '') {
            Flash::error('Email and password are required.');
            $this->redirect('/login');
        }

        $err = Validator::email($email);
        if ($err !== null) {
            $this->fail($err);
        }

        $userModel = new User($this->db);
        $user      = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            Flash::error('Invalid email or password.');
            $this->redirect('/login');
        }

        if (empty($user['email_verified'])) {
            Flash::error('Please verify your email before logging in.');
            $_SESSION['unverified_email'] = $email;
            $this->redirect('/login');
        }

        if (!empty($user['is_banned'])) {
            Flash::error('Your account has been suspended.');
            $this->redirect('/login');
        }

        Middleware::createSession($user);
        RateLimiter::reset('login', strtolower($email));
        unset($_SESSION['_auth_old_email']);

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $userModel->updateRememberToken($user['id'], hash('sha256', $token));
            $isSecure = Security::isSecureRequest();
            setcookie('remember_token', $token, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $this->redirect('/home');
    }

    public function registerForm(): void
    {
        $oldInput = $_SESSION['_auth_old_register'] ?? [];
        unset($_SESSION['_auth_old_register']);
        $this->view('auth/register', [
            'title' => 'Register',
            'oldInput' => is_array($oldInput) ? $oldInput : [],
        ]);
    }

    public function register(): void
    {
        $this->validateCsrf();
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';
        $_SESSION['_auth_old_register'] = ['username' => $username, 'email' => $email];
        RateLimiter::check('register_v2', 5, 300, strtolower($email)) || $this->fail('Too many registration attempts. Please wait 5 minutes and try again.');

        if ($username === '' || $email === '' || $password === '') {
            Flash::error('All fields are required.');
            $this->redirect('/register');
        }

        $err = Validator::username($username);
        if ($err !== null) { $this->fail($err); }

        $err = Validator::email($email);
        if ($err !== null) { $this->fail($err); }

        if ($password !== $confirm) {
            Flash::error('Passwords do not match.');
            $this->redirect('/register');
        }

        $err = Validator::password($password);
        if ($err !== null) { $this->fail($err); }

        $userModel = new User($this->db);

        $token = bin2hex(random_bytes(32));

        try {
            $userModel->create([
                'username'           => $username,
                'email'              => $email,
                'password'           => password_hash($password, PASSWORD_DEFAULT),
                'role'               => 'user',
                'email_verified'     => 0,
                'verification_token' => hash('sha256', $token),
                'verification_expires_at' => date('Y-m-d H:i:s', time() + 86400),
            ]);

            if (!Mailer::sendVerificationEmail($email, $token)) {
                ErrorHandler::log('AUTH', 'Verification email delivery failed during registration.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) {
                ErrorHandler::log('AUTH', 'Registration could not be stored.');
                Flash::error('Registration failed. Please try again.');
                $this->redirect('/register');
            }
        }

        unset($_SESSION['_auth_old_register']);
        Flash::success('If registration is available, a verification link will be sent. Check your inbox or try signing in.');
        $this->redirect('/login');
    }

    public function verify(): void
    {
        $token = trim($_GET['token'] ?? '');

        if ($token === '') {
            Flash::error('Invalid verification link.');
            $this->redirect('/login');
        }

        $userModel = new User($this->db);
        $user = $userModel->findByVerificationToken($token);

        if (!$user) {
            Flash::error('Invalid or expired verification link.');
            $this->redirect('/login');
        }

        if ((int) $user['email_verified'] === 1) {
            Flash::success('Email already verified. You can login.');
            $this->redirect('/login');
        }

        if (!$userModel->verifyEmail((int) $user['id'], $token)) {
            Flash::error('Invalid or expired verification link.');
            $this->redirect('/login');
        }
        Flash::success('Email verified successfully! You can now login.');
        $this->redirect('/login');
    }

    public function resendVerification(): void
    {
        $this->validateCsrf();
        $email = trim($_POST['email'] ?? '');
        RateLimiter::check('resend_verification_v2', 3, 300, strtolower($email)) || $this->fail('Too many requests. Please wait 5 minutes and try again.');

        if ($email === '') {
            Flash::error('Email is required.');
            $this->redirect('/login');
        }

        $userModel = new User($this->db);
        $user = $userModel->findByEmail($email);

        if ($user && empty($user['email_verified'])) {
            $token = bin2hex(random_bytes(32));
            if ($userModel->setVerificationToken((int) $user['id'], $token, $email) && !Mailer::sendVerificationEmail($email, $token)) {
                ErrorHandler::log('AUTH', 'Verification email delivery failed during resend.');
            }
        }

        Flash::success('If this account needs verification, a link will be sent.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        $this->validateCsrf();
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $userModel = new User($this->db);
            $userModel->updateRememberToken($userId, null);
        }
        Middleware::destroySession();
        $this->redirect('/login?logged_out=1');
    }
}
