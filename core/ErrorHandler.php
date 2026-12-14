<?php

require_once __DIR__ . '/Flash.php';

class ErrorHandler
{
    private static string $logDir = '';

    public static function init(): void
    {
        self::$logDir = __DIR__ . '/../storage/logs/';
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }

        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleException(Throwable $e): void
    {
        self::log('EXCEPTION', $e->getMessage(), [
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        self::showFriendlyError();
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        self::log('ERROR', $errstr, [
            'file' => $errfile,
            'line' => $errline,
            'type' => $errno,
        ]);

        if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            self::showFriendlyError();
        }

        return true;
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            self::log('FATAL', $error['message'], [
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
            self::showFriendlyError();
        }
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $prefix = "[$timestamp] [$level]";
        $line = "$prefix $message";

        foreach ($context as $key => $val) {
            $line .= " | $key=$val";
        }

        $logFile = self::$logDir . 'error-' . date('Y-m-d') . '.log';
        file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private static function showFriendlyError(): void
    {
        if (!headers_sent()) {
            http_response_code(500);
        }

        $message = 'Something went wrong. Please try again later.';
        $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
        if (str_contains($requestPath, '/api/')) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
                header('Cache-Control: no-store');
            }
            echo json_encode(['error' => ['code' => 'server_error', 'message' => $message]], JSON_UNESCAPED_SLASHES);
            exit;
        }

        if (!empty($_SESSION)) {
            Flash::error($message);
        }

        if (!headers_sent() && !empty($_SESSION['user_id'])) {
            header('Location: ' . (BASE_URL ?? '') . '/songs');
            exit;
        }

        if (!headers_sent()) {
            header('Location: ' . (BASE_URL ?? '') . '/login');
            exit;
        }

        echo '<h1>500 Internal Server Error</h1><p>' . $message . '</p>';
        exit;
    }
}
