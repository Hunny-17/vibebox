<?php

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/ApiController.php');
$tokenModel = file_get_contents($root . '/app/models/ApiToken.php');
$middleware = file_get_contents($root . '/core/Middleware.php');
$coreRouter = file_get_contents($root . '/core/Router.php');
$router = file_get_contents($root . '/public/index.php');
$migration = file_get_contents($root . '/migrations/20260719_api_v1.sql');
$htaccess = file_get_contents($root . '/.htaccess');
$env = file_get_contents($root . '/core/Env.php');
$docs = file_get_contents($root . '/docs/API_V1.md');

$checks = [
    'login route is public' => str_contains($router, "'/api/v1/auth/login', 'ApiController', 'login'"),
    'registration and reset request routes are public' => str_contains($router, "'/api/v1/auth/register', 'ApiController', 'register'") && str_contains($router, "'/api/v1/auth/forgot-password', 'ApiController', 'forgotPassword'"),
    'protected API routes use Bearer middleware' => substr_count($router, "['apiAuth']") >= 18,
    'middleware hashes tokens before lookup' => str_contains($tokenModel, "hash('sha256', \$plainToken)"),
    'plain tokens have a versioned prefix' => str_contains($tokenModel, "'vb1_' . bin2hex(random_bytes(32))"),
    'token validity follows session version' => str_contains($tokenModel, 't.session_version = u.session_version'),
    'Authorization survives FastCGI rewriting' => str_contains($htaccess, 'E=HTTP_AUTHORIZATION'),
    'API errors do not redirect to HTML' => str_contains($middleware, "'missing_token'") && str_contains($middleware, 'application/json'),
    'unknown API routes remain JSON' => str_contains($coreRouter, "'route_not_found'") && str_contains($coreRouter, "'method_not_allowed'"),
    'favorites sync is idempotent' => str_contains($controller, 'INSERT IGNORE INTO favorites'),
    'playlist song sync accepts desired state' => str_contains($controller, "boolValue(\$input['present']"),
    'profile password changes revoke all sessions' => str_contains($controller, 'updatePasswordAndRevokeSessions'),
    'playlist management verifies ownership' => str_contains($controller, 'ownedPlaylist') && str_contains($controller, 'reorderPlaylist'),
    'history supports pagination and clearing' => str_contains($controller, 'public function history') && str_contains($controller, 'public function clearHistory'),
    'listen tickets are hashed and expire' => str_contains($controller, "hash('sha256', \$ticket)") && str_contains($controller, 'INTERVAL 2 HOUR'),
    'token schema has expiry and revocation' => str_contains($migration, 'expires_at DATETIME NOT NULL') && str_contains($migration, 'revoked_at DATETIME'),
    'listen schema owns user and song relations' => str_contains($migration, 'fk_api_listen_user') && str_contains($migration, 'fk_api_listen_song'),
    'missing environment keys use defaults' => str_contains($env, '$environmentValue !== false ? $environmentValue : $default'),
    'integration contract documents secure storage' => str_contains($docs, 'platform secure') && str_contains($docs, 'Production Migration'),
];

$failed = [];
foreach ($checks as $label => $passed) {
    if (!$passed) $failed[] = $label;
}

if ($failed) {
    fwrite(STDERR, "API v1 regression failures:\n- " . implode("\n- ", $failed) . "\n");
    exit(1);
}

echo "API v1 regression checks passed.\n";
