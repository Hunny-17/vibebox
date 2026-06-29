<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Song.php';
require_once __DIR__ . '/../models/Album.php';
require_once __DIR__ . '/../models/User.php';

class AdminController extends Controller
{
    public function dashboard(): void
    {
        $totalUsers     = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $totalSongs     = (int) $this->db->query('SELECT COUNT(*) FROM songs')->fetchColumn();
        $totalPlaylists = (int) $this->db->query('SELECT COUNT(*) FROM playlists')->fetchColumn();
        $totalListens   = (int) $this->db->query('SELECT COUNT(*) FROM listen_history')->fetchColumn();

        $mostPlayed = $this->db->query(
            'SELECT title, artist, play_count FROM songs ORDER BY play_count DESC LIMIT 1'
        )->fetch();

        $topUsers = $this->db->query(
            'SELECT u.username, COUNT(lh.id) AS listens
             FROM users u LEFT JOIN listen_history lh ON u.id = lh.user_id
             GROUP BY u.id ORDER BY listens DESC LIMIT 5'
        )->fetchAll();

        $mostPlayedSongs = $this->db->query(
            'SELECT title, artist, play_count FROM songs ORDER BY play_count DESC LIMIT 5'
        )->fetchAll();

        $recentUsers = $this->db->query(
            'SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5'
        )->fetchAll();

        $recentSongs = $this->db->query(
            'SELECT s.title, s.artist, s.mood, COALESCE(u.username, \'N/A\') AS uploader
             FROM songs s LEFT JOIN users u ON s.uploaded_by = u.id
             ORDER BY s.created_at DESC LIMIT 5'
        )->fetchAll();

        $flash = '';
        if (!empty($_SESSION['flash_success'])) {
            $flash = $_SESSION['flash_success'];
            unset($_SESSION['flash_success']);
        }

        $this->view('admin/dashboard', [
            'title'          => 'Admin Dashboard',
            'totalUsers'     => $totalUsers,
            'totalSongs'     => $totalSongs,
            'totalPlaylists' => $totalPlaylists,
            'totalListens'   => $totalListens,
            'mostPlayed'     => $mostPlayed,
            'topUsers'       => $topUsers,
            'mostPlayedSongs' => $mostPlayedSongs,
            'recentUsers'    => $recentUsers,
            'recentSongs'    => $recentSongs,
            'username'       => $_SESSION['username'] ?? '',
            'flash'          => $flash,
        ]);
    }

    public function songs(): void
    {
        $songModel = new Song($this->db);

        $flash = '';
        if (!empty($_SESSION['flash_success'])) {
            $flash = $_SESSION['flash_success'];
            unset($_SESSION['flash_success']);
        }

        $this->view('admin/songs', [
            'title'    => 'Manage Songs',
            'songs'    => $songModel->findAll(),
            'username' => $_SESSION['username'] ?? '',
            'flash'    => $flash,
        ]);
    }

    public function deleteSong(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['id'] ?? 0);

        if ($songId > 0) {
            $songModel = new Song($this->db);
            $songModel->deleteById($songId);
            $_SESSION['flash_success'] = 'Song deleted successfully.';
        }

