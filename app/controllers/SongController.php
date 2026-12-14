<?php

// ========================================
// SongController - Xu ly bai hat
// Chuc nang: danh sach, tim kiem, loc mood, phan trang,
// upload, download, lời bai hat, random, autocomplete
// ========================================

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Validator.php';
require_once __DIR__ . '/../../core/AudioQuality.php';
require_once __DIR__ . '/../../core/AudioFeatures.php';
require_once __DIR__ . '/../models/Song.php';
require_once __DIR__ . '/../models/Album.php';

class SongController extends Controller
{
    private array $sortWhitelist = ['title_asc', 'title_desc', 'artist_asc', 'newest', 'most_played', 'duration_asc'];

    public function index(): void
    {
        $songModel = new Song($this->db);
        $userId    = $this->currentUserId();

        $this->backfillMissingDurations();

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
        $sharedSongId = max(0, (int) ($_GET['id'] ?? 0));
        $sort    = in_array($_GET['sort'] ?? '', $this->sortWhitelist, true) ? $_GET['sort'] : 'newest';
        $page = 1;
        $offset = 0;
        $total = 0;
        $totalPages = 1;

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

        if ($sharedSongId > 0) {
            $sharedSong = $songModel->findById($sharedSongId);
            $songs = $sharedSong ? [$sharedSong] : [];
            $total = count($songs);
        } elseif ($mood !== '') {
            $songs = $songModel->findByMood($mood, $sort);
            $total = count($songs);
        } elseif ($keyword !== '') {
            $songs = $songModel->search($keyword, $sort);
            $total = count($songs);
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
            'total'       => $total,
            'username'    => $_SESSION['username'] ?? '',
            'favorites'   => array_flip($favorites),
            'sharedSongId' => $sharedSongId,
        ]);
    }

    public function uploadForm(): void
    {
        $albumModel = new Album($this->db);
        $limits = $this->audioUploadLimits();

        $this->view('songs/upload', [
            'title'          => 'Upload Song',
            'albums'         => $albumModel->findAll(),
            'uploadMaxBytes' => $limits['file'],
            'uploadMaxLabel' => $this->formatByteLimit($limits['file']),
            'postMaxBytes'   => $limits['post'],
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
        require_once __DIR__ . '/VibeController.php';
        header('Cache-Control: private, no-store');
        $uid=(int)$this->currentUserId();
        if (RateLimiter::isLimited('catalog_radio',30,60,(string)$uid)) $this->json(['error'=>'Try again in a moment.'],429);
        $excludeId = filter_input(INPUT_GET,'exclude',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
        $recent = is_string($_GET['recent'] ?? null) ? substr($_GET['recent'],0,150) : '';
        $ids = array_map('intval',array_filter(array_slice(explode(',',$recent),0,12),'ctype_digit'));
        $pool=(new VibeIntelligence($this->db))->generate($uid,'autoplay',$excludeId,$ids);
        $song = $pool['shelves'][0]['tracks'][0] ?? null;
        if (!$song) {
            $this->json(['error' => 'No songs found'], 404);
        }
        $this->json(VibeController::track($song));
    }

    public function audioQuality(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $song = $id ? (new Song($this->db))->findById($id) : null;
        header('Cache-Control: private, no-store');
        if (!$song) $this->json(['status' => 'unsupported'], 404);
        $name = (string) $song['file_path'];
        $hash=null;
        $data = AudioQuality::lookup($name, UPLOAD_PATH, AudioQuality::MANIFEST, $hash);
        $data['features']=(new AudioFeatures())->lookup($name,UPLOAD_PATH,$hash);
        if ($data['status']==='analyzed' || $data['features']['status']==='analyzed') $data['source']=$name;
        $this->json($data);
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
        $limits = $this->audioUploadLimits();
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($_POST) && empty($_FILES)) {
            Flash::error(
                'The upload exceeds the server request limit'
                . ($limits['post'] > 0 ? ' (' . $this->formatByteLimit($limits['post']) . ')' : '')
                . '.'
            );
            $this->redirect('/songs/upload');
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
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The audio file exceeds the server limit (' . $this->formatByteLimit($limits['file']) . ').',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'Please select a file.',
                default => 'Upload failed. Please try again.',
            };
            Flash::error($errorMsg);
            $this->redirect('/songs/upload');
        }

        if ((int) $file['size'] > $limits['file']) {
            Flash::error('The audio file exceeds the server limit (' . $this->formatByteLimit($limits['file']) . ').');
            $this->redirect('/songs/upload');
        }

        $extension = $this->audioExtensionForUpload($file);
        if ($extension === null) {
            Flash::error('The selected file is not a valid MP3 or WAV audio file.');
            $this->redirect('/songs/upload');
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $filename = 'song_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $dest     = UPLOAD_PATH . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Flash::error('Failed to upload file.');
            $this->redirect('/songs/upload');
        }

        $duration = $this->durationWithClientFallback($dest, $_POST['duration'] ?? null);

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleSongCover($cover);
        }

        try {
            $songModel = new Song($this->db);
            $songId = $songModel->create([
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
            $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $coverPath);
            $this->removeMediaFile(UPLOAD_PATH, $filename);
            Flash::error('Failed to save song. Please try again.');
            $this->redirect('/songs/upload');
        }

        $this->redirect('/songs');
    }

    private function handleSongCover(array $file): string|null
    {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($extensions[$mime])) return null;
        if ($file['size'] > 2097152) return null;
        $coverDir = __DIR__ . '/../../public/uploads/covers/';
        if (!is_dir($coverDir)) mkdir($coverDir, 0755, true);
        $filename = 'song_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        return move_uploaded_file($file['tmp_name'], $coverDir . $filename) ? $filename : null;
    }

    private function durationWithClientFallback(string $filePath, mixed $clientDuration): int
    {
        $duration = $this->getAudioDuration($filePath);
        if ($duration > 0) {
            return $duration;
        }

        $clientSeconds = filter_var($clientDuration, FILTER_VALIDATE_FLOAT);
        if ($clientSeconds !== false && is_finite((float) $clientSeconds) && (float) $clientSeconds > 0) {
            return (int) round((float) $clientSeconds);
        }

        return 0;
    }

    private function backfillMissingDurations(): void
    {
        $stmt = $this->db->query(
            'SELECT id, file_path FROM songs WHERE duration <= 0 ORDER BY id ASC LIMIT 20'
        );
        $update = $this->db->prepare(
            'UPDATE songs SET duration = :duration WHERE id = :id AND duration <= 0'
        );

        foreach ($stmt->fetchAll() as $song) {
            $duration = $this->getAudioDuration(UPLOAD_PATH . $song['file_path']);
            if ($duration <= 0) {
                continue;
            }

            $update->execute([
                'duration' => $duration,
                'id'       => (int) $song['id'],
            ]);
        }
    }

    private function getAudioDuration(string $filePath): int
    {
        if (!is_file($filePath) || filesize($filePath) < 128) {
            return 0;
        }

        $ffprobeDuration = $this->ffprobeDuration($filePath);
        if ($ffprobeDuration > 0) {
            return $ffprobeDuration;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'wav') {
            return $this->wavDuration($filePath);
        }

        if ($ext === 'mp3') {
            return $this->mp3Duration($filePath);
        }

        return 0;
    }

    private function ffprobeDuration(string $filePath): int
    {
        if (!function_exists('shell_exec')) {
            return 0;
        }

        $command = 'ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($filePath) . ' 2>&1';
        $output = @shell_exec($command);
        $seconds = is_string($output) ? (float) trim($output) : 0.0;

        return $seconds > 0 ? (int) round($seconds) : 0;
    }

    private function wavDuration(string $filePath, bool $validate = false): int
    {
        $fp = fopen($filePath, 'rb');
        if (!$fp) {
            return 0;
        }

        $riff = fread($fp, 12);
        if ($riff === false || strlen($riff) < 12 || substr($riff, 0, 4) !== 'RIFF' || substr($riff, 8, 4) !== 'WAVE') {
            fclose($fp);
            return 0;
        }

        $byteRate = 0;
        $dataSize = 0;
        $size = filesize($filePath);
        while (!feof($fp)) {
            $chunkHeader = fread($fp, 8);
            if ($chunkHeader === false || strlen($chunkHeader) < 8) {
                break;
            }

            $chunkId = substr($chunkHeader, 0, 4);
            $chunkSize = unpack('V', substr($chunkHeader, 4, 4))[1];
            if ($chunkSize > $size - ftell($fp)) break;
            if ($chunkId === 'fmt ') {
                if ($chunkSize < 16) break;
                $fmt = fread($fp, 16);
                fseek($fp, $chunkSize - 16, SEEK_CUR);
                if ($fmt !== false && strlen($fmt) >= 16) {
                    $byteRate = unpack('V', substr($fmt, 8, 4))[1];
                }
            } elseif ($chunkId === 'data') {
                $dataSize = $chunkSize;
                break;
            } else {
                fseek($fp, $chunkSize, SEEK_CUR);
            }

            if ($chunkSize % 2 === 1) {
                fseek($fp, 1, SEEK_CUR);
            }
        }
        fclose($fp);

        return ($byteRate > 0 && $dataSize > 0) ? max($validate ? 1 : 0, (int) round($dataSize / $byteRate)) : 0;
    }

    private function mp3Duration(string $filePath): int
    {
        $size = filesize($filePath);
        $fp = fopen($filePath, 'rb');
        if (!$fp) {
            return 0;
        }

        $start = 0;
        $id3 = fread($fp, 10);
        if ($id3 !== false && strlen($id3) === 10 && substr($id3, 0, 3) === 'ID3') {
            $start = 10 + $this->synchsafeToInt(substr($id3, 6, 4));
        }
        fseek($fp, $start);

        $header = null;
        $frameOffset = $start;
        while (!feof($fp) && ftell($fp) < min($size - 4, $start + 1048576)) {
            $pos = ftell($fp);
            $bytes = fread($fp, 4);
            if ($bytes === false || strlen($bytes) < 4) {
                break;
            }

            $sync = (ord($bytes[0]) << 8) | ord($bytes[1]);
            if (($sync & 0xFFE0) === 0xFFE0 && $this->parseMp3FrameHeader($bytes) !== null) {
                $header = $bytes;
                $frameOffset = $pos;
                break;
            }
            fseek($fp, $pos + 1);
        }

        if ($header === null) {
            fclose($fp);
            return 0;
        }

        $frame = $this->parseMp3FrameHeader($header);
        if ($frame === null || $frame['bitrate'] <= 0 || $frame['sampleRate'] <= 0) {
            fclose($fp);
            return 0;
        }

        $xingOffset = $frame['channelMode'] === 3 ? 21 : 36;
        if ($frame['version'] !== 3) {
            $xingOffset = $frame['channelMode'] === 3 ? 13 : 21;
        }

        fseek($fp, $frameOffset + $xingOffset);
        $xing = fread($fp, 16);
        if ($xing !== false && strlen($xing) >= 12 && (substr($xing, 0, 4) === 'Xing' || substr($xing, 0, 4) === 'Info')) {
            $flags = unpack('N', substr($xing, 4, 4))[1];
            if (($flags & 1) === 1) {
                $frames = unpack('N', substr($xing, 8, 4))[1];
                fclose($fp);
                return $frames > 0 ? (int) round(($frames * $frame['samples']) / $frame['sampleRate']) : 0;
            }
        }

        fseek($fp, $frameOffset + 36);
        $vbri = fread($fp, 22);
        if ($vbri !== false && strlen($vbri) >= 18 && substr($vbri, 0, 4) === 'VBRI') {
            $frames = unpack('N', substr($vbri, 14, 4))[1];
            fclose($fp);
            return $frames > 0 ? (int) round(($frames * $frame['samples']) / $frame['sampleRate']) : 0;
        }
        fclose($fp);

        return (int) round((($size - $frameOffset) * 8) / $frame['bitrate']);
    }

    private function parseMp3FrameHeader(string $header): ?array
    {
        $b1 = ord($header[1]);
        $b2 = ord($header[2]);
        $b3 = ord($header[3]);

        $version = ($b1 >> 3) & 0x03;
        $layer = ($b1 >> 1) & 0x03;
        $bitrateIdx = ($b2 >> 4) & 0x0F;
        $sampleIdx = ($b2 >> 2) & 0x03;

        if ($version === 1 || $layer === 0 || $bitrateIdx === 0 || $bitrateIdx === 15 || $sampleIdx === 3) {
            return null;
        }

        $bitrateTable = [
            'V1L1' => [0, 32, 64, 96, 128, 160, 192, 224, 256, 288, 320, 352, 384, 416, 448],
            'V1L2' => [0, 32, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 384],
            'V1L3' => [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320],
            'V2L1' => [0, 32, 48, 56, 64, 80, 96, 112, 128, 144, 160, 176, 192, 224, 256],
            'V2L2' => [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160],
            'V2L3' => [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160],
        ];

        $layerName = [1 => 'L3', 2 => 'L2', 3 => 'L1'][$layer];
        $versionName = $version === 3 ? 'V1' : 'V2';
        $bitrate = $bitrateTable[$versionName . $layerName][$bitrateIdx] * 1000;
        $sampleRates = $version === 3 ? [44100, 48000, 32000] : ($version === 2 ? [22050, 24000, 16000] : [11025, 12000, 8000]);
        $sampleRate = $sampleRates[$sampleIdx];
        $samples = $layerName === 'L1' ? 384 : (($layerName === 'L3' && $version !== 3) ? 576 : 1152);

        return [
            'version' => $version,
            'bitrate' => $bitrate,
            'sampleRate' => $sampleRate,
            'samples' => $samples,
            'channelMode' => ($b3 >> 6) & 0x03,
        ];
    }

    private function synchsafeToInt(string $bytes): int
    {
        if (strlen($bytes) !== 4) {
            return 0;
        }

        return (ord($bytes[0]) << 21) | (ord($bytes[1]) << 14) | (ord($bytes[2]) << 7) | ord($bytes[3]);
    }

    public function uploadAjax(): void
    {
        $limits = $this->audioUploadLimits();
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

        if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
            ErrorHandler::log('SONG', 'Upload rejected before PHP parsed the request. Content length: ' . $contentLength);
            $this->json([
                'error' => 'The upload exceeds the server request limit'
                    . ($limits['post'] > 0 ? ' (' . $this->formatByteLimit($limits['post']) . ')' : '')
                    . '. Choose a smaller audio or cover file.',
                'code' => 'POST_TOO_LARGE',
            ], 413);
        }

        if (!$this->isValidCsrfToken($_POST['_token'] ?? '')) {
            $this->json([
                'error' => 'Your session has expired. Refresh the page and try again.',
                'code' => 'INVALID_CSRF',
            ], 419);
        }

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
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The audio file exceeds the server limit (' . $this->formatByteLimit($limits['file']) . ').',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file sent.',
                default => 'Upload failed.',
            };
            ErrorHandler::log('SONG', 'Upload rejected with PHP file error: ' . (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE));
            $this->json(['error' => $errorMsg, 'code' => 'UPLOAD_ERROR'], 400);
        }

        if ((int) $file['size'] > $limits['file']) {
            $this->json([
                'error' => 'The audio file exceeds the server limit (' . $this->formatByteLimit($limits['file']) . ').',
                'code' => 'FILE_TOO_LARGE',
            ], 413);
        }

        $extension = $this->audioExtensionForUpload($file);
        if ($extension === null) {
            ErrorHandler::log(
                'SONG',
                'Upload rejected for invalid audio type. MIME: '
                    . (function_exists('mime_content_type') ? (string) @mime_content_type($file['tmp_name']) : 'unavailable')
            );
            $this->json([
                'error' => 'The selected file is not a valid MP3 or WAV audio file.',
                'code' => 'INVALID_AUDIO_TYPE',
            ], 415);
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $filename = 'song_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $dest     = UPLOAD_PATH . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $this->json(['error' => 'Failed to save file.'], 500);
        }

        $duration = $this->durationWithClientFallback($dest, $_POST['duration'] ?? null);

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleSongCover($cover);
        }

        try {
            $songModel = new Song($this->db);
            $songId = $songModel->create([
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
            $this->json([
                'ok' => true,
                'id' => $songId,
                'title' => $title,
                'artist' => $artist,
                'cover_path' => $coverPath,
                'duration' => $duration,
            ]);
        } catch (PDOException $e) {
            ErrorHandler::log('SONG', 'AJAX upload create failed: ' . $e->getMessage());
            $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $coverPath);
            $this->removeMediaFile(UPLOAD_PATH, $filename);
            $this->json(['error' => 'Failed to save song.'], 500);
        }
    }

    private function audioUploadLimits(): array
    {
        $appLimit = defined('MAX_FILE_SIZE') ? (int) MAX_FILE_SIZE : 52428800;
        $phpUploadLimit = $this->iniByteLimit((string) ini_get('upload_max_filesize'));
        $postLimit = $this->iniByteLimit((string) ini_get('post_max_size'));
        $fileLimit = $appLimit;

        if ($phpUploadLimit > 0) {
            $fileLimit = min($fileLimit, $phpUploadLimit);
        }
        if ($postLimit > 0) {
            $multipartReserve = min(262144, max(16384, (int) floor($postLimit * 0.02)));
            $fileLimit = min($fileLimit, max(1, $postLimit - $multipartReserve));
        }

        return ['file' => max(1, $fileLimit), 'post' => max(0, $postLimit)];
    }

    private function iniByteLimit(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        $number = (float) $value;
        $unit = strtolower(substr($value, -1));
        $multiplier = match ($unit) {
            'g' => 1073741824,
            'm' => 1048576,
            'k' => 1024,
            default => 1,
        };

        return max(0, (int) floor($number * $multiplier));
    }

    private function formatByteLimit(int $bytes): string
    {
        if ($bytes >= 1048576) {
            $megabytes = $bytes / 1048576;
            if (abs($megabytes - round($megabytes)) < 0.05) {
                return number_format($megabytes, 0, '.', '') . ' MB';
            }

            return rtrim(rtrim(number_format($megabytes, 1, '.', ''), '0'), '.') . ' MB';
        }

        return max(1, (int) floor($bytes / 1024)) . ' KB';
    }

    private function audioExtensionForUpload(array $file): ?string
    {
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['mp3', 'wav'], true)) {
            return null;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return null;
        }

        $mime = function_exists('mime_content_type') ? strtolower((string) @mime_content_type($tmpPath)) : '';
        $knownMimes = [
            'audio/mpeg' => 'mp3',
            'audio/mp3' => 'mp3',
            'audio/wav' => 'wav',
            'audio/x-wav' => 'wav',
            'audio/wave' => 'wav',
            'audio/vnd.wave' => 'wav',
        ];

        if (($knownMimes[$mime] ?? $extension) !== $extension) return null;
        if (!isset($knownMimes[$mime]) && !in_array($mime, ['', 'application/octet-stream'], true)) return null;

        $valid = $extension === 'wav' ? $this->wavDuration($tmpPath, true) > 0 : $this->hasMp3Frames($tmpPath);
        return $valid ? $extension : null;
    }

    private function hasMp3Frames(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if (!$handle) return false;
        try {
            $size = filesize($path);
            $tag = fread($handle, 10);
            $offset = 0;
            if (strlen($tag) === 10 && str_starts_with($tag, 'ID3')) {
                $offset = 10 + $this->synchsafeToInt(substr($tag, 6, 4));
                if (ord($tag[3]) === 4 && (ord($tag[5]) & 16)) $offset += 10;
            }
            $previous = null;
            for ($index = 0; $index < 2; $index++) {
                if ($offset + 4 > $size || fseek($handle, $offset) !== 0) return false;
                $header = fread($handle, 4);
                if (strlen($header) !== 4 || ord($header[0]) !== 255 || (ord($header[1]) & 230) !== 226) return false;
                $frame = $this->parseMp3FrameHeader($header);
                if (!$frame || ($previous && $previous['sampleRate'] !== $frame['sampleRate'])) return false;
                $offset += intdiv($frame['samples'] * $frame['bitrate'], 8 * $frame['sampleRate']) + ((ord($header[2]) >> 1) & 1);
                $previous = $frame;
            }
            return $offset <= $size;
        } finally {
            fclose($handle);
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

        if (($_SESSION['role'] ?? '') !== 'admin') {
            Flash::error('Only administrators can delete songs.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }

        if (!$songModel->deleteById($songId, $song['cover_path'])) {
            Flash::error('Song could not be deleted.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
        }

        $this->removeMediaFile(UPLOAD_PATH, $song['file_path']);
        $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $song['cover_path']);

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

        if ($range && preg_match('/^bytes=(\d*)-(\d*)$/iD', trim($range), $matches) && ($matches[1] !== '' || $matches[2] !== '')) {
            $start = $matches[1] === '' ? $fileSize - min($fileSize, (int) $matches[2]) : (int) $matches[1];
            $end = $matches[1] === '' || $matches[2] === '' ? $fileSize - 1 : min((int) $matches[2], $fileSize - 1);

            if ($start >= $fileSize || $end < $start) {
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
                $data = fread($fp, $read);
                if ($data === false || $data === '') break;
                echo $data;
                $sent += strlen($data);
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
