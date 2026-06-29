<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Song.php';
require_once __DIR__ . '/../models/Album.php';

class SongController extends Controller
{
    private array $sortWhitelist = ['title_asc', 'title_desc', 'artist_asc', 'newest', 'most_played'];

    public function index(): void
    {
        $songModel = new Song($this->db);
        $userId    = $this->currentUserId();

        $stmt = $this->db->prepare(
            'SELECT song_id FROM favorites WHERE user_id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);
        $favorites = array_column($stmt->fetchAll(), 'song_id');

        $moods = $this->db->query(
            'SELECT DISTINCT mood FROM songs WHERE mood IS NOT NULL AND mood != \'\' ORDER BY mood ASC'
        )->fetchAll(\PDO::FETCH_COLUMN);

        $mood    = trim($_GET['mood'] ?? '');
        $keyword = trim($_GET['q'] ?? '');
        $sort    = in_array($_GET['sort'] ?? '', $this->sortWhitelist, true) ? $_GET['sort'] : 'newest';

        if ($mood !== '') {
            $songs = $songModel->findByMood($mood, $sort);
        } elseif ($keyword !== '') {
            $songs = $songModel->search($keyword, $sort);
        } else {
            $limit      = 10;
            $page       = max(1, (int)($_GET['page'] ?? 1));
            $offset     = ($page - 1) * $limit;
            $total      = $songModel->countAll();
            $totalPages = (int) ceil($total / $limit);
            $songs      = $songModel->findAllSorted($sort, $limit, $offset);
        }

        $this->view('songs/index', [
            'title'       => 'Songs',
            'songs'       => $songs,
            'keyword'     => $keyword,
            'currentMood' => $mood,
            'currentSort' => $sort,
            'moods'       => $moods,
            'page'        => $page ?? 1,
            'offset'      => $offset ?? 0,
            'totalPages'  => $totalPages ?? 1,
            'username'    => $_SESSION['username'] ?? '',
            'favorites'   => array_flip($favorites),
        ]);
    }

    public function uploadForm(): void
    {
        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            $this->redirect('/songs');
        }

        $albumModel = new Album($this->db);

        $this->view('songs/upload', [
            'title'  => 'Upload Song',
            'error'  => $_SESSION['flash_error'] ?? null,
            'albums' => $albumModel->findAll(),
        ]);
        unset($_SESSION['flash_error']);
    }

    public function upload(): void
    {
        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            $this->redirect('/songs');
        }

        $this->validateCsrf();
        $title  = trim($_POST['title'] ?? '');
        $artist = trim($_POST['artist'] ?? '');
        $file   = $_FILES['song_file'] ?? null;

        if ($title === '' || $artist === '') {
            $_SESSION['flash_error'] = 'Title and artist are required.';
            $this->redirect('/songs/upload');
        }

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large. Maximum size is 50MB.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'Please select a file.',
                default => 'Upload failed. Please try again.',
            };
            $_SESSION['flash_error'] = $errorMsg;
            $this->redirect('/songs/upload');
        }

        if ($file['size'] > 52428800) {
            $_SESSION['flash_error'] = 'File is too large. Maximum size is 50MB.';
            $this->redirect('/songs/upload');
        }

        $allowed = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav'];
        $mime    = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed, true)) {
            $_SESSION['flash_error'] = 'Only MP3 and WAV files are allowed.';
            $this->redirect('/songs/upload');
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['mp3', 'wav'], true)) {
            $_SESSION['flash_error'] = 'Only MP3 and WAV files are allowed.';
            $this->redirect('/songs/upload');
        }

        $filename = uniqid('song_', true) . '.' . $extension;
        $dest     = UPLOAD_PATH . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $_SESSION['flash_error'] = 'Failed to upload file.';
            $this->redirect('/songs/upload');
        }

        try {
            $songModel = new Song($this->db);
            $songModel->create([
                'uploaded_by' => $this->currentUserId(),
                'title'       => $title,
                'artist'      => $artist,
                'file_path'   => $filename,
                'album_id'    => $_POST['album_id'] ?? '',
            ]);
        } catch (PDOException $e) {
            ErrorHandler::log('SONG', 'Create failed after upload: ' . $e->getMessage());
            @unlink($dest);
            $_SESSION['flash_error'] = 'Failed to save song. Please try again.';
            $this->redirect('/songs/upload');
        }

        $this->redirect('/songs');
    }
}
