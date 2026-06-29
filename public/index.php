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
try { $db->query('SELECT album_id FROM songs LIMIT 1'); }
catch (PDOException $e) {
    $db->exec('ALTER TABLE songs ADD COLUMN album_id INT DEFAULT NULL AFTER genre,
               ADD FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE SET NULL');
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

$router->get('/albums', 'AlbumController', 'index', ['auth']);

$router->get('/playlists', 'PlaylistController', 'index', ['auth']);
$router->post('/playlists/create', 'PlaylistController', 'create', ['auth']);
$router->post('/playlists/add-song', 'PlaylistController', 'addSong', ['auth']);
$router->post('/playlists/rename', 'PlaylistController', 'rename', ['auth']);
$router->post('/playlists/delete', 'PlaylistController', 'delete', ['auth']);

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

$router->get('/admin', 'AdminController', 'dashboard', ['auth', 'requireAdmin']);
$router->get('/admin/songs', 'AdminController', 'songs', ['auth', 'requireAdmin']);
$router->post('/admin/songs/delete', 'AdminController', 'deleteSong', ['auth', 'requireAdmin']);
$router->get('/admin/songs/edit', 'AdminController', 'editSongForm', ['auth', 'requireAdmin']);
$router->post('/admin/songs/edit', 'AdminController', 'editSong', ['auth', 'requireAdmin']);
$router->get('/admin/users', 'AdminController', 'users', ['auth', 'requireAdmin']);
$router->post('/admin/users/toggle-role', 'AdminController', 'toggleRole', ['auth', 'requireAdmin']);
$router->post('/admin/users/delete', 'AdminController', 'deleteUser', ['auth', 'requireAdmin']);
$router->post('/admin/users/ban', 'AdminController', 'toggleBan', ['auth', 'requireAdmin']);

$router->get('/admin/albums', 'AdminController', 'albums', ['auth', 'requireAdmin']);
$router->get('/admin/albums/create', 'AdminController', 'createAlbumForm', ['auth', 'requireAdmin']);
$router->post('/admin/albums/create', 'AdminController', 'createAlbum', ['auth', 'requireAdmin']);
$router->get('/admin/albums/edit', 'AdminController', 'editAlbumForm', ['auth', 'requireAdmin']);
$router->post('/admin/albums/edit', 'AdminController', 'editAlbum', ['auth', 'requireAdmin']);
$router->post('/admin/albums/delete', 'AdminController', 'deleteAlbum', ['auth', 'requireAdmin']);

$uri = $_GET['url'] ?? '/';
$router->dispatch($uri, $_SERVER['REQUEST_METHOD']);
