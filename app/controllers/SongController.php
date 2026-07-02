<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Validator.php';
require_once __DIR__ . '/../models/Song.php';
require_once __DIR__ . '/../models/Album.php';

class SongController extends Controller
{
    private array $sortWhitelist = ['title_asc', 'title_desc', 'artist_asc', 'newest', 'most_played', 'duration_asc'];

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

        $recentSongs = $this->db->query(
            'SELECT id, title, artist, file_path, cover_path, duration FROM songs ORDER BY created_at DESC LIMIT 5'
        )->fetchAll();

        $featuredAlbums = $this->db->query(
            'SELECT id, title, artist, cover_path FROM albums WHERE cover_path IS NOT NULL ORDER BY created_at DESC LIMIT 5'
        )->fetchAll();

        if (empty($featuredAlbums)) {
            $featuredAlbums = $this->db->query(
                'SELECT a.id, a.title, a.artist, a.cover_path FROM albums a ORDER BY a.created_at DESC LIMIT 5'
            )->fetchAll();
        }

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
            'recentSongs' => $recentSongs,
            'featuredAlbums' => $featuredAlbums,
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
            'albums' => $albumModel->findAll(),
        ]);
    }

    public function searchJson(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        if ($keyword === '') {
            $this->json(['results' => []]);
        }

        $stmt = $this->db->prepare(
            'SELECT s.id, s.title, s.artist, s.file_path, s.cover_path, a.title AS album_name
             FROM songs s
             LEFT JOIN albums a ON s.album_id = a.id
             WHERE s.title LIKE :kw1 OR s.artist LIKE :kw2
             ORDER BY s.play_count DESC
             LIMIT 8'
        );
        $like = '%' . $keyword . '%';
        $stmt->bindValue('kw1', $like, PDO::PARAM_STR);
        $stmt->bindValue('kw2', $like, PDO::PARAM_STR);
        $stmt->execute();

        $results = [];
        foreach ($stmt->fetchAll() as $row) {
            $results[] = [
                'id'         => (int) $row['id'],
                'title'      => $row['title'],
                'artist'     => $row['artist'],
                'src'        => UPLOAD_URL . $row['file_path'],
                'cover'      => !empty($row['cover_path']) ? COVER_URL . $row['cover_path'] : '',
                'album_name' => $row['album_name'] ?? '',
            ];
        }

        $this->json(['results' => $results]);
    }

    public function random(): void
    {
        $excludeId = (int) ($_GET['exclude'] ?? 0);
        if ($excludeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT id, title, artist, file_path FROM songs WHERE id != :id ORDER BY RAND() LIMIT 1'
            );
            $stmt->execute(['id' => $excludeId]);
        } else {
            $stmt = $this->db->query(
                'SELECT id, title, artist, file_path FROM songs ORDER BY RAND() LIMIT 1'
            );
        }
        $song = $stmt->fetch();
        if (!$song) {
            $this->json(['error' => 'No songs found'], 404);
        }
        $this->json([
            'id'     => (int) $song['id'],
            'title'  => $song['title'],
            'artist' => $song['artist'],
            'src'    => UPLOAD_URL . $song['file_path'],
        ]);
    }

    public function lyrics(): void
    {
        $songId = (int) ($_GET['id'] ?? 0);
        if ($songId <= 0) {
            $this->json(['error' => 'Invalid song ID'], 400);
        }

        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song || empty($song['lyrics'])) {
            $this->json(['lyrics' => null]);
        }

        $this->json(['lyrics' => $song['lyrics']]);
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
            Flash::error('Title and artist are required.');
            $this->redirect('/songs/upload');
        }

        $songModel = new Song($this->db);
        $existing = $songModel->findByTitleArtist($title, $artist);
        if ($existing) {
            Flash::error('Duplicate detected: "' . htmlspecialchars($existing['title']) . '" by ' . htmlspecialchars($existing['artist']) . ' already exists.');
            $this->redirect('/songs/upload');
        }

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large. Maximum size is 50MB.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'Please select a file.',
                default => 'Upload failed. Please try again.',
            };
            Flash::error($errorMsg);
            $this->redirect('/songs/upload');
        }

        if ($file['size'] > 52428800) {
            Flash::error('File is too large. Maximum size is 50MB.');
            $this->redirect('/songs/upload');
        }

        $allowed = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav'];
        $mime    = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed, true)) {
            Flash::error('Only MP3 and WAV files are allowed.');
            $this->redirect('/songs/upload');
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['mp3', 'wav'], true)) {
            Flash::error('Only MP3 and WAV files are allowed.');
            $this->redirect('/songs/upload');
        }

        $filename = uniqid('song_', true) . '.' . $extension;
        $dest     = UPLOAD_PATH . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Flash::error('Failed to upload file.');
            $this->redirect('/songs/upload');
        }

        $duration = $this->getAudioDuration($dest);

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleSongCover($cover);
        }

        try {
            $songModel = new Song($this->db);
            $songModel->create([
                'uploaded_by' => $this->currentUserId(),
                'title'       => $title,
                'artist'      => $artist,
                'file_path'   => $filename,
                'duration'    => $duration,
                'album_id'    => $_POST['album_id'] ?? '',
                'cover_path'  => $coverPath,
                'mood'        => $_POST['mood'] ?? '',
                'genre'       => $_POST['genre'] ?? '',
            ]);
        } catch (PDOException $e) {
            ErrorHandler::log('SONG', 'Create failed after upload: ' . $e->getMessage());
            if ($coverPath) @unlink(__DIR__ . '/../../public/uploads/covers/' . $coverPath);
            @unlink($dest);
            Flash::error('Failed to save song. Please try again.');
            $this->redirect('/songs/upload');
        }

        $this->redirect('/songs');
    }

    private function handleSongCover(array $file): string|null
    {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowed, true)) return null;
        if ($file['size'] > 2097152) return null;
        $coverDir = __DIR__ . '/../../public/uploads/covers/';
        if (!is_dir($coverDir)) mkdir($coverDir, 0755, true);
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $inExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $inExt, true)) return null;
        $filename = 'song_' . uniqid() . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], $coverDir . $filename) ? $filename : null;
    }

    private function getAudioDuration(string $filePath): int
    {
        $size = filesize($filePath);
        if ($size < 128) return 0;

        $fp = fopen($filePath, 'rb');
        if (!$fp) return 0;

        $header = fread($fp, 4);
        fclose($fp);

        if ($header === false || strlen($header) < 4) return 0;

        // Check for valid MPEG frame sync (first 11 bits set)
        $sync = (ord($header[0]) << 8) | ord($header[1]);
        if (($sync & 0xFFF0) !== 0xFFF0) {
            // Not MPEG audio, try ffprobe fallback
            return $this->execDuration($filePath);
        }

        // Parse bitrate from header
        $bitrates = [
            0 => [0, 32, 64, 96, 128, 160, 192, 224, 256, 288, 320, 352, 384, 416, 448, 0],
            1 => [0, 32, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 384, 0],
            2 => [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 0],
        ];

        $version = (ord($header[1]) >> 3) & 0x03;
        $layer = (ord($header[1]) >> 1) & 0x03;
        $bitrateIdx = (ord($header[2]) >> 4) & 0x0F;

        if ($version === 1) $v = 0;
        elseif ($version === 2 || $version === 0) $v = ($layer === 3) ? 0 : 1;
        else $v = 2;

        if ($bitrateIdx > 14 || !isset($bitrates[$v][$bitrateIdx])) return $this->execDuration($filePath);

        $bitrate = $bitrates[$v][$bitrateIdx] * 1000;
        if ($bitrate <= 0) return $this->execDuration($filePath);

        $duration = ($size * 8) / $bitrate;
        return (int) round($duration);
    }

    private function execDuration(string $filePath): int
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'wav') {
            $fp = fopen($filePath, 'rb');
            if (!$fp) return 0;
            fread($fp, 28);
            $chunkSize = fread($fp, 4);
            fclose($fp);
            if ($chunkSize && strlen($chunkSize) === 4) {
                $dataSize = unpack('V', $chunkSize)[1];
                $size = filesize($filePath);
                // Assume 16-bit stereo 44100Hz
                $bytesPerSec = 44100 * 2 * 2;
                if ($bytesPerSec > 0) return (int) round($size / $bytesPerSec);
            }
        }
        return 0;
    }

    public function uploadAjax(): void
    {
        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            $this->json(['error' => 'Unauthorized'], 403);
        }

        $this->validateCsrf();
        $title  = trim($_POST['title'] ?? '');
        $artist = trim($_POST['artist'] ?? '');
        $file   = $_FILES['song_file'] ?? null;

        if ($title === '' || $artist === '') {
            $this->json(['error' => 'Title and artist are required.'], 400);
        }

        $songModel = new Song($this->db);
        $existing = $songModel->findByTitleArtist($title, $artist);
        if ($existing) {
            $this->json(['error' => 'Duplicate: "' . htmlspecialchars($existing['title'], ENT_QUOTES, 'UTF-8') . '" by ' . htmlspecialchars($existing['artist'], ENT_QUOTES, 'UTF-8') . ' already exists.'], 409);
        }

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large (max 50MB).',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file sent.',
                default => 'Upload failed.',
            };
            $this->json(['error' => $errorMsg], 400);
        }

        if ($file['size'] > 52428800) {
            $this->json(['error' => 'File is too large (max 50MB).'], 400);
        }

        $allowed = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav'];
        $mime    = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed, true)) {
            $this->json(['error' => 'Only MP3 and WAV files are allowed.'], 400);
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['mp3', 'wav'], true)) {
            $this->json(['error' => 'Only MP3 and WAV files are allowed.'], 400);
        }

        $filename = uniqid('song_', true) . '.' . $extension;
        $dest     = UPLOAD_PATH . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $this->json(['error' => 'Failed to save file.'], 500);
        }

        $duration = $this->getAudioDuration($dest);

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleSongCover($cover);
        }

        try {
            $songModel = new Song($this->db);
            $songModel->create([
                'uploaded_by' => $this->currentUserId(),
                'title'       => $title,
                'artist'      => $artist,
                'file_path'   => $filename,
                'duration'    => $duration,
                'album_id'    => $_POST['album_id'] ?? '',
                'cover_path'  => $coverPath,
                'mood'        => $_POST['mood'] ?? '',
                'genre'       => $_POST['genre'] ?? '',
            ]);
            $this->json(['ok' => true, 'title' => $title]);
        } catch (PDOException $e) {
            ErrorHandler::log('SONG', 'AJAX upload create failed: ' . $e->getMessage());
            if ($coverPath) @unlink(__DIR__ . '/../../public/uploads/covers/' . $coverPath);
            @unlink($dest);
            $this->json(['error' => 'Failed to save song.'], 500);
        }
    }

    public function deleteOwn(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['id'] ?? 0);

        if ($songId <= 0) {
            Flash::error('Invalid song.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }

        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song) {
            Flash::error('Song not found.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }

        $userId = $this->currentUserId();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';

        if (!$isAdmin && (int) $song['uploaded_by'] !== $userId) {
            Flash::error('You can only delete songs you uploaded.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }

        $filePath = UPLOAD_PATH . $song['file_path'];
        $coverPath = !empty($song['cover_path']) ? __DIR__ . '/../../public/uploads/covers/' . $song['cover_path'] : null;

        $songModel->deleteById($songId);

        if (file_exists($filePath)) @unlink($filePath);
        if ($coverPath && file_exists($coverPath)) @unlink($coverPath);

        Flash::success('Song deleted.');
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
    }

    public function download(): void
    {
        $songId = (int) ($_GET['id'] ?? 0);
        if ($songId <= 0) {
            $this->redirect('/songs');
        }

        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song) {
            $this->redirect('/songs');
        }

        $filePath = UPLOAD_PATH . $song['file_path'];
        if (!file_exists($filePath)) {
            Flash::error('File not found.');
            $this->redirect('/songs');
        }

        $ext = strtolower(pathinfo($song['file_path'], PATHINFO_EXTENSION));
        $mimeMap = ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'flac' => 'audio/flac', 'm4a' => 'audio/mp4'];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';

        $filename = Validator::sanitizeFilename($song['title'] . ' - ' . $song['artist'] . '.' . $ext);
        $fileSize = filesize($filePath);

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');

        $range = $_SERVER['HTTP_RANGE'] ?? null;

        if ($range) {
            preg_match('/bytes=(\d+)-(\d*)/', $range, $matches);
            $start = (int) $matches[1];
            $end = $matches[2] !== '' ? (int) $matches[2] : $fileSize - 1;

            if ($start >= $fileSize || $end >= $fileSize) {
                header('HTTP/1.1 416 Range Not Satisfiable');
                header('Content-Range: bytes */' . $fileSize);
                exit;
            }

            $length = $end - $start + 1;

            header('HTTP/1.1 206 Partial Content');
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
            header('Content-Length: ' . $length);
            header('Content-Disposition: inline; filename="' . $filename . '"');

            $fp = fopen($filePath, 'rb');
            fseek($fp, $start);
            $chunkSize = 8192;
            $sent = 0;
            while (!feof($fp) && $sent < $length && connection_status() === CONNECTION_NORMAL) {
                $read = min($chunkSize, $length - $sent);
                echo fread($fp, $read);
                $sent += $read;
                flush();
            }
            fclose($fp);
            exit;
        }

        header('Content-Length: ' . $fileSize);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        readfile($filePath);
        exit;
    }
}
