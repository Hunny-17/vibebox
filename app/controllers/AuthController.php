<?php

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
        $this->view('auth/login', [
            'title' => 'Login',
        ]);
    }

    public function login(): void
    {
        $this->validateCsrf();
        RateLimiter::check('login', 5, 300) || $this->fail('Too many login attempts. Please try again later.');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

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

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $userModel->updateRememberToken($user['id'], hash('sha256', $token));
            setcookie('remember_token', $token, time() + 86400 * 30, '/', '', false, true);
        }

        $this->redirect('/songs');
    }

    public function registerForm(): void
    {
        $this->view('auth/register', [
            'title' => 'Register',
        ]);
    }

    public function register(): void
    {
        $this->validateCsrf();
        RateLimiter::check('register', 3, 600) || $this->fail('Too many registration attempts. Please try again later.');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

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

        if ($userModel->findByEmail($email)) {
            Flash::error('Email is already registered.');
            $this->redirect('/register');
        }

        if ($userModel->findByUsername($username)) {
            Flash::error('Username is already taken.');
            $this->redirect('/register');
        }

        $token = bin2hex(random_bytes(32));

        try {
            $userModel->create([
                'username'           => $username,
                'email'              => $email,
                'password'           => password_hash($password, PASSWORD_DEFAULT),
                'role'               => 'user',
                'email_verified'     => 0,
                'verification_token' => $token,
            ]);

            $sent = Mailer::sendVerificationEmail($email, $token);

            if (!$sent) {
                ErrorHandler::log('AUTH', 'Failed to send verification email to ' . $email);
            }
        } catch (PDOException $e) {
            ErrorHandler::log('AUTH', 'Register failed: ' . $e->getMessage());
            Flash::error('Registration failed. Please try again.');
            $this->redirect('/register');
        }

        Flash::success('Registration successful! Please check your email to verify your account.');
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

        $userModel->verifyEmail($user['id']);
        Flash::success('Email verified successfully! You can now login.');
        $this->redirect('/login');
    }

    public function resendVerification(): void
    {
        $this->validateCsrf();
        RateLimiter::check('resend_verification', 2, 300) || $this->fail('Too many requests. Please try again later.');

        $email = trim($_POST['email'] ?? '');

        if ($email === '') {
            Flash::error('Email is required.');
            $this->redirect('/login');
        }

        $userModel = new User($this->db);
        $user = $userModel->findByEmail($email);

        if (!$user) {
            Flash::success('If the email exists, a verification link has been sent.');
            $this->redirect('/login');
        }

        if ((int) $user['email_verified'] === 1) {
            Flash::success('Email is already verified. You can login.');
            $this->redirect('/login');
        }

        $token = bin2hex(random_bytes(32));
        $userModel->setVerificationToken((int) $user['id'], $token);
        Mailer::sendVerificationEmail($email, $token);

        Flash::success('A new verification link has been sent to your email.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $userModel = new User($this->db);
            $userModel->updateRememberToken($userId, null);
        }
        Middleware::destroySession();
        $this->redirect('/login');
    }
}
