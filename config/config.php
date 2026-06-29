<?php
if (defined('DB_HOST')) return;

require_once __DIR__ . '/../core/Env.php';
Env::load(__DIR__ . '/../.env');

define('DB_HOST', Env::get('DB_HOST', 'localhost'));
define('DB_NAME', Env::get('DB_NAME', 'vibebox'));
define('DB_USER', Env::get('DB_USER', 'root'));
define('DB_PASS', Env::get('DB_PASS', ''));

define('BASE_URL', Env::get('BASE_URL', 'http://localhost/vibebox'));
define('APP_NAME', 'Vibebox');

define('UPLOAD_PATH', __DIR__ . '/../public/uploads/songs/');
define('UPLOAD_URL', BASE_URL . '/uploads/songs/');

define('SMTP_HOST', Env::get('SMTP_HOST', 'smtp-relay.brevo.com'));
define('SMTP_PORT', (int) Env::get('SMTP_PORT', 587));
define('SMTP_USER', Env::get('SMTP_USER', ''));
define('SMTP_PASS', Env::get('SMTP_PASS', ''));
define('SMTP_FROM', Env::get('SMTP_FROM', ''));
define('SMTP_FROM_NAME', Env::get('SMTP_FROM_NAME', 'Vibebox'));

define('SESSION_TIMEOUT', 86400); // 24 hours
define('SESSION_LIFETIME', 604800); // 7 days max
