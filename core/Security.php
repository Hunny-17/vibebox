<?php

class Security
{
    public static function isSecureRequest(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $trustedProxies = array_filter(array_map('trim', explode(',', TRUSTED_PROXY_IPS)));
        if ($remoteAddress === '' || !in_array($remoteAddress, $trustedProxies, true)) {
            return false;
        }

        $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        return $forwardedProto === 'https';
    }

    public static function enforceRequestBoundary(): void
    {
        self::enforceCanonicalHost();
        self::enforceHttps();
        self::sendHeaders();
    }

    private static function enforceCanonicalHost(): void
    {
        if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])) {
            return;
        }

        $requestHost = parse_url('http://' . trim((string) $_SERVER['HTTP_HOST']), PHP_URL_HOST);
        if (!is_string($requestHost) || !self::isCanonicalHost($requestHost)) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Invalid request host.';
            exit;
        }
    }

    public static function isCanonicalHost(string $host): bool
    {
        return hash_equals(CANONICAL_HOST, strtolower(trim($host)));
    }

    private static function enforceHttps(): void
    {
        if (!FORCE_HTTPS || self::isSecureRequest() || PHP_SAPI === 'cli' || self::isLoopbackRequest()) {
            return;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'HTTPS is required.';
            exit;
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $host = (string) parse_url(BASE_URL, PHP_URL_HOST);
        $port = parse_url(BASE_URL, PHP_URL_PORT);
        $origin = 'https://' . $host . ($port && $port !== 80 ? ':' . $port : '');
        header('Location: ' . $origin . $requestUri, true, 308);
        exit;
    }

    private static function isLoopbackRequest(): bool
    {
        $host = parse_url('http://' . trim((string) ($_SERVER['HTTP_HOST'] ?? '')), PHP_URL_HOST);
        return is_string($host) && in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
    }

    private static function sendHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        $framePolicy = APP_ENV === 'production' ? "'none'" : "'self'";
        header('X-Frame-Options: ' . (APP_ENV === 'production' ? 'DENY' : 'SAMEORIGIN'));
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');

        $policy = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors {$framePolicy}; "
            . "form-action 'self'; img-src 'self' data: blob: https:; media-src 'self' blob:; "
            . "font-src 'self' data: https://fonts.gstatic.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "script-src 'self' 'unsafe-inline'; connect-src 'self'";
        if (self::isSecureRequest()) {
            $policy .= '; upgrade-insecure-requests';
        }
        header('Content-Security-Policy: ' . $policy);

        if (APP_ENV === 'production' && self::isSecureRequest()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
