<?php
// ========================================
// Vibebox - Entry Point (diem khoi dong)
// Kien truc: MVC tu xay (khong dung framework)
// Luong xu ly: URL -> Router -> Middleware -> Controller -> Model (DB) -> View
// ========================================
// Xu ly: session, database, routing, auto-migration

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../core/Middleware.php';
require_once __DIR__ . '/../core/ErrorHandler.php';
require_once __DIR__ . '/../core/Security.php';

// Bat dau xu ly loi
ErrorHandler::init();
Security::enforceRequestBoundary();

// Cau hinh session: thoi gian, cookie, bao mat
$isSecure = Security::isSecureRequest();
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db     = Database::getInstance();
// Auto-migration: tu dong tao bang/cot neu chua co trong database
// Kiem tra bang users ton tai chua, neu chua thi tao
if (AUTO_MIGRATE) {
$migrationLock = (string) $db->query("SELECT SHA2(CONCAT('vibebox:', DATABASE()), 256)")->fetchColumn();
$lock = $db->prepare('SELECT GET_LOCK(:name, 10)');
$lock->execute(['name' => $migrationLock]);
if ((int) $lock->fetchColumn() !== 1) throw new RuntimeException('Schema migration lock unavailable.');
try {
$schema = file_get_contents(__DIR__ . '/../vibebox.sql');
if ($schema === false) throw new RuntimeException('Baseline schema unavailable.');
foreach (explode(';', $schema) as $statement) {
    if (trim($statement) !== '') $db->exec($statement);
}
try { $db->query('SELECT is_banned FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0');
}
try { $db->query('SELECT remember_token FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN remember_token VARCHAR(128) DEFAULT NULL');
}
try { $db->query('SELECT session_version FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN session_version INT NOT NULL DEFAULT 1');
}
try { $db->query('SELECT album_id FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN album_id INT DEFAULT NULL AFTER genre,
               ADD FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE SET NULL');
}
try { $db->query('SELECT cover_path FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN cover_path VARCHAR(255) DEFAULT NULL AFTER album_id');
}
try { $db->query('SELECT duration FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN duration INT NOT NULL DEFAULT 0 AFTER cover_path');
}
try { $db->query('SELECT lyrics FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN lyrics TEXT DEFAULT NULL AFTER duration');
}
try { $db->query('SELECT cover_path FROM playlists LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE playlists ADD COLUMN cover_path VARCHAR(255) DEFAULT NULL AFTER name');
}
try { $db->query('SELECT is_public FROM playlists LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE playlists ADD COLUMN is_public TINYINT(1) NOT NULL DEFAULT 0 AFTER cover_path');
}
try { $db->query('SELECT email_verified FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0");
}
try { $db->query('SELECT verification_token FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec("ALTER TABLE users ADD COLUMN verification_token VARCHAR(128) DEFAULT NULL");
}
try { $db->query('SELECT verification_expires_at FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN verification_expires_at DATETIME DEFAULT NULL AFTER verification_token');
}
try { $db->query('SELECT password_changed_at FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN password_changed_at DATETIME DEFAULT NULL AFTER password');
}
try { $db->query('SELECT sort_order FROM playlist_songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE playlist_songs ADD COLUMN sort_order INT NOT NULL DEFAULT 0');
}
$playlistSongUnique = $db->query(
    "SELECT COUNT(*) FROM (
        SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'playlist_songs' AND NON_UNIQUE = 0
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 2 AND SUM(COLUMN_NAME IN ('playlist_id', 'song_id') AND SUB_PART IS NULL) = 2
    ) AS relation_indexes"
)->fetchColumn();
if ((int) $playlistSongUnique === 0) {
    $db->beginTransaction();
    try {
        $duplicates = $db->query(
            'SELECT playlist_id, song_id, MIN(added_at) AS added_at, MIN(sort_order) AS sort_order
             FROM playlist_songs GROUP BY playlist_id, song_id HAVING COUNT(*) > 1 FOR UPDATE'
        )->fetchAll();
        $delete = $db->prepare('DELETE FROM playlist_songs WHERE playlist_id = :playlist_id AND song_id = :song_id');
        $insert = $db->prepare('INSERT INTO playlist_songs (playlist_id, song_id, added_at, sort_order)
            VALUES (:playlist_id, :song_id, :added_at, :sort_order)');
        foreach ($duplicates as $relation) {
            $delete->execute(['playlist_id' => $relation['playlist_id'], 'song_id' => $relation['song_id']]);
            $insert->execute($relation);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    $db->exec('ALTER TABLE playlist_songs ADD UNIQUE (playlist_id, song_id)');
}
try { $db->query('SELECT id FROM listen_history LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS listen_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        listened_at DATETIME NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

// Ensure password_resets table exists for forgot-password flow
try { $db->query('SELECT id FROM password_resets LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(128) NOT NULL,
        expires_at DATETIME NOT NULL,
        INDEX idx_token (token),
        INDEX idx_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
$resetColumns = $db->query(
    "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'password_resets'
       AND COLUMN_NAME IN ('email', 'token')"
)->fetchAll(PDO::FETCH_KEY_PAIR);
if (($resetColumns['email'] ?? 0) < 255) {
    $db->exec('ALTER TABLE password_resets MODIFY email VARCHAR(255) NOT NULL');
}
if (($resetColumns['token'] ?? 0) < 128) {
    $db->exec('ALTER TABLE password_resets MODIFY token VARCHAR(128) NOT NULL');
}
// Auto-migration: add avatar column to users
try { $db->query('SELECT avatar FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL AFTER email');
}
try { $db->query('SELECT id FROM api_tokens LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS api_tokens (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        device_name VARCHAR(100) NOT NULL,
        session_version INT NOT NULL DEFAULT 1,
        last_used_at DATETIME DEFAULT NULL,
        expires_at DATETIME NOT NULL,
        revoked_at DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_api_tokens_user (user_id, created_at),
        INDEX idx_api_tokens_expiry (expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
try { $db->query('SELECT id FROM api_listen_tickets LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS api_listen_tickets (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        ticket_hash CHAR(64) NOT NULL UNIQUE,
        threshold_seconds SMALLINT UNSIGNED NOT NULL,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        INDEX idx_api_listen_user (user_id, expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
} finally {
    $unlock = $db->prepare('SELECT RELEASE_LOCK(:name)');
    $unlock->execute(['name' => $migrationLock]);
}
}

$router = new Router($db);

// ========================================
// Dinh tuyen (Routing) - MVC Pattern
// Router phan tich URL -> goi Controller -> Model -> View
// ========================================

// Trang chu + Bai hat
$router->get('/', 'LandingController', 'index');
$router->get('/login', 'AuthController', 'loginForm', ['guest']);
$router->post('/login', 'AuthController', 'login', ['guest']);
$router->get('/register', 'AuthController', 'registerForm', ['guest']);
$router->post('/register', 'AuthController', 'register', ['guest']);
$router->post('/logout', 'AuthController', 'logout', ['auth']);

// App API v1. Bearer tokens are independent from browser sessions.
$router->post('/api/v1/auth/register', 'ApiController', 'register');
$router->post('/api/v1/auth/forgot-password', 'ApiController', 'forgotPassword');
$router->post('/api/v1/auth/login', 'ApiController', 'login');
$router->post('/api/v1/auth/logout', 'ApiController', 'logout', ['apiAuth']);
$router->get('/api/v1/me', 'ApiController', 'me', ['apiAuth']);
$router->post('/api/v1/profile', 'ApiController', 'updateProfile', ['apiAuth']);
$router->post('/api/v1/profile/password', 'ApiController', 'changePassword', ['apiAuth']);
$router->post('/api/v1/profile/logout-all', 'ApiController', 'logoutAll', ['apiAuth']);
$router->get('/api/v1/bootstrap', 'ApiController', 'bootstrap', ['apiAuth']);
$router->get('/api/v1/songs', 'ApiController', 'songs', ['apiAuth']);
$router->get('/api/v1/library', 'ApiController', 'library', ['apiAuth']);
$router->post('/api/v1/favorites/sync', 'ApiController', 'syncFavorite', ['apiAuth']);
$router->post('/api/v1/playlists', 'ApiController', 'createPlaylist', ['apiAuth']);
$router->post('/api/v1/playlists/song', 'ApiController', 'syncPlaylistSong', ['apiAuth']);
$router->post('/api/v1/playlists/rename', 'ApiController', 'renamePlaylist', ['apiAuth']);
$router->post('/api/v1/playlists/delete', 'ApiController', 'deletePlaylist', ['apiAuth']);
$router->post('/api/v1/playlists/reorder', 'ApiController', 'reorderPlaylist', ['apiAuth']);
$router->post('/api/v1/playlists/visibility', 'ApiController', 'setPlaylistVisibility', ['apiAuth']);
$router->get('/api/v1/history', 'ApiController', 'history', ['apiAuth']);
$router->post('/api/v1/history/clear', 'ApiController', 'clearHistory', ['apiAuth']);
$router->post('/api/v1/listens/start', 'ApiController', 'startListen', ['apiAuth']);
$router->post('/api/v1/listens/complete', 'ApiController', 'completeListen', ['apiAuth']);

$router->get('/home', 'HomeController', 'index', ['auth']);
$router->get('/community', 'SocialController', 'index', ['auth']);
$router->get('/community/wave', 'SocialController', 'wave', ['auth']);
$router->get('/community/data', 'SocialController', 'data', ['auth']);
$router->post('/community/data', 'SocialController', 'data', ['auth']);
$router->get('/discover', 'DiscoverController', 'index', ['optionalAuth']);
$router->get('/search', 'SearchController', 'index', ['auth']);
$router->get('/search/suggest', 'SearchController', 'suggest', ['auth']);
$router->get('/discover/results', 'DiscoverController', 'results', ['optionalAuth']);
$router->get('/recommendations/mixes', 'VibeController', 'mixes', ['auth']);
$router->get('/recommendations/radio', 'VibeController', 'radio', ['auth']);
$router->get('/recommendations/settings', 'VibeController', 'settings', ['auth']);
$router->post('/recommendations/feedback', 'VibeController', 'feedback', ['auth']);
$router->get('/songs', 'SongController', 'index', ['auth']);
$router->get('/songs/upload', 'SongController', 'uploadForm', ['auth', 'requireAdmin']);
$router->post('/songs/upload', 'SongController', 'upload', ['auth', 'requireAdmin']);
$router->post('/songs/upload-ajax', 'SongController', 'uploadAjax', ['auth', 'requireAdmin']);
$router->post('/songs/delete', 'SongController', 'deleteOwn', ['auth', 'requireAdmin']);
$router->get('/songs/download', 'SongController', 'download', ['auth']);
$router->get('/songs/lyrics', 'SongController', 'lyrics', ['auth']);
$router->get('/songs/audio-quality', 'SongController', 'audioQuality', ['auth']);

$router->get('/albums', 'AlbumController', 'index', ['auth']);
$router->get('/artists', 'ArtistController', 'index', ['auth']);
$router->get('/artists/view', 'ArtistController', 'detail', ['auth']);
$router->get('/charts', 'ChartController', 'index', ['auth']);
$router->get('/songs/random', 'SongController', 'random', ['auth']);
$router->get('/songs/search-json', 'SongController', 'searchJson', ['auth']);

$router->get('/playlists', 'PlaylistController', 'index', ['auth']);
$router->get('/library', 'SmartLibraryController', 'index', ['auth']);
$router->get('/library/smart', 'SmartLibraryController', 'builder', ['auth']);
$router->get('/library/results', 'SmartLibraryController', 'results', ['auth']);
$router->post('/library/results', 'SmartLibraryController', 'results', ['auth']);
$router->post('/library/smart', 'SmartLibraryController', 'save', ['auth']);
$router->post('/library/bulk', 'SmartLibraryController', 'bulk', ['auth']);
$router->post('/playlists/create', 'PlaylistController', 'create', ['auth']);
$router->post('/playlists/add-song', 'PlaylistController', 'addSong', ['auth']);
$router->post('/playlists/rename', 'PlaylistController', 'rename', ['auth']);
$router->post('/playlists/delete', 'PlaylistController', 'delete', ['auth']);
$router->post('/playlists/remove-song', 'PlaylistController', 'removeSong', ['auth']);
$router->post('/playlists/reorder', 'PlaylistController', 'reorder', ['auth']);
$router->get('/playlists/json', 'PlaylistController', 'listJson', ['auth']);
$router->get('/playlists/export', 'PlaylistController', 'export', ['auth']);
$router->post('/playlists/cover', 'PlaylistController', 'uploadCover', ['auth']);
$router->post('/playlists/remove-cover', 'PlaylistController', 'removeCover', ['auth']);
$router->post('/playlists/visibility', 'PlaylistController', 'setVisibility', ['auth']);

// Share playlist (public, no auth)
$router->get('/share/playlist', 'PlaylistController', 'share');

$router->get('/favorites', 'FavoriteController', 'index', ['auth']);
$router->post('/favorites/toggle', 'FavoriteController', 'toggle', ['auth']);

$router->get('/profile', 'ProfileController', 'index', ['auth']);
$router->get('/profile/appearance', 'AppearanceController', 'index', ['auth']);
$router->get('/profile/appearance', 'AppearanceController', 'index', ['auth']);
$router->post('/profile/password', 'ProfileController', 'changePassword', ['auth']);
$router->post('/profile/username', 'ProfileController', 'changeUsername', ['auth']);
$router->post('/profile/logout-all', 'ProfileController', 'logoutAll', ['auth']);
$router->post('/profile/delete', 'ProfileController', 'deleteAccount', ['auth']);
$router->post('/profile/avatar', 'ProfileController', 'uploadAvatar', ['auth']);

$router->get('/history', 'HistoryController', 'index', ['auth']);
$router->get('/listening', 'HistoryController', 'insights', ['auth']);
$router->get('/listening/wrapped', 'HistoryController', 'wrapped', ['auth']);
$router->get('/listening/privacy', 'PlaybackDataController', 'settings', ['auth']);
$router->post('/listening/privacy', 'PlaybackDataController', 'update', ['auth']);
$router->get('/listening/consent', 'PlaybackDataController', 'consent', ['auth']);
$router->post('/listening/batch', 'PlaybackDataController', 'batch', ['auth']);
$router->post('/history/clear', 'HistoryController', 'clear', ['auth']);
$router->post('/history/remove', 'HistoryController', 'remove', ['auth']);
$router->post('/history/start', 'HistoryController', 'start', ['auth']);
$router->post('/history/track', 'HistoryController', 'track', ['auth']);

$router->get('/forgot-password', 'PasswordController', 'forgotForm', ['guest']);
$router->post('/forgot-password', 'PasswordController', 'forgot', ['guest']);
$router->get('/reset-password', 'PasswordController', 'resetForm');
$router->post('/reset-password', 'PasswordController', 'reset');

$router->get('/verify-email', 'AuthController', 'verify');
$router->post('/resend-verification', 'AuthController', 'resendVerification', ['guest']);

$router->get('/admin', 'AdminController', 'dashboard', ['auth', 'requireAdmin']);
$router->get('/admin/songs', 'AdminController', 'songs', ['auth', 'requireAdmin']);
$router->post('/admin/songs/delete', 'AdminController', 'deleteSong', ['auth', 'requireAdmin']);
$router->post('/admin/songs/batch-delete', 'AdminController', 'batchDeleteSongs', ['auth', 'requireAdmin']);
$router->get('/admin/songs/edit', 'AdminController', 'editSongForm', ['auth', 'requireAdmin']);
$router->post('/admin/songs/edit', 'AdminController', 'editSong', ['auth', 'requireAdmin']);
$router->post('/admin/songs/batch-edit', 'AdminController', 'batchEditSongs', ['auth', 'requireAdmin']);
$router->get('/admin/users', 'AdminController', 'users', ['auth', 'requireAdmin']);
$router->post('/admin/users/toggle-role', 'AdminController', 'toggleRole', ['auth', 'requireAdmin']);
$router->post('/admin/users/delete', 'AdminController', 'deleteUser', ['auth', 'requireAdmin']);
$router->post('/admin/users/ban', 'AdminController', 'toggleBan', ['auth', 'requireAdmin']);
$router->get('/admin/users/edit', 'AdminController', 'editUserForm', ['auth', 'requireAdmin']);
$router->post('/admin/users/edit', 'AdminController', 'editUser', ['auth', 'requireAdmin']);
$router->get('/admin/users/detail', 'AdminController', 'userDetail', ['auth', 'requireAdmin']);

$router->get('/admin/health', 'AdminController', 'health', ['auth', 'requireAdmin']);
$router->get('/admin/logs', 'AdminController', 'logs', ['auth', 'requireAdmin']);
$router->post('/admin/logs/clear', 'AdminController', 'clearLogs', ['auth', 'requireAdmin']);
$router->get('/admin/uploads', 'AdminController', 'uploads', ['auth', 'requireAdmin']);
$router->post('/admin/uploads/delete', 'AdminController', 'deleteUpload', ['auth', 'requireAdmin']);
$router->post('/admin/toggle-maintenance', 'AdminController', 'toggleMaintenance', ['auth', 'requireAdmin']);

$router->get('/admin/albums', 'AdminController', 'albums', ['auth', 'requireAdmin']);
$router->get('/admin/albums/create', 'AdminController', 'createAlbumForm', ['auth', 'requireAdmin']);
$router->post('/admin/albums/create', 'AdminController', 'createAlbum', ['auth', 'requireAdmin']);
$router->get('/admin/albums/edit', 'AdminController', 'editAlbumForm', ['auth', 'requireAdmin']);
$router->post('/admin/albums/edit', 'AdminController', 'editAlbum', ['auth', 'requireAdmin']);
$router->post('/admin/albums/delete', 'AdminController', 'deleteAlbum', ['auth', 'requireAdmin']);
$router->post('/admin/albums/batch-delete', 'AdminController', 'batchDeleteAlbums', ['auth', 'requireAdmin']);
$router->post('/admin/albums/remove-song', 'AdminController', 'removeSongFromAlbum', ['auth', 'requireAdmin']);
$router->post('/admin/albums/remove-cover', 'AdminController', 'removeAlbumCover', ['auth', 'requireAdmin']);

$maintenanceFile = __DIR__ . '/../storage/.maintenance';
if (file_exists($maintenanceFile) && ($_SESSION['role'] ?? '') !== 'admin') {
    $uriCheck = '/' . trim(parse_url($_GET['url'] ?? '/', PHP_URL_PATH) ?? '', '/');
    if (str_starts_with($uriCheck, '/api/')) {
        http_response_code(503);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode(['error' => ['code' => 'maintenance', 'message' => 'Vibebox is temporarily unavailable.']], JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($uriCheck !== '/login' && $uriCheck !== '/register' && $uriCheck !== '/forgot-password' && $uriCheck !== '/reset-password') {
        http_response_code(503);
        require __DIR__ . '/../app/views/errors/maintenance.php';
        exit;
    }
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (BASE_PATH !== '' && ($requestPath === BASE_PATH || str_starts_with($requestPath, BASE_PATH . '/'))) {
    $requestPath = substr($requestPath, strlen(BASE_PATH)) ?: '/';
}
$uri = $_GET['url'] ?? (trim($requestPath, '/') ?: '/');
$router->dispatch($uri, $_SERVER['REQUEST_METHOD']);
