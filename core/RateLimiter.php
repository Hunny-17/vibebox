<?php

class RateLimiter
{
    private static string $dir = '';

    public static function init(): void
    {
        self::$dir = __DIR__ . '/../storage/ratelimit/';
        if (!is_dir(self::$dir)) {
            mkdir(self::$dir, 0755, true);
        }
    }

    public static function check(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        self::init();
        $key = $action . '_' . self::getIp();
        $file = self::$dir . md5($key) . '.lock';

        $now = time();
        $attempts = [];

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true) ?? [];
            foreach ($data as $ts) {
                if ($ts > $now - $windowSeconds) {
                    $attempts[] = $ts;
                }
            }
        }

        if (count($attempts) >= $maxAttempts) {
            return false;
        }

        $attempts[] = $now;
        file_put_contents($file, json_encode($attempts));
        return true;
    }

    public static function clear(string $action): void
    {
        self::init();
        $key = $action . '_' . self::getIp();
        $file = self::$dir . md5($key) . '.lock';
        if (file_exists($file)) {
            unlink($file);
        }
    }

    private static function getIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
