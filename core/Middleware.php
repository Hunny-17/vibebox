<?php

class Middleware
{
    public static function auth(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            if (!empty($_COOKIE['remember_token'])) {
                require_once __DIR__ . '/../app/models/User.php';
                $db  = Database::getInstance();
                $userModel = new User($db);
                $user = $userModel->findByRememberToken(hash('sha256', $_COOKIE['remember_token']));
                if ($user && empty($user['is_banned'])) {
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['username']  = $user['username'];
                    $_SESSION['role']      = $user['role'];
                    return;
                }
            }

            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $db  = Database::getInstance();
        $stmt = $db->prepare('SELECT is_banned FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && !empty($user['is_banned'])) {
            session_destroy();
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header('Location: ' . BASE_URL . '/songs');
            exit;
        }
    }

    public static function guest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/songs');
            exit;
        }
    }
}
