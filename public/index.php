<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../core/Middleware.php';
require_once __DIR__ . '/../core/ErrorHandler.php';

ErrorHandler::init();

$isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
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
// Auto-migrate new columns/table
// Ensure users table exists before migrations
try { $db->query('SELECT id FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT "user",
        is_banned TINYINT(1) NOT NULL DEFAULT 0,
        remember_token VARCHAR(128) DEFAULT NULL,
        session_version INT NOT NULL DEFAULT 1,
        email_verified TINYINT(1) NOT NULL DEFAULT 0,
        verification_token VARCHAR(128) DEFAULT NULL,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
try { $db->query('SELECT is_banned FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0');
    $db->exec("UPDATE users SET is_banned = 0 WHERE is_banned IS NULL");
    $db->exec('ALTER TABLE users ADD COLUMN remember_token VARCHAR(128) DEFAULT NULL');
}
try { $db->query('SELECT session_version FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec("ALTER TABLE users ADD COLUMN session_version INT NOT NULL DEFAULT 1");
}
try { $db->query('SELECT id FROM albums LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('CREATE TABLE IF NOT EXISTS albums (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        artist VARCHAR(255) NOT NULL,
        cover_path VARCHAR(255) DEFAULT NULL,
        year INT DEFAULT NULL,
        genre VARCHAR(50) DEFAULT NULL,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
try { $db->query('SELECT cover_path FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN cover_path VARCHAR(255) DEFAULT NULL AFTER album_id');
}
try { $db->query('SELECT duration FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN duration INT NOT NULL DEFAULT 0 AFTER cover_path');
}
try { $db->query('SELECT album_id FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN album_id INT DEFAULT NULL AFTER genre,
               ADD FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE SET NULL');
}
try { $db->query('SELECT lyrics FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN lyrics TEXT DEFAULT NULL AFTER duration');
}
try { $db->query('SELECT cover_path FROM playlists LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE playlists ADD COLUMN cover_path VARCHAR(255) DEFAULT NULL AFTER name');
}
try { $db->query('SELECT email_verified FROM users LIMIT 1'); }
catch (PDOException $e) {
    $db->exec("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0");
    $db->exec("ALTER TABLE users ADD COLUMN verification_token VARCHAR(128) DEFAULT NULL");
}
try { $db->query('SELECT sort_order FROM playlist_songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE playlist_songs ADD COLUMN sort_order INT NOT NULL DEFAULT 0');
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
$router = new Router($db);

$router->get('/', 'SongController', 'index', ['auth']);
$router->get('/login', 'AuthController', 'loginForm', ['guest']);
$router->post('/login', 'AuthController', 'login', ['guest']);
$router->get('/register', 'AuthController', 'registerForm', ['guest']);
$router->post('/register', 'AuthController', 'register', ['guest']);
$router->get('/logout', 'AuthController', 'logout', ['auth']);

$router->get('/songs', 'SongController', 'index', ['auth']);
$router->get('/songs/upload', 'SongController', 'uploadForm', ['auth', 'requireAdmin']);
$router->post('/songs/upload', 'SongController', 'upload', ['auth', 'requireAdmin']);
$router->post('/songs/upload-ajax', 'SongController', 'uploadAjax', ['auth', 'requireAdmin']);
$router->post('/songs/delete', 'SongController', 'deleteOwn', ['auth', 'requireAdmin']);
$router->get('/songs/download', 'SongController', 'download', ['auth']);
$router->get('/songs/lyrics', 'SongController', 'lyrics', ['auth']);

$router->get('/albums', 'AlbumController', 'index', ['auth']);
$router->get('/artists', 'ArtistController', 'index', ['auth']);
$router->get('/charts', 'ChartController', 'index', ['auth']);
$router->get('/songs/random', 'SongController', 'random', ['auth']);
$router->get('/songs/search-json', 'SongController', 'searchJson', ['auth']);

$router->get('/playlists', 'PlaylistController', 'index', ['auth']);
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

$router->get('/favorites', 'FavoriteController', 'index', ['auth']);
$router->post('/favorites/toggle', 'FavoriteController', 'toggle', ['auth']);

$router->get('/profile', 'ProfileController', 'index', ['auth']);
$router->post('/profile/password', 'ProfileController', 'changePassword', ['auth']);
$router->post('/profile/username', 'ProfileController', 'changeUsername', ['auth']);
$router->post('/profile/delete', 'ProfileController', 'deleteAccount', ['auth']);

$router->get('/history', 'HistoryController', 'index', ['auth']);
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

$maintenanceFile = __DIR__ . '/../storage/.maintenance';
if (file_exists($maintenanceFile) && ($_SESSION['role'] ?? '') !== 'admin') {
    $uriCheck = '/' . trim(parse_url($_GET['url'] ?? '/', PHP_URL_PATH) ?? '', '/');
    if ($uriCheck !== '/login' && $uriCheck !== '/register' && $uriCheck !== '/forgot-password' && $uriCheck !== '/reset-password') {
        http_response_code(503);
        require __DIR__ . '/../app/views/errors/maintenance.php';
        exit;
    }
}

$uri = $_GET['url'] ?? trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
$router->dispatch($uri, $_SERVER['REQUEST_METHOD']);
