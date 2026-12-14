<?php

class RateLimiter
{
    private static string $dir = '';

    private static function init(): void
    {
        if (self::$dir === '') {
            self::$dir = __DIR__ . '/../storage/rate_limits/';
            if (!is_dir(self::$dir)) {
                mkdir(self::$dir, 0755, true);
            }
        }
    }

    private static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public static function isLimited(string $action, int $maxAttempts, int $windowSeconds, string $context = ''): bool
    {
        self::init();
        $key = $action . '_' . self::ip() . '_' . hash('sha256', strtolower(trim($context)));
        $file = self::$dir . md5($key) . '.json';
        $now = time();

        // Open file with exclusive lock to prevent race conditions
        $fp = @fopen($file, 'c+');
        if (!$fp) {
            if (class_exists('ErrorHandler')) {
                ErrorHandler::log('SECURITY', 'Rate limiter storage unavailable', ['action' => $action]);
            }
            return true;
        }

        flock($fp, LOCK_EX);

        // Read existing data
        $content = stream_get_contents($fp);
        $data = ['attempts' => [], 'blocked_until' => 0];
        if ($content !== false && $content !== '') {
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        // Clean expired attempts
        $data['attempts'] = array_values(array_filter($data['attempts'], fn($t) => $t > $now - $windowSeconds));

        $limited = false;

        if ($data['blocked_until'] > $now) {
            $limited = true;
        } elseif (count($data['attempts']) >= $maxAttempts) {
            $data['blocked_until'] = $now + $windowSeconds;
            $limited = true;
        } else {
            $data['attempts'][] = $now;
        }

        // Write back under lock
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($data));
        fflush($fp);

        flock($fp, LOCK_UN);
        fclose($fp);

        return $limited;
    }

    public static function check(string $action, int $maxAttempts, int $windowSeconds, string $context = ''): bool
    {
        return !self::isLimited($action, $maxAttempts, $windowSeconds, $context);
    }

    public static function reset(string $action, string $context = ''): void
    {
        self::init();
        $key = $action . '_' . self::ip() . '_' . hash('sha256', strtolower(trim($context)));
        $file = self::$dir . md5($key) . '.json';
        if (file_exists($file)) @unlink($file);
    }
}
