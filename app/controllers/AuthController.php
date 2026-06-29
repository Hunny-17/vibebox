<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->view('auth/login', [
            'title' => 'Login',
            'error' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
    }

    public function login(): void
    {
        $this->validateCsrf();
        RateLimiter::check('login', 5, 300) || $this->fail('Too many login attempts. Please try again later.');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if ($email === '' || $password === '') {
            $_SESSION['flash_error'] = 'Email and password are required.';
            $this->redirect('/login');
        }

        $userModel = new User($this->db);
        $user      = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['flash_error'] = 'Invalid email or password.';
            $this->redirect('/login');
        }

        if (!empty($user['is_banned'])) {
            $_SESSION['flash_error'] = 'Your account has been suspended.';
            $this->redirect('/login');
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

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
            'error' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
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
            $_SESSION['flash_error'] = 'All fields are required.';
            $this->redirect('/register');
        }

        if ($password !== $confirm) {
            $_SESSION['flash_error'] = 'Passwords do not match.';
            $this->redirect('/register');
        }

        if (strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Password must be at least 6 characters.';
            $this->redirect('/register');
        }

        $userModel = new User($this->db);

        if ($userModel->findByEmail($email)) {
            $_SESSION['flash_error'] = 'Email is already registered.';
            $this->redirect('/register');
        }

        if ($userModel->findByUsername($username)) {
            $_SESSION['flash_error'] = 'Username is already taken.';
            $this->redirect('/register');
        }

        try {
            $userModel->create([
                'username' => $username,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => 'user',
            ]);
        } catch (PDOException $e) {
            ErrorHandler::log('AUTH', 'Register failed: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Registration failed. Please try again.';
            $this->redirect('/register');
        }

        session_regenerate_id(true);
        $_SESSION['flash_error'] = null;
        $_SESSION['flash_success'] = 'Registration successful. Please login.';
        $this->redirect('/login');
    }

    public function logout(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $userModel = new User($this->db);
            $userModel->updateRememberToken($userId, null);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        session_destroy();
        $this->redirect('/login');
    }
}
