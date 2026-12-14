<?php

// ========================================
// Middleware - Kiem tra quyen truy cap
// auth: yeu cau dang nhap, kiem tra session timeout, remember token
// requireAdmin: chi admin moi duoc truy cap
// guest: chi nguoi chua dang nhap moi duoc truy cap (login, register)
// ========================================

class Middleware
{
    private static ?array $apiIdentity = null;

    public static function apiAuth(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        $authorization = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        if ($authorization === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $authorization = trim((string) ($headers['Authorization'] ?? $headers['authorization'] ?? ''));
        }
        if (!preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
            self::apiError('missing_token', 'A Bearer token is required.', 401);
        }

        require_once __DIR__ . '/../app/models/ApiToken.php';
        $tokenModel = new ApiToken(Database::getInstance());
        $identity = $tokenModel->findActive(trim($matches[1]));
        if (!$identity) {
            self::apiError('invalid_token', 'The access token is invalid or expired.', 401);
        }
        if (!empty($identity['is_banned'])) {
            self::apiError('account_suspended', 'This account has been suspended.', 403);
        }
        if (empty($identity['email_verified'])) {
            self::apiError('email_unverified', 'Email verification is required.', 403);
        }

        self::$apiIdentity = $identity;
        $tokenModel->touch((int) $identity['token_id']);
    }

    public static function apiIdentity(): ?array
    {
        return self::$apiIdentity;
    }

    public static function apiUserId(): int
    {
        return (int) (self::$apiIdentity['user_id'] ?? 0);
    }

    public static function apiTokenId(): int
    {
        return (int) (self::$apiIdentity['token_id'] ?? 0);
    }

    private static function apiError(string $code, string $message, int $status): never
    {
        http_response_code($status);
        echo json_encode(['error' => ['code' => $code, 'message' => $message]], JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function optionalAuth(): void
    {
        if (!empty($_SESSION['user_id'])) self::auth();
    }

    // Kiem tra nguoi dung da dang nhap chua
    // Neu co remember_token cookie -> tu dong dang nhap lai
    // Neu session het han -> logout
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
                if ($user && empty($user['is_banned']) && !empty($user['email_verified'])) {
                    self::createSession($user);
                    return;
                }
            }

            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $db  = Database::getInstance();
        $stmt = $db->prepare('SELECT is_banned, session_version, role, email_verified FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !empty($user['is_banned'])) {
            self::destroySession();
            header('Location: ' . BASE_URL . '/login?banned=1');
            exit;
        }

        $storedVersion = (int) ($user['session_version'] ?? 1);
        $sessionVersion = (int) ($_SESSION['_session_version'] ?? 0);
        if ($sessionVersion !== $storedVersion || empty($user['email_verified'])) {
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

        $_SESSION['role'] = $user['role'];
        $_SESSION['_last_activity'] = time();
    }

    // Chi admin moi duoc truy cap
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

    // Chi nguoi chua dang nhap moi duoc vao (login, register, forgot password)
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

    // Tao session moi sau khi dang nhap thanh cong
    // Luu: user_id, username, role, session_version, last_activity
    public static function createSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id']          = (int) $user['id'];
        $_SESSION['username']         = $user['username'];
        $_SESSION['role']             = $user['role'];
        $_SESSION['avatar']           = $user['avatar'] ?? null;
        $_SESSION['_session_version'] = (int) ($user['session_version'] ?? 1);
        $_SESSION['_last_activity']   = time();
        $_SESSION['_session_started'] = time();
    }

    // Huy session, xoa cookie remember_token
    public static function destroySession(): void
    {
        $_SESSION = [];
        $isSecure = class_exists('Security') ? Security::isSecureRequest() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie(session_name(), '', time() - 3600, '/', '', $isSecure, true);
        setcookie('remember_token', '', time() - 3600, '/', '', $isSecure, true);
        session_destroy();
    }
}
