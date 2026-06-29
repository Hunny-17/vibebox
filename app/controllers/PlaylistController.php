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
            'error'     => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
    }

    public function create(): void
    {
        $this->validateCsrf();
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $_SESSION['flash_error'] = 'Playlist name is required.';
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
            $_SESSION['flash_error'] = 'Playlist not found.';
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
            $_SESSION['flash_error'] = 'Playlist name is required.';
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
}
