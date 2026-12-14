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
        if (mb_strlen($name, 'UTF-8') > MAX_PLAYLIST_NAME_LENGTH) {
            Flash::error('Playlist name must be ' . MAX_PLAYLIST_NAME_LENGTH . ' characters or less.');
            $this->redirect('/playlists');
        }

        $playlistModel = new Playlist($this->db);
        $playlistId = $playlistModel->create([
            'user_id' => $this->currentUserId(),
            'name'    => $name,
        ]);

        Flash::success('Playlist created.');
        $this->redirect('/playlists?id=' . $playlistId);
    }

    public function addSong(): void
    {
        $json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($json && !$this->isValidCsrfToken($_POST['_token'] ?? '')) {
            $this->json(['error' => 'Refresh the page and try again.'], 403);
        }
        $this->validateCsrf();
        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songId     = (int) ($_POST['song_id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist      = $playlistModel->findById($playlistId);

        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            if ($json) $this->json(['error' => 'Playlist not found.'], 404);
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }

        if ($songId <= 0 || !(new Song($this->db))->findById($songId)) {
            if ($json) $this->json(['error' => 'Song not found.'], 404);
            Flash::error('Song not found.');
            $this->redirect('/playlists?id=' . $playlistId);
        }

        if ($playlistModel->addSong($playlistId, $songId)) {
            if ($json) $this->json(['ok' => true]);
            Flash::success('Song added to playlist.');
        } else {
            if ($json) $this->json(['error' => 'That song is already in this playlist.'], 409);
            Flash::error('That song is already in this playlist.');
        }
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
        if (mb_strlen($name, 'UTF-8') > MAX_PLAYLIST_NAME_LENGTH) {
            Flash::error('Playlist name must be ' . MAX_PLAYLIST_NAME_LENGTH . ' characters or less.');
            $this->redirect('/playlists?id=' . $id);
        }

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($id);
        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }
        $playlistModel->rename($id, $this->currentUserId(), $name);
        Flash::success('Playlist renamed.');
        $this->redirect('/playlists?id=' . $id);
    }

    public function delete(): void
    {
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($id);
        if (!$playlist || (int) $playlist['user_id'] !== $this->currentUserId()) {
            Flash::error('Playlist not found.');
            $this->redirect('/playlists');
        }
        if (!$playlistModel->delete($id, $this->currentUserId(), $playlist['cover_path'])) $this->fail('Playlist could not be deleted.');
        $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $playlist['cover_path']);
        Flash::success('Playlist deleted.');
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

        $ids = array_values(array_filter(array_map('intval', explode(',', $songIds)), static fn (int $id): bool => $id > 0));
        $submittedIds = $ids;
        $currentIds = $playlistModel->getSongIds($playlistId);
        sort($submittedIds);

        if (count($ids) !== count(array_unique($ids)) || $submittedIds !== $currentIds) {
            $this->json(['error' => 'Invalid playlist order'], 422);
        }

        if (!$playlistModel->reorderSongs($playlistId, $ids)) {
            $this->json(['error' => 'Could not save playlist order'], 500);
        }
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
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];
            $mime = mime_content_type($file['tmp_name']);
            if (!isset($extensions[$mime])) {
                Flash::error('Invalid image type. Allowed: JPEG, PNG, WebP, GIF.');
                $this->redirect('/playlists?id=' . $playlistId);
            }

            if ($file['size'] > 2 * 1024 * 1024) {
                Flash::error('Image too large. Max 2MB.');
                $this->redirect('/playlists?id=' . $playlistId);
            }

            $filename = 'playlist_' . $playlistId . '_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];

            if (move_uploaded_file($file['tmp_name'], $coverDir . $filename)) {
                $this->replaceMediaFile($coverDir, $playlist['cover_path'], $filename,
                    fn () => $playlistModel->updateCover($playlistId, $filename, $playlist['cover_path']));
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
            $this->replaceMediaFile(__DIR__ . '/../../public/uploads/covers/', $playlist['cover_path'], null,
                fn () => $playlistModel->updateCover($playlistId, null, $playlist['cover_path']));
        }

        $this->redirect('/playlists?id=' . $playlistId);
    }

    public function share(): void
    {
        $playlistId = (int) ($_GET['id'] ?? 0);
        $playlistModel = new Playlist($this->db);

        $playlist = $playlistModel->findById($playlistId);
        $isOwner = isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) ($playlist['user_id'] ?? 0);
        if (!$playlist || (empty($playlist['is_public']) && !$isOwner)) {
            http_response_code(404);
            echo '<h1>Playlist not found</h1>';
            exit;
        }

        $songs = $playlistModel->getSongs($playlistId);

        // Lay username cua chu playlist
        $stmt = $this->db->prepare('SELECT username FROM users WHERE id = :uid');
        $stmt->execute(['uid' => $playlist['user_id']]);
        $owner = $stmt->fetch();

        $this->view('playlists/share', [
            'title'    => $playlist['name'] . ' - Shared Playlist',
            'playlist' => $playlist,
            'songs'    => $songs,
            'owner'    => $owner ? $owner['username'] : 'Unknown',
        ]);
    }

    public function setVisibility(): void
    {
        $this->validateCsrf();
        $playlistId = (int) ($_POST['id'] ?? 0);
        $isPublic = ($_POST['is_public'] ?? '0') === '1';
        $playlistModel = new Playlist($this->db);
        if (!$playlistModel->setVisibility($playlistId, $this->currentUserId(), $isPublic)) {
            Flash::error('Playlist not found or access denied.');
            $this->redirect('/playlists');
        }
        Flash::success($isPublic ? 'Playlist is now public.' : 'Playlist is now private.');
        $this->redirect('/playlists?id=' . $playlistId);
    }
}
