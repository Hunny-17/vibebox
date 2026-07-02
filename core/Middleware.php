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
                    self::createSession($user);
                    return;
                }
            }

            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $db  = Database::getInstance();
        $stmt = $db->prepare('SELECT is_banned, session_version FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !empty($user['is_banned'])) {
            self::destroySession();
            header('Location: ' . BASE_URL . '/login?banned=1');
            exit;
        }

        $storedVersion = (int) ($user['session_version'] ?? 1);
        $sessionVersion = (int) ($_SESSION['_session_version'] ?? 0);
        if ($sessionVersion > 0 && $sessionVersion !== $storedVersion) {
            self::destroySession();
            header('Location: ' . BASE_URL . '/login?reauth=1');
            exit;
        }

        $lastActivity = $_SESSION['_last_activity'] ?? 0;
        if ($lastActivity > 0 && (time() - $lastActivity) > SESSION_TIMEOUT) {
            self::destroySession();
            header('Location: ' . BASE_URL . '/login?expired=1');
            exit;
        }

        $_SESSION['_last_activity'] = time();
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

    public static function createSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id']          = (int) $user['id'];
        $_SESSION['username']         = $user['username'];
        $_SESSION['role']             = $user['role'];
        $_SESSION['_session_version'] = (int) ($user['session_version'] ?? 1);
        $_SESSION['_last_activity']   = time();
    }

    public static function destroySession(): void
    {
        $_SESSION = [];
        setcookie(session_name(), '', time() - 3600, '/', '', false, true);
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        session_destroy();
    }
}
