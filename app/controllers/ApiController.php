<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Mailer.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../core/Validator.php';
require_once __DIR__ . '/../models/ApiToken.php';
require_once __DIR__ . '/../models/ListenHistory.php';
require_once __DIR__ . '/../models/Playlist.php';
require_once __DIR__ . '/../models/User.php';

class ApiController extends Controller
{
    private ?array $inputCache = null;

    public function register(): void
    {
        $input = $this->input();
        $username = trim((string) ($input['username'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');

        if (RateLimiter::isLimited('api_register', 5, 300, $email)) {
            $this->error('rate_limited', 'Too many registration attempts. Please try again later.', 429);
        }
        if (($error = Validator::username($username)) !== null) $this->error('invalid_username', $error, 422);
        if (($error = Validator::email($email)) !== null) $this->error('invalid_email', $error, 422);
        if ($password !== $confirmation) $this->error('password_mismatch', 'Passwords do not match.', 422);
        if (($error = Validator::password($password)) !== null) $this->error('invalid_password', $error, 422);

        $users = new User($this->db);
        $token = bin2hex(random_bytes(32));
        try {
            $userId = $users->create([
                'username' => $username,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'user',
                'email_verified' => 0,
                'verification_token' => hash('sha256', $token),
                'verification_expires_at' => date('Y-m-d H:i:s', time() + 86400),
            ]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $this->respond(['accepted' => true, 'verification_required' => true], 202);
            }
            ErrorHandler::log('API', 'Registration could not be stored.');
            $this->error('registration_failed', 'The account could not be created.', 500);
        }

        if (!Mailer::sendVerificationEmail($email, $token)) {
            ErrorHandler::log('API', 'Verification email failed for user ' . $userId);
        }

        $this->respond(['accepted' => true, 'verification_required' => true], 202);
    }

    public function forgotPassword(): void
    {
        $email = strtolower(trim((string) ($this->input()['email'] ?? '')));
        if (RateLimiter::isLimited('api_forgot_password', 3, 600, $email)) {
            $this->error('rate_limited', 'Too many requests. Please try again later.', 429);
        }
        if (($error = Validator::email($email)) !== null) $this->error('invalid_email', $error, 422);

        $user = (new User($this->db))->findByEmail($email);
        if ($user && !empty($user['email_verified'])) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $this->db->beginTransaction();
            try {
                $this->db->prepare('DELETE FROM password_resets WHERE email = :email')->execute(['email' => $email]);
                $stmt = $this->db->prepare(
                    'INSERT INTO password_resets (email, token, expires_at)
                     VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                );
                $stmt->execute(['email' => $email, 'token' => $tokenHash]);
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                ErrorHandler::log('API', 'Password reset request failed: ' . $e->getMessage());
                $this->error('request_failed', 'The request could not be completed.', 500);
            }
            if (!Mailer::sendResetLink($email, $token)) {
                $this->db->prepare('DELETE FROM password_resets WHERE token = :token')->execute(['token' => $tokenHash]);
                ErrorHandler::log('API', 'Password reset email failed for user ' . (int) $user['id']);
            }
        }

        $this->respond(['accepted' => true], 202);
    }

    public function login(): void
    {
        $input = $this->input();
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $deviceName = trim((string) ($input['device_name'] ?? 'Mobile device'));
        $deviceName = mb_substr($deviceName !== '' ? $deviceName : 'Mobile device', 0, 100, 'UTF-8');

        if (RateLimiter::isLimited('api_login', RATE_LIMIT_LOGIN_MAX, RATE_LIMIT_LOGIN_WINDOW, $email)) {
            $this->error('rate_limited', 'Too many login attempts. Please try again later.', 429);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->error('invalid_credentials', 'Email and password are required.', 422);
        }

        $user = (new User($this->db))->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password'])) {
            $this->error('invalid_credentials', 'Invalid email or password.', 401);
        }
        if (!empty($user['is_banned'])) {
            $this->error('account_suspended', 'This account has been suspended.', 403);
        }
        if (empty($user['email_verified'])) {
            $this->error('email_unverified', 'Please verify your email before logging in.', 403);
        }

        RateLimiter::reset('api_login', $email);
        $issued = (new ApiToken($this->db))->issue(
            (int) $user['id'],
            (int) ($user['session_version'] ?? 1),
            $deviceName
        );

        $this->respond([
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['expires_at'],
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function logout(): void
    {
        (new ApiToken($this->db))->revoke(Middleware::apiTokenId(), Middleware::apiUserId());
        $this->respond(['revoked' => true]);
    }

    public function me(): void
    {
        $identity = Middleware::apiIdentity() ?? [];
        $this->respond([
            'user' => $this->serializeUser($identity),
            'device' => [
                'name' => (string) ($identity['device_name'] ?? ''),
                'token_expires_at' => $identity['expires_at'] ?? null,
            ],
        ]);
    }

    public function updateProfile(): void
    {
        $username = trim((string) ($this->input()['username'] ?? ''));
        if (($error = Validator::username($username)) !== null) $this->error('invalid_username', $error, 422);

        $users = new User($this->db);
        $existing = $users->findByUsername($username);
        $userId = Middleware::apiUserId();
        if ($existing && (int) $existing['id'] !== $userId) {
            $this->error('username_taken', 'Username is already taken.', 409);
        }
        $users->updateUsername($userId, $username);
        $this->respond(['user' => $this->serializeUser($users->findById($userId) ?? [])]);
    }

    public function changePassword(): void
    {
        $input = $this->input();
        $current = (string) ($input['current_password'] ?? '');
        $password = (string) ($input['new_password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');
        $users = new User($this->db);
        $user = $users->findById(Middleware::apiUserId());

        if (!$user || !password_verify($current, (string) $user['password'])) {
            $this->error('invalid_current_password', 'Current password is incorrect.', 403);
        }
        if ($password !== $confirmation) $this->error('password_mismatch', 'Passwords do not match.', 422);
        if (($error = Validator::password($password)) !== null) $this->error('invalid_password', $error, 422);
        if (password_verify($password, (string) $user['password'])) {
            $this->error('password_unchanged', 'New password must differ from the current password.', 422);
        }

        $users->updatePasswordAndRevokeSessions((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        $this->respond(['sessions_revoked' => true]);
    }

    public function logoutAll(): void
    {
        $password = (string) ($this->input()['password'] ?? '');
        $users = new User($this->db);
        $user = $users->findById(Middleware::apiUserId());
        if (!$user || !password_verify($password, (string) $user['password'])) {
            $this->error('invalid_password', 'Password is incorrect.', 403);
        }
        $users->revokeAllSessions((int) $user['id']);
        $this->respond(['sessions_revoked' => true]);
    }

    public function songs(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;
        $query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
        $mood = mb_substr(trim((string) ($_GET['mood'] ?? '')), 0, MAX_MOOD_LENGTH, 'UTF-8');

        $where = [];
        $params = [];
        if ($query !== '') {
            $where[] = '(s.title LIKE :title_query OR s.artist LIKE :artist_query)';
            $params['title_query'] = '%' . $query . '%';
            $params['artist_query'] = '%' . $query . '%';
        }
        if ($mood !== '') {
            $where[] = 's.mood = :mood';
            $params['mood'] = $mood;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM songs s' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT s.*, a.title AS album_name
             FROM songs s LEFT JOIN albums a ON a.id = s.album_id' . $whereSql . '
             ORDER BY s.created_at DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) $stmt->bindValue($key, $value, PDO::PARAM_STR);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $this->respond([
            'songs' => array_map(fn (array $song): array => $this->serializeSong($song), $stmt->fetchAll(PDO::FETCH_ASSOC)),
        ], 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
        ]);
    }

    public function library(): void
    {
        $this->respond($this->librarySnapshot(Middleware::apiUserId()));
    }

    public function bootstrap(): void
    {
        $userId = Middleware::apiUserId();
        $songStmt = $this->db->query(
            'SELECT s.*, a.title AS album_name
             FROM songs s LEFT JOIN albums a ON a.id = s.album_id
             ORDER BY s.created_at DESC LIMIT 100'
        );
        $identity = Middleware::apiIdentity() ?? [];

        $this->respond([
            'api_version' => 'v1',
            'server_time' => gmdate('c'),
            'user' => $this->serializeUser($identity),
            'catalog' => array_map(fn (array $song): array => $this->serializeSong($song), $songStmt->fetchAll(PDO::FETCH_ASSOC)),
            'library' => $this->librarySnapshot($userId),
        ]);
    }

    public function syncFavorite(): void
    {
        $input = $this->input();
        $songId = (int) ($input['song_id'] ?? 0);
        $favorite = $this->boolValue($input['favorite'] ?? null, 'favorite');
        $this->assertSong($songId);
        $userId = Middleware::apiUserId();

        if ($favorite) {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO favorites (user_id, song_id, created_at) VALUES (:user_id, :song_id, NOW())'
            );
        } else {
            $stmt = $this->db->prepare('DELETE FROM favorites WHERE user_id = :user_id AND song_id = :song_id');
        }
        $stmt->execute(['user_id' => $userId, 'song_id' => $songId]);
        $this->respond(['song_id' => $songId, 'favorite' => $favorite]);
    }

    public function createPlaylist(): void
    {
        $input = $this->input();
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > MAX_PLAYLIST_NAME_LENGTH) {
            $this->error('invalid_playlist_name', 'Playlist name is required and must be 100 characters or less.', 422);
        }
        $id = (new Playlist($this->db))->create([
            'user_id' => Middleware::apiUserId(),
            'name' => $name,
            'is_public' => false,
        ]);
        $this->respond(['playlist' => ['id' => $id, 'name' => $name, 'is_public' => false, 'song_ids' => []]], 201);
    }

    public function syncPlaylistSong(): void
    {
        $input = $this->input();
        $playlistId = (int) ($input['playlist_id'] ?? 0);
        $songId = (int) ($input['song_id'] ?? 0);
        $present = $this->boolValue($input['present'] ?? null, 'present');
        $this->assertSong($songId);

        $playlistModel = new Playlist($this->db);
        $playlist = $playlistModel->findById($playlistId);
        if (!$playlist || (int) $playlist['user_id'] !== Middleware::apiUserId()) {
            $this->error('playlist_not_found', 'Playlist not found.', 404);
        }

        if ($present) {
            $playlistModel->addSong($playlistId, $songId);
        } else {
            $playlistModel->removeSong($playlistId, $songId);
        }
        $this->respond(['playlist_id' => $playlistId, 'song_id' => $songId, 'present' => $present]);
    }

    public function renamePlaylist(): void
    {
        $input = $this->input();
        $playlistId = (int) ($input['playlist_id'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > MAX_PLAYLIST_NAME_LENGTH) {
            $this->error('invalid_playlist_name', 'Playlist name is required and must be 100 characters or less.', 422);
        }
        $playlist = $this->ownedPlaylist($playlistId);
        (new Playlist($this->db))->rename((int) $playlist['id'], Middleware::apiUserId(), $name);
        $this->respond(['playlist_id' => $playlistId, 'name' => $name]);
    }

    public function deletePlaylist(): void
    {
        $playlistId = (int) ($this->input()['playlist_id'] ?? 0);
        $playlist = $this->ownedPlaylist($playlistId);
        if (!(new Playlist($this->db))->delete($playlistId, Middleware::apiUserId(), $playlist['cover_path'])) {
            $this->error('playlist_conflict', 'Playlist changed. Refresh and try again.', 409);
        }
        $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $playlist['cover_path']);
        $this->respond(['playlist_id' => $playlistId, 'deleted' => true]);
    }

    public function reorderPlaylist(): void
    {
        $input = $this->input();
        $playlistId = (int) ($input['playlist_id'] ?? 0);
        $songIds = array_map('intval', is_array($input['song_ids'] ?? null) ? $input['song_ids'] : []);
        $this->ownedPlaylist($playlistId);
        $playlists = new Playlist($this->db);
        $currentIds = $playlists->getSongIds($playlistId);
        $submittedIds = $songIds;
        sort($submittedIds);
        if (count($songIds) !== count(array_unique($songIds)) || $submittedIds !== $currentIds) {
            $this->error('invalid_playlist_order', 'Song order must contain every playlist song exactly once.', 422);
        }
        if (!$playlists->reorderSongs($playlistId, $songIds)) {
            $this->error('playlist_update_failed', 'Playlist order could not be saved.', 500);
        }
        $this->respond(['playlist_id' => $playlistId, 'song_ids' => $songIds]);
    }

    public function setPlaylistVisibility(): void
    {
        $input = $this->input();
        $playlistId = (int) ($input['playlist_id'] ?? 0);
        $isPublic = $this->boolValue($input['is_public'] ?? null, 'is_public');
        $this->ownedPlaylist($playlistId);
        (new Playlist($this->db))->setVisibility($playlistId, Middleware::apiUserId(), $isPublic);
        $this->respond(['playlist_id' => $playlistId, 'is_public' => $isPublic]);
    }

    public function startListen(): void
    {
        require_once __DIR__ . '/../models/PlaybackData.php';
        if (!(new PlaybackData($this->db))->preferences(Middleware::apiUserId())['save_history']) {
            $this->error('history_disabled', 'Listening history is disabled.', 403);
        }
        if (RateLimiter::isLimited('api_listen_start', 120, 60, (string) Middleware::apiUserId())) {
            $this->error('rate_limited', 'Too many listening requests.', 429);
        }
        $songId = (int) ($this->input()['song_id'] ?? 0);
        $stmt = $this->db->prepare('SELECT duration FROM songs WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $songId]);
        $duration = $stmt->fetchColumn();
        if ($duration === false) $this->error('song_not_found', 'Song not found.', 404);

        $duration = max(0, (int) $duration);
        $threshold = $duration > 0 ? min(30, max(1, (int) ceil($duration * 0.5))) : 30;
        $ticket = 'vbl_' . bin2hex(random_bytes(24));
        $userId = Middleware::apiUserId();
        $this->db->prepare('DELETE FROM api_listen_tickets WHERE user_id = :user_id AND expires_at <= NOW()')
            ->execute(['user_id' => $userId]);
        $insert = $this->db->prepare(
            'INSERT INTO api_listen_tickets
                (user_id, song_id, ticket_hash, threshold_seconds, started_at, expires_at)
             VALUES (:user_id, :song_id, :ticket_hash, :threshold, NOW(), DATE_ADD(NOW(), INTERVAL 2 HOUR))'
        );
        $insert->execute([
            'user_id' => $userId,
            'song_id' => $songId,
            'ticket_hash' => hash('sha256', $ticket),
            'threshold' => $threshold,
        ]);
        $this->respond(['ticket' => $ticket, 'threshold_seconds' => $threshold], 201);
    }

    public function completeListen(): void
    {
        require_once __DIR__ . '/../models/PlaybackData.php';
        if (!(new PlaybackData($this->db))->preferences(Middleware::apiUserId())['save_history']) {
            $this->error('history_disabled', 'Listening history is disabled.', 403);
        }
        $input = $this->input();
        $songId = (int) ($input['song_id'] ?? 0);
        $ticket = trim((string) ($input['ticket'] ?? ''));
        if (!preg_match('/^vbl_[a-f0-9]{48}$/', $ticket)) {
            $this->error('invalid_listen_ticket', 'Listening ticket is invalid.', 422);
        }

        $stmt = $this->db->prepare(
            'SELECT id, threshold_seconds, TIMESTAMPDIFF(SECOND, started_at, NOW()) AS elapsed_seconds
             FROM api_listen_tickets
             WHERE user_id = :user_id AND song_id = :song_id
               AND ticket_hash = :ticket_hash AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([
            'user_id' => Middleware::apiUserId(),
            'song_id' => $songId,
            'ticket_hash' => hash('sha256', $ticket),
        ]);
        $listen = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$listen) $this->error('invalid_listen_ticket', 'Listening ticket is invalid or expired.', 422);
        if ((int) $listen['elapsed_seconds'] < (int) $listen['threshold_seconds']) {
            $this->error('listen_threshold_pending', 'Listening threshold has not been reached.', 425);
        }

        $this->db->beginTransaction();
        try {
            $replayed = false;
            $counted = (new PlaybackData($this->db))->allowQualifiedWrite(Middleware::apiUserId(), null, function () use ($listen, $songId, &$replayed) {
                $delete = $this->db->prepare('DELETE FROM api_listen_tickets WHERE id = :id');
                $delete->execute(['id' => (int) $listen['id']]);
                if ($delete->rowCount() !== 1) { $replayed = true; return false; }
                return (new ListenHistory($this->db))->addIfNotRecent(Middleware::apiUserId(), $songId, 60);
            });
            if ($replayed) {
                $this->db->rollBack();
                $this->error('listen_already_counted', 'This listen was already counted.', 409);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        if ($counted === null) $this->error('history_disabled', 'Listening history is disabled.', 403);
        $this->respond(['counted' => $counted]);
    }

    public function history(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 30)));
        $offset = ($page - 1) * $limit;
        $userId = Middleware::apiUserId();
        $count = $this->db->prepare('SELECT COUNT(*) FROM listen_history WHERE user_id = :user_id');
        $count->execute(['user_id' => $userId]);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT lh.listened_at, s.*, a.title AS album_name
             FROM listen_history lh
             JOIN songs s ON s.id = lh.song_id
             LEFT JOIN albums a ON a.id = s.album_id
             WHERE lh.user_id = :user_id
             ORDER BY lh.listened_at DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $history = array_map(function (array $row): array {
            return ['listened_at' => $row['listened_at']] + $this->serializeSong($row);
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));

        $this->respond(['history' => $history], 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
        ]);
    }

    public function clearHistory(): void
    {
        require_once __DIR__ . '/../models/PlaybackData.php';
        $playback = new PlaybackData($this->db);
        if ($playback->available()) {
            $this->respond(['cleared' => true, 'deleted_count' => $playback->change(Middleware::apiUserId(), 'history')]);
            return;
        }
        $stmt = $this->db->prepare('DELETE FROM listen_history WHERE user_id = :user_id');
        $stmt->execute(['user_id' => Middleware::apiUserId()]);
        $this->respond(['cleared' => true, 'deleted_count' => $stmt->rowCount()]);
    }

    private function librarySnapshot(int $userId): array
    {
        $favorites = $this->db->prepare('SELECT song_id FROM favorites WHERE user_id = :user_id ORDER BY created_at DESC');
        $favorites->execute(['user_id' => $userId]);

        $playlistModel = new Playlist($this->db);
        $playlists = [];
        foreach ($playlistModel->findByUserId($userId) as $playlist) {
            $playlists[] = [
                'id' => (int) $playlist['id'],
                'name' => (string) $playlist['name'],
                'cover_url' => !empty($playlist['cover_path']) ? COVER_URL . rawurlencode($playlist['cover_path']) : null,
                'is_public' => !empty($playlist['is_public']),
                'song_ids' => array_map(static fn (array $song): int => (int) $song['id'], $playlistModel->getSongs((int) $playlist['id'])),
                'created_at' => $playlist['created_at'] ?? null,
            ];
        }

        $historyStmt = $this->db->prepare(
            'SELECT lh.listened_at, s.*, a.title AS album_name
             FROM listen_history lh
             JOIN songs s ON s.id = lh.song_id
             LEFT JOIN albums a ON a.id = s.album_id
             WHERE lh.user_id = :user_id
             ORDER BY lh.listened_at DESC LIMIT 30'
        );
        $historyStmt->execute(['user_id' => $userId]);
        $history = array_map(function (array $row): array {
            return ['listened_at' => $row['listened_at']] + $this->serializeSong($row);
        }, $historyStmt->fetchAll(PDO::FETCH_ASSOC));

        return [
            'favorite_song_ids' => array_map('intval', $favorites->fetchAll(PDO::FETCH_COLUMN)),
            'playlists' => $playlists,
            'history' => $history,
        ];
    }

    private function serializeSong(array $song): array
    {
        return [
            'id' => (int) $song['id'],
            'title' => (string) $song['title'],
            'artist' => (string) $song['artist'],
            'album_id' => isset($song['album_id']) ? (int) $song['album_id'] : null,
            'album_name' => $song['album_name'] ?? null,
            'mood' => $song['mood'] ?? null,
            'genre' => $song['genre'] ?? null,
            'duration_seconds' => (int) ($song['duration'] ?? 0),
            'play_count' => (int) ($song['play_count'] ?? 0),
            'audio_url' => UPLOAD_URL . rawurlencode((string) $song['file_path']),
            'cover_url' => !empty($song['cover_path']) ? COVER_URL . rawurlencode((string) $song['cover_path']) : null,
            'created_at' => $song['created_at'] ?? null,
        ];
    }

    private function serializeUser(array $user): array
    {
        return [
            'id' => (int) ($user['id'] ?? $user['user_id'] ?? 0),
            'username' => (string) ($user['username'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role' => (string) ($user['role'] ?? 'user'),
            'avatar_url' => !empty($user['avatar']) ? BASE_URL . '/public/uploads/avatars/' . rawurlencode((string) $user['avatar']) : null,
        ];
    }

    private function assertSong(int $songId): void
    {
        if ($songId <= 0) $this->error('song_not_found', 'Song not found.', 404);
        $stmt = $this->db->prepare('SELECT 1 FROM songs WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $songId]);
        if (!$stmt->fetchColumn()) $this->error('song_not_found', 'Song not found.', 404);
    }

    private function ownedPlaylist(int $playlistId): array
    {
        $playlist = (new Playlist($this->db))->findById($playlistId);
        if (!$playlist || (int) $playlist['user_id'] !== Middleware::apiUserId()) {
            $this->error('playlist_not_found', 'Playlist not found.', 404);
        }
        return $playlist;
    }

    private function boolValue(mixed $value, string $field): bool
    {
        if (is_bool($value)) return $value;
        if ($value === 1 || $value === '1' || $value === 'true') return true;
        if ($value === 0 || $value === '0' || $value === 'false') return false;
        $this->error('invalid_' . $field, $field . ' must be a boolean.', 422);
    }

    private function input(): array
    {
        if ($this->inputCache !== null) return $this->inputCache;
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
                $this->error('invalid_json', 'Request body must be valid JSON.', 400);
            }
            return $this->inputCache = $decoded;
        }
        return $this->inputCache = $_POST;
    }

    private function respond(array $data, int $status = 200, array $meta = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        $payload = ['data' => $data];
        if ($meta) $payload['meta'] = $meta;
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function error(string $code, string $message, int $status): never
    {
        if ($status === 425) {
            header((string) ($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 425 Too Early');
        } else {
            http_response_code($status);
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode(['error' => ['code' => $code, 'message' => $message]], JSON_UNESCAPED_SLASHES);
        exit;
    }
}
