<?php
// ========================================
// Cau hinh ung dung - tu dong load tu file .env
// Chua: database, upload, SMTP, session, validation, rate limit
// ========================================
if (defined('DB_HOST')) return;

require_once __DIR__ . '/../core/Env.php';
Env::load(__DIR__ . '/../.env');

define('DB_HOST', Env::get('DB_HOST', 'localhost'));
define('DB_NAME', Env::get('DB_NAME', 'vibebox'));
define('DB_USER', Env::get('DB_USER', 'root'));
define('DB_PASS', Env::get('DB_PASS', ''));

define('APP_ENV', strtolower((string) Env::get('APP_ENV', 'local')));
define('APP_DEBUG', filter_var(Env::get('APP_DEBUG', APP_ENV !== 'production' ? 'true' : 'false'), FILTER_VALIDATE_BOOL));
define('TRUSTED_PROXY_IPS', trim((string) Env::get('TRUSTED_PROXY_IPS', '')));
define('FORCE_HTTPS', filter_var(Env::get('FORCE_HTTPS', APP_ENV === 'production' ? 'true' : 'false'), FILTER_VALIDATE_BOOL));
define('AUTO_MIGRATE', filter_var(Env::get('AUTO_MIGRATE', APP_ENV !== 'production' ? 'true' : 'false'), FILTER_VALIDATE_BOOL));

$rawBaseUrl = trim((string) Env::get('BASE_URL', 'http://localhost/vibebox'));
$rawBaseUrl = preg_replace('/(?<!:)https\/\//i', 'https://', $rawBaseUrl);
$rawBaseUrl = preg_replace('/(?<!:)http\/\//i', 'http://', $rawBaseUrl);
$baseUrlParts = preg_split('/(?=https?:\/\/)/i', $rawBaseUrl, -1, PREG_SPLIT_NO_EMPTY);
if (is_array($baseUrlParts) && count($baseUrlParts) > 1) {
    $rawBaseUrl = (string) end($baseUrlParts);
}
$baseUrl = rtrim(trim($rawBaseUrl), '/');
$baseHost = (string) parse_url($baseUrl, PHP_URL_HOST);
if (
    filter_var($baseUrl, FILTER_VALIDATE_URL) === false
    || !in_array(parse_url($baseUrl, PHP_URL_SCHEME), ['http', 'https'], true)
    || $baseHost === ''
    || stripos($baseHost, 'http') !== false
) {
    if (APP_ENV === 'production') {
        throw new RuntimeException('BASE_URL must be a valid canonical http(s) URL in production.');
    }
    $baseUrl = 'http://localhost/vibebox';
}

define('BASE_URL', $baseUrl);
define('BASE_PATH', rtrim((string) parse_url(BASE_URL, PHP_URL_PATH), '/'));
define('ASSET_URL', BASE_URL . '/public');
define('APP_NAME', 'Vibebox');
define('CANONICAL_HOST', strtolower((string) parse_url(BASE_URL, PHP_URL_HOST)));
if (FORCE_HTTPS && parse_url(BASE_URL, PHP_URL_SCHEME) !== 'https'
    && !in_array(CANONICAL_HOST, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
    throw new RuntimeException('BASE_URL must use HTTPS when FORCE_HTTPS is enabled.');
}

define('UPLOAD_PATH', __DIR__ . '/../public/uploads/songs/');
define('UPLOAD_URL', BASE_URL . '/public/uploads/songs/');
define('COVER_URL', BASE_URL . '/public/uploads/covers/');

define('SMTP_HOST', Env::get('SMTP_HOST', 'smtp-relay.brevo.com'));
define('SMTP_PORT', (int) Env::get('SMTP_PORT', 587));
define('SMTP_USER', Env::get('SMTP_USER', ''));
define('SMTP_PASS', Env::get('SMTP_PASS', ''));
define('SMTP_FROM', Env::get('SMTP_FROM', ''));
define('SMTP_FROM_NAME', Env::get('SMTP_FROM_NAME', 'Vibebox'));

define('SESSION_TIMEOUT', 86400); // 24 hours
define('SESSION_LIFETIME', 604800); // 7 days max

// Validation limits
define('MIN_PASSWORD_LENGTH', 8);
define('MAX_PASSWORD_LENGTH', 72);
define('MAX_USERNAME_LENGTH', 50);
define('MIN_USERNAME_LENGTH', 2);
define('MAX_TITLE_LENGTH', 255);
define('MAX_ARTIST_LENGTH', 255);
define('MAX_MOOD_LENGTH', 50);
define('MAX_GENRE_LENGTH', 50);
define('MAX_LYRICS_LENGTH', 10000);
define('MAX_PLAYLIST_NAME_LENGTH', 100);

// File upload limits
define('MAX_FILE_SIZE', 52428800); // 50 MB
define('MAX_COVER_SIZE', 2097152); // 2 MB
define('ALLOWED_AUDIO_MIMES', 'audio/mpeg,audio/mp3,audio/wav,audio/x-wav');
define('ALLOWED_AUDIO_EXTENSIONS', 'mp3,wav');
define('ALLOWED_IMAGE_MIMES', 'image/jpeg,image/png,image/webp,image/gif');
define('ALLOWED_IMAGE_EXTENSIONS', 'jpg,jpeg,png,webp,gif');

// Pagination
define('PAGINATION_LIMIT', 20);

// Rate limits
define('RATE_LIMIT_LOGIN_MAX', 5);
define('RATE_LIMIT_LOGIN_WINDOW', 300);
define('RATE_LIMIT_REGISTER_MAX', 3);
define('RATE_LIMIT_REGISTER_WINDOW', 600);
define('RATE_LIMIT_RESEND_VERIFICATION_MAX', 2);
define('RATE_LIMIT_RESEND_VERIFICATION_WINDOW', 300);
