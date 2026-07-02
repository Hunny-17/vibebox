<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Playlist.php';
require_once __DIR__ . '/../models/Song.php';

class PlaylistController extends Controller
{
    public function index(): void
    {
        $playlistModel = new Playlist($this->db);
        $songModel     = new Song($this->db);
        $userId        = $this->currentUserId();

        $selectedId = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $selected   = null;
        $songs      = [];

        if ($selectedId) {
            $selected = $playlistModel->findById($selectedId);

            if ($selected && (int) $selected['user_id'] === $userId) {
                $songs = $playlistModel->getSongs($selectedId);
            } else {
                $selected = null;
            }
        }

        $this->view('playlists/index', [
            'title'     => 'Playlists',
            'playlists' => $playlistModel->findByUserId($userId),
            'allSongs'  => $songModel->findAll(),
            'selected'  => $selected,
            'songs'     => $songs,
        ]);
    }

    public function create(): void
    {
        $this->validateCsrf();
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            Flash::error('Playlist name is required.');
            $this->redirect('/playlists');
        }

        $playlistModel = new Playlist($this->db);
        $playlistModel->create([
            'user_id' => $this->currentUserId(),
            'name'    => $name,
        ]);

        $this->redirect('/playlists');
    }

    public function addSong(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songId     = (int) ($_POST['song_id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist      = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }

        $playlistModel->addSong($playlistId, $songId);
        $this->redirect('/playlists?id=' . $playlistId);
    }

    public function rename(): void
    {
        $this->validateCsrf();
        $id   = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            Flash::error('Playlist name is required.');
            $this->redirect('/playlists');
        }

        $playlistModel = new Playlist($this->db);
        $playlistModel->rename($id, $this->currentUserId(), $name);
        $this->redirect('/playlists?id=' . $id);
    }

    public function delete(): void
    {
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlistModel->delete($id, $this->currentUserId());
        $this->redirect('/playlists');
    }

    public function removeSong(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songId     = (int) ($_POST['song_id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist      = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }

        $playlistModel->removeSong($playlistId, $songId);
        Flash::success('Song removed.');
        $this->redirect('/playlists?id=' . $playlistId);
    }

    public function listJson(): void
    {
        $playlistModel = new Playlist($this->db);
        $playlists = $playlistModel->findByUserId($this->currentUserId());
        $result = [];
        foreach ($playlists as $p) {
            $result[] = ['id' => (int) $p['id'], 'name' => $p['name']];
        }
        $this->json($result);
    }

    public function reorder(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songIds    = $_POST['song_ids'] ?? '';

        $playlistModel = new Playlist($this->db);
        $playlist      = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            $this->json(['error' => 'Not found'], 403);
        }

        $ids = array_map('intval', explode(',', $songIds));
        $playlistModel->reorderSongs($playlistId, $ids);
        $this->json(['ok' => true]);
    }

    public function export(): void
    {
        $playlistId = (int) ($_GET['id'] ?? 0);
        if ($playlistId <= 0) {
            $this->redirect('/playlists');
        }

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            $this->redirect('/playlists');
        }

        $songs = $playlistModel->getSongs($playlistId);

        header('Content-Type: audio/x-mpegurl');
        header('Content-Disposition: attachment; filename="' . $playlist['name'] . '.m3u"');
        echo "#EXTM3U\n";
        foreach ($songs as $song) {
            $dur = (int) ($song['duration'] ?? 0);
            echo "#EXTINF:{$dur}," . $song['artist'] . ' - ' . $song['title'] . "\n";
            echo UPLOAD_URL . $song['file_path'] . "\n";
        }
        exit;
    }

    public function uploadCover(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }

        $coverDir = __DIR__ . '/../../public/uploads/covers/';
        if (!is_dir($coverDir)) mkdir($coverDir, 0755, true);

        $file = $_FILES['cover'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, $allowed, true)) {
                Flash::error('Invalid image type. Allowed: JPEG, PNG, WebP, GIF.');
                $this->redirect('/playlists?id=' . $playlistId);
            }

            if ($file['size'] > 2 * 1024 * 1024) {
                Flash::error('Image too large. Max 2MB.');
                $this->redirect('/playlists?id=' . $playlistId);
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'playlist_' . $playlistId . '_' . uniqid() . '.' . $ext;

            if (move_uploaded_file($file['tmp_name'], $coverDir . $filename)) {
                if ($playlist['cover_path']) {
                    @unlink($coverDir . $playlist['cover_path']);
                }
                $playlistModel->updateCover($playlistId, $filename);
            }
        }

        $this->redirect('/playlists?id=' . $playlistId);
    }

    public function removeCover(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }

        if ($playlist['cover_path']) {
            @unlink(__DIR__ . '/../../public/uploads/covers/' . $playlist['cover_path']);
            $playlistModel->updateCover($playlistId, null);
        }

        $this->redirect('/playlists?id=' . $playlistId);
    }
}
