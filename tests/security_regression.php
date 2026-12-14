<?php

define('TRUSTED_PROXY_IPS', '10.0.0.10');
define('FORCE_HTTPS', false);
define('APP_ENV', 'test');
define('CANONICAL_HOST', 'vibebox.freedev.app');
define('BASE_URL', 'https://vibebox.freedev.app');

require_once __DIR__ . '/../core/Security.php';
require_once __DIR__ . '/../core/RateLimiter.php';

function expectTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

expectTrue(Security::isCanonicalHost('vibebox.freedev.app'), 'canonical host should be accepted');
expectTrue(Security::isCanonicalHost('VIBEBOX.FREEDEV.APP'), 'host comparison should be case insensitive');
expectTrue(!Security::isCanonicalHost('attacker.example'), 'untrusted host should be rejected');

$_SERVER = ['HTTPS' => 'on', 'REMOTE_ADDR' => '203.0.113.10'];
expectTrue(Security::isSecureRequest(), 'direct HTTPS should be detected');

$_SERVER = [
    'HTTPS' => 'off',
    'REMOTE_ADDR' => '203.0.113.10',
    'HTTP_X_FORWARDED_PROTO' => 'https',
];
expectTrue(!Security::isSecureRequest(), 'untrusted proxy headers should be ignored');

$_SERVER['REMOTE_ADDR'] = '10.0.0.10';
expectTrue(Security::isSecureRequest(), 'trusted proxy HTTPS should be detected');

$rateLimiterDir = sys_get_temp_dir() . '/vibebox-rate-limit-' . bin2hex(random_bytes(6)) . '/';
mkdir($rateLimiterDir, 0700, true);
$rateLimiterProperty = new ReflectionProperty(RateLimiter::class, 'dir');
$rateLimiterProperty->setAccessible(true);
$rateLimiterProperty->setValue(null, $rateLimiterDir);
$_SERVER = ['REMOTE_ADDR' => '192.0.2.25'];

expectTrue(!RateLimiter::isLimited('login-test', 1, 60, 'first@example.com'), 'first attempt should be allowed');
expectTrue(RateLimiter::isLimited('login-test', 1, 60, 'first@example.com'), 'repeated identity should be limited');
expectTrue(!RateLimiter::isLimited('login-test', 1, 60, 'second@example.com'), 'different identity should use a separate bucket');

foreach (glob($rateLimiterDir . '*.json') ?: [] as $rateFile) {
    unlink($rateFile);
}
rmdir($rateLimiterDir);

$rateLimiterProperty->setValue(null, sys_get_temp_dir() . '/missing-vibebox-parent/child/');
expectTrue(RateLimiter::isLimited('login-test', 5, 60, 'fail-closed@example.com'), 'unavailable storage should fail closed');

echo "Security regression checks passed.\n";