        $this->redirect('/admin/songs');
    }

    public function editSongForm(): void
    {
        $songId = (int) ($_GET['id'] ?? 0);
        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song) {
            $_SESSION['flash_success'] = 'Song not found.';
            $this->redirect('/admin/songs');
            return;
        }

        $albumModel = new Album($this->db);

        $this->view('admin/edit_song', [
            'title'    => 'Edit Song',
            'song'     => $song,
            'albums'   => $albumModel->findAll(),
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function editSong(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['id'] ?? 0);
        $songModel = new Song($this->db);
        $songModel->update($songId, [
            'title'    => $_POST['title'] ?? '',
            'artist'   => $_POST['artist'] ?? '',
            'mood'     => $_POST['mood'] ?? '',
            'genre'    => $_POST['genre'] ?? '',
            'album_id' => $_POST['album_id'] ?? '',
        ]);
        $_SESSION['flash_success'] = 'Song updated successfully.';
        $this->redirect('/admin/songs');
    }

    public function users(): void
    {
        $keyword = trim($_GET['q'] ?? '');

        if ($keyword !== '') {
            $stmt = $this->db->prepare(
                'SELECT id, username, email, role, is_banned, created_at
                 FROM users
                 WHERE username LIKE :kw1 OR email LIKE :kw2
                 ORDER BY created_at DESC'
            );
            $like = '%' . $keyword . '%';
            $stmt->bindValue('kw1', $like, PDO::PARAM_STR);
            $stmt->bindValue('kw2', $like, PDO::PARAM_STR);
            $stmt->execute();
        } else {
            $stmt = $this->db->query(
                'SELECT id, username, email, role, is_banned, created_at FROM users ORDER BY created_at DESC'
            );
        }
        $users = $stmt->fetchAll();

        $flash = '';
        if (!empty($_SESSION['flash_success'])) {
            $flash = $_SESSION['flash_success'];
            unset($_SESSION['flash_success']);
        }

        $this->view('admin/users', [
            'title'    => 'Manage Users',
            'users'    => $users,
            'keyword'  => $keyword,
            'username' => $_SESSION['username'] ?? '',
            'flash'    => $flash,
        ]);
    }

    public function toggleRole(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId > 0 && $userId !== $currentUserId) {
            $userModel = new User($this->db);
            $userModel->toggleRole($userId);
            $_SESSION['flash_success'] = 'Role updated successfully.';
        }

        $this->redirect('/admin/users');
    }

    public function deleteUser(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId > 0 && $userId !== $currentUserId) {
            $userModel = new User($this->db);
            $this->db->prepare('DELETE FROM favorites WHERE user_id = :uid')->execute(['uid' => $userId]);
            $this->db->prepare('DELETE FROM listen_history WHERE user_id = :uid')->execute(['uid' => $userId]);
            $stmt = $this->db->prepare('SELECT id FROM playlists WHERE user_id = :uid');
            $stmt->execute(['uid' => $userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                $this->db->prepare('DELETE FROM playlist_songs WHERE playlist_id = :pid')->execute(['pid' => $pid]);
            }
            $this->db->prepare('DELETE FROM playlists WHERE user_id = :uid')->execute(['uid' => $userId]);
            $userModel->deleteById($userId);
            $_SESSION['flash_success'] = 'User deleted successfully.';
        }

        $this->redirect('/admin/users');
    }

    public function toggleBan(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId > 0 && $userId !== $currentUserId) {
            $userModel = new User($this->db);
            $user = $userModel->findById($userId);
            if ($user) {
                $userModel->setBanned($userId, empty($user['is_banned']));
                $_SESSION['flash_success'] = empty($user['is_banned'])
                    ? 'User suspended.'
                    : 'User unsuspended.';
            }
        }

        $this->redirect('/admin/users');
    }

    public function albums(): void
    {
        $albumModel = new Album($this->db);

        $flash = '';
        if (!empty($_SESSION['flash_success'])) {
            $flash = $_SESSION['flash_success'];
            unset($_SESSION['flash_success']);
        }

        $this->view('admin/albums', [
            'title'    => 'Manage Albums',
            'albums'   => $albumModel->findAll(),
            'username' => $_SESSION['username'] ?? '',
            'flash'    => $flash,
        ]);
    }

    public function createAlbumForm(): void
    {
        $this->view('admin/edit_album', [
            'title'    => 'Create Album',
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function createAlbum(): void
    {
        $this->validateCsrf();

        $title  = trim($_POST['title'] ?? '');
        $artist = trim($_POST['artist'] ?? '');

        if ($title === '' || $artist === '') {
            $_SESSION['flash_error'] = 'Title and artist are required.';
            $this->redirect('/admin/albums/create');
        }

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleCoverUpload($cover);
            if ($coverPath === false) return;
        }

        $albumModel = new Album($this->db);
        $albumModel->create([
            'title'      => $title,
            'artist'     => $artist,
            'cover_path' => $coverPath,
            'year'       => $_POST['year'] ?? '',
            'genre'      => $_POST['genre'] ?? '',
        ]);

        $_SESSION['flash_success'] = 'Album created successfully.';
        $this->redirect('/admin/albums');
    }

    public function editAlbumForm(): void
    {
        $albumId = (int) ($_GET['id'] ?? 0);
        $albumModel = new Album($this->db);
        $album = $albumModel->findById($albumId);

        if (!$album) {
            $_SESSION['flash_success'] = 'Album not found.';
            $this->redirect('/admin/albums');
            return;
        }

        $this->view('admin/edit_album', [
            'title'    => 'Edit Album',
            'album'    => $album,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function editAlbum(): void
    {
        $this->validateCsrf();
        $albumId = (int) ($_POST['id'] ?? 0);

        $albumModel = new Album($this->db);
        $album = $albumModel->findById($albumId);

        if (!$album) {
            $_SESSION['flash_success'] = 'Album not found.';
            $this->redirect('/admin/albums');
        }

        $coverPath = $album['cover_path'];
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $uploaded = $this->handleCoverUpload($cover);
            if ($uploaded === false) return;
            $coverPath = $uploaded;
            if ($album['cover_path']) {
                @unlink(__DIR__ . '/../../public/uploads/covers/' . $album['cover_path']);
            }
        }

        $albumModel->update($albumId, [
            'title'      => $_POST['title'] ?? '',
            'artist'     => $_POST['artist'] ?? '',
            'cover_path' => $coverPath,
            'year'       => $_POST['year'] ?? '',
            'genre'      => $_POST['genre'] ?? '',
        ]);

        $_SESSION['flash_success'] = 'Album updated successfully.';
        $this->redirect('/admin/albums');
    }

    public function deleteAlbum(): void
    {
        $this->validateCsrf();
        $albumId = (int) ($_POST['id'] ?? 0);

        if ($albumId > 0) {
            $albumModel = new Album($this->db);
            $album = $albumModel->findById($albumId);
            if ($album && $album['cover_path']) {
                @unlink(__DIR__ . '/../../public/uploads/covers/' . $album['cover_path']);
            }
            $albumModel->deleteById($albumId);
            $_SESSION['flash_success'] = 'Album deleted successfully.';
        }

        $this->redirect('/admin/albums');
    }

    private function handleCoverUpload(array $file): string|false
    {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed, true)) {
            $_SESSION['flash_error'] = 'Only JPEG, PNG, WebP, and GIF images are allowed.';
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        if ($file['size'] > 2097152) {
            $_SESSION['flash_error'] = 'Cover image must be under 2MB.';
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        $coverDir = __DIR__ . '/../../public/uploads/covers/';
        if (!is_dir($coverDir)) {
            mkdir($coverDir, 0755, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'cover_' . uniqid() . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $coverDir . $filename)) {
            $_SESSION['flash_error'] = 'Failed to upload cover.';
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        return $filename;
    }
}
