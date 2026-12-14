<?php

// ========================================
// AdminController - Quan tri he thong
// Chuc nang: dashboard thong ke, quan ly songs/users/albums,
// xem log, health check, uploads, maintenance mode
// ========================================

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Validator.php';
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
        $totalAlbums    = (int) $this->db->query('SELECT COUNT(*) FROM albums')->fetchColumn();
        $maintenance    = file_exists(__DIR__ . '/../../storage/.maintenance');
        $songsNeedAttention = (int) $this->db->query(
            "SELECT COUNT(*) FROM songs
             WHERE COALESCE(TRIM(title), '') = ''
                OR COALESCE(TRIM(artist), '') = ''
                OR album_id IS NULL
                OR COALESCE(cover_path, '') = ''"
        )->fetchColumn();
        $bannedUsers = (int) $this->db->query('SELECT COUNT(*) FROM users WHERE is_banned = 1')->fetchColumn();
        $logDir = __DIR__ . '/../../storage/logs/';
        $logCount = is_dir($logDir) ? count(glob($logDir . '*.log')) : 0;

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
            'SELECT s.id, s.title, s.artist, s.mood, s.cover_path, COALESCE(u.username, \'N/A\') AS uploader
             FROM songs s LEFT JOIN users u ON s.uploaded_by = u.id
             ORDER BY s.created_at DESC LIMIT 5'
        )->fetchAll();

        $weeklyTop = $this->db->query(
            'SELECT s.id, s.title, s.artist, s.play_count, COUNT(lh.id) AS weekly_listens
             FROM songs s
             LEFT JOIN listen_history lh ON s.id = lh.song_id AND lh.listened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY s.id ORDER BY weekly_listens DESC LIMIT 5'
        )->fetchAll();

        $recentPlayedSystem = $this->db->query(
            'SELECT s.title, s.artist, u.username, lh.listened_at
             FROM listen_history lh
             JOIN songs s ON lh.song_id = s.id
             JOIN users u ON lh.user_id = u.id
             ORDER BY lh.listened_at DESC LIMIT 10'
        )->fetchAll();

        $monthlyRegistrations = $this->db->query(
            'SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, COUNT(*) AS count
             FROM users GROUP BY month ORDER BY month DESC LIMIT 6'
        )->fetchAll();

        $dailyListenRows = $this->db->query(
            'SELECT DATE(listened_at) AS listen_date, COUNT(*) AS listens
             FROM listen_history
             WHERE listened_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(listened_at)
             ORDER BY listen_date ASC'
        )->fetchAll();
        $dailyListenMap = [];
        foreach ($dailyListenRows as $row) {
            $dailyListenMap[$row['listen_date']] = (int) $row['listens'];
        }
        $listeningPulse = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = (new DateTimeImmutable('today'))->modify('-' . $daysAgo . ' days');
            $dateKey = $date->format('Y-m-d');
            $listeningPulse[] = [
                'date' => $dateKey,
                'label' => $date->format('D'),
                'listens' => $dailyListenMap[$dateKey] ?? 0,
            ];
        }
        $currentWeekListens = (int) $this->db->query(
            'SELECT COUNT(*) FROM listen_history WHERE listened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        )->fetchColumn();
        $previousWeekListens = (int) $this->db->query(
            'SELECT COUNT(*) FROM listen_history
             WHERE listened_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
               AND listened_at < DATE_SUB(NOW(), INTERVAL 7 DAY)'
        )->fetchColumn();
        $listenDeltaPercent = $previousWeekListens > 0
            ? (int) round((($currentWeekListens - $previousWeekListens) / $previousWeekListens) * 100)
            : ($currentWeekListens > 0 ? 100 : 0);
        $trendingSong = $this->db->query(
            'SELECT s.id, s.title, s.artist, s.cover_path, s.play_count, COUNT(lh.id) AS weekly_listens
             FROM songs s
             LEFT JOIN listen_history lh ON s.id = lh.song_id
               AND lh.listened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY s.id
             ORDER BY weekly_listens DESC, s.play_count DESC
             LIMIT 1'
        )->fetch();

        $this->view('admin/dashboard', [
            'title'                => 'Admin Dashboard',
            'totalUsers'           => $totalUsers,
            'totalSongs'           => $totalSongs,
            'totalPlaylists'       => $totalPlaylists,
            'totalListens'         => $totalListens,
            'totalAlbums'          => $totalAlbums,
            'maintenance'          => $maintenance,
            'songsNeedAttention'   => $songsNeedAttention,
            'bannedUsers'          => $bannedUsers,
            'logCount'             => $logCount,
            'mostPlayed'           => $mostPlayed,
            'topUsers'             => $topUsers,
            'mostPlayedSongs'      => $mostPlayedSongs,
            'recentUsers'          => $recentUsers,
            'recentSongs'          => $recentSongs,
            'weeklyTop'            => $weeklyTop,
            'recentPlayedSystem'   => $recentPlayedSystem,
            'monthlyRegistrations' => $monthlyRegistrations,
            'listeningPulse'       => $listeningPulse,
            'currentWeekListens'   => $currentWeekListens,
            'previousWeekListens'  => $previousWeekListens,
            'listenDeltaPercent'   => $listenDeltaPercent,
            'trendingSong'         => $trendingSong,
            'username'             => $_SESSION['username'] ?? '',
        ]);
    }

    public function songs(): void
    {
        $albumModel = new Album($this->db);
        $limit = 20;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $allowedStatuses = ['missing_info', 'missing_cover', 'unassigned_album', 'complete'];
        $allowedViews = ['table', 'compact'];
        $allowedSorts = ['newest', 'title', 'plays'];
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'mood' => trim($_GET['mood'] ?? ''),
            'genre' => trim($_GET['genre'] ?? ''),
            'album' => max(0, (int) ($_GET['album'] ?? 0)),
            'status' => in_array($_GET['status'] ?? '', $allowedStatuses, true) ? $_GET['status'] : '',
            'sort' => in_array($_GET['sort'] ?? '', $allowedSorts, true) ? $_GET['sort'] : 'newest',
            'view' => in_array($_GET['view'] ?? '', $allowedViews, true) ? $_GET['view'] : 'table',
        ];

        $conditions = [];
        $params = [];
        if ($filters['q'] !== '') {
            $conditions[] = '(s.title LIKE :query_title OR s.artist LIKE :query_artist)';
            $params['query_title'] = '%' . $filters['q'] . '%';
            $params['query_artist'] = '%' . $filters['q'] . '%';
        }
        if ($filters['mood'] !== '') {
            $conditions[] = 's.mood = :mood';
            $params['mood'] = $filters['mood'];
        }
        if ($filters['genre'] !== '') {
            $conditions[] = 's.genre = :genre';
            $params['genre'] = $filters['genre'];
        }
        if ($filters['album'] > 0) {
            $conditions[] = 's.album_id = :album_id';
            $params['album_id'] = $filters['album'];
        }
        if ($filters['status'] === 'missing_info') {
            $conditions[] = "(COALESCE(TRIM(s.title), '') = '' OR COALESCE(TRIM(s.artist), '') = '' OR s.album_id IS NULL OR COALESCE(s.cover_path, '') = '')";
        } elseif ($filters['status'] === 'missing_cover') {
            $conditions[] = "COALESCE(s.cover_path, '') = ''";
        } elseif ($filters['status'] === 'unassigned_album') {
            $conditions[] = 's.album_id IS NULL';
        } elseif ($filters['status'] === 'complete') {
            $conditions[] = "COALESCE(TRIM(s.title), '') != '' AND COALESCE(TRIM(s.artist), '') != '' AND s.album_id IS NOT NULL AND COALESCE(s.cover_path, '') != ''";
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $orderBy = match ($filters['sort']) {
            'title' => 's.title ASC, s.artist ASC',
            'plays' => 's.play_count DESC, s.created_at DESC',
            default => 's.created_at DESC',
        };

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM songs s' . $where);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();
        $totalPages = (int) ceil($total / $limit);
        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $limit;
        }

        $songsStmt = $this->db->prepare(
            'SELECT s.*, COALESCE(u.username, \'N/A\') AS uploader, a.title AS album_name
             FROM songs s
             LEFT JOIN users u ON s.uploaded_by = u.id
             LEFT JOIN albums a ON s.album_id = a.id' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $songsStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $songsStmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $songsStmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $songsStmt->execute();

        $moods = $this->db->query("SELECT DISTINCT mood FROM songs WHERE COALESCE(mood, '') != '' ORDER BY mood")->fetchAll(PDO::FETCH_COLUMN);
        $genres = $this->db->query("SELECT DISTINCT genre FROM songs WHERE COALESCE(genre, '') != '' ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);
        $activeFilterCount = count(array_filter([
            $filters['q'], $filters['mood'], $filters['genre'], $filters['album'], $filters['status'],
        ]));

        $this->view('admin/songs', [
            'title'      => 'Manage Songs',
            'songs'      => $songsStmt->fetchAll(),
            'albums'     => $albumModel->findAll(),
            'moods'      => $moods,
            'genres'     => $genres,
            'filters'    => $filters,
            'activeFilterCount' => $activeFilterCount,
            'totalSongs' => $total,
            'username'   => $_SESSION['username'] ?? '',
            'page'       => $page,
            'totalPages' => $totalPages,
        ]);
    }

    public function deleteSong(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['id'] ?? 0);

        if ($songId > 0) {
            $songModel = new Song($this->db);
            $song = $songModel->findById($songId);
            if ($song && $songModel->deleteById($songId, $song['cover_path'])) {
                $this->removeMediaFile(UPLOAD_PATH, $song['file_path']);
                $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $song['cover_path'] ?? null);
                Flash::success('Song deleted successfully.');
            }
        }

        $this->redirect('/admin/songs');
    }

    public function batchDeleteSongs(): void
    {
        $this->validateCsrf();
        $ids = $_POST['ids'] ?? '';

        $songModel = new Song($this->db);
        $idArr = array_filter(array_map('intval', explode(',', $ids)));

        if (empty($idArr)) {
            Flash::error('No songs selected.');
            $this->redirect('/admin/songs');
        }

        $deleted = 0;
        foreach ($idArr as $id) {
            $song = $songModel->findById($id);
            if ($song && $songModel->deleteById($id, $song['cover_path'])) {
                $this->removeMediaFile(UPLOAD_PATH, $song['file_path']);
                $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $song['cover_path'] ?? null);
                $deleted++;
            }
        }

        Flash::success("$deleted song(s) deleted successfully.");
        $this->redirect('/admin/songs');
    }

    public function batchEditSongs(): void
    {
        $this->validateCsrf();
        $ids   = $_POST['ids'] ?? '';
        $mood  = trim($_POST['mood'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $albumId = $_POST['album_id'] ?? '';

        $idArr = array_filter(array_map('intval', explode(',', $ids)));
        if (empty($idArr)) {
            Flash::error('No songs selected.');
            $this->redirect('/admin/songs');
        }

        $placeholders = implode(',', array_fill(0, count($idArr), '?'));

        $sets = [];
        $params = [];
        if ($mood !== '') {
            $sets[] = 'mood = ?';
            $params[] = $mood;
        }
        if ($genre !== '') {
            $sets[] = 'genre = ?';
            $params[] = $genre;
        }
        if ($albumId !== '') {
            $sets[] = 'album_id = ?';
            $params[] = (int) $albumId;
        }

        if (empty($sets)) {
            Flash::error('No fields to update.');
            $this->redirect('/admin/songs');
        }

        $sql = 'UPDATE songs SET ' . implode(', ', $sets) . ' WHERE id IN (' . $placeholders . ')';
        $params = array_merge($params, $idArr);
        $this->db->prepare($sql)->execute($params);

        Flash::success(count($idArr) . ' song(s) updated.');
        $this->redirect('/admin/songs');
    }

    public function editSongForm(): void
    {
        $songId = (int) ($_GET['id'] ?? 0);
        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song) {
            Flash::error('Song not found.');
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
        $title  = trim($_POST['title'] ?? '');
        $artist = trim($_POST['artist'] ?? '');

        if ($songId <= 0 || $title === '' || $artist === '') {
            $this->fail('Song ID, title, and artist are required.');
        }

        $songModel = new Song($this->db);
        $song = $songModel->findById($songId);

        if (!$song) $this->fail('Song not found.');
        $coverPath = $song['cover_path'] ?? null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $uploaded = $this->handleCoverUpload($cover);
            if ($uploaded !== false) {
                $coverPath = $uploaded;
            }
        }

        $this->replaceMediaFile(__DIR__ . '/../../public/uploads/covers/', $song['cover_path'], $coverPath, fn () => $songModel->update($songId, [
            'title'      => $title,
            'artist'     => $artist,
            'mood'       => trim($_POST['mood'] ?? ''),
            'genre'      => trim($_POST['genre'] ?? ''),
            'album_id'   => $_POST['album_id'] ?? '',
            'cover_path' => $coverPath,
            'lyrics'     => $_POST['lyrics'] ?? '',
        ], $song['cover_path'], $coverPath !== $song['cover_path']));
        Flash::success('Song updated successfully.');
        $this->redirect('/admin/songs');
    }

    public function users(): void
    {
        $keyword = trim($_GET['q'] ?? '');
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $limit   = 20;
        $offset  = ($page - 1) * $limit;

        if ($keyword !== '') {
            $countStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM users WHERE username LIKE :kw1 OR email LIKE :kw2'
            );
            $like = '%' . $keyword . '%';
            $countStmt->bindValue('kw1', $like, PDO::PARAM_STR);
            $countStmt->bindValue('kw2', $like, PDO::PARAM_STR);
            $countStmt->execute();
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                'SELECT id, username, email, role, is_banned, created_at
                 FROM users
                 WHERE username LIKE :kw1 OR email LIKE :kw2
                 ORDER BY created_at DESC
                 LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue('kw1', $like, PDO::PARAM_STR);
            $stmt->bindValue('kw2', $like, PDO::PARAM_STR);
            $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue('off', $offset, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $total = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();

            $stmt = $this->db->prepare(
                'SELECT id, username, email, role, is_banned, created_at
                 FROM users ORDER BY created_at DESC LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue('off', $offset, PDO::PARAM_INT);
            $stmt->execute();
        }
        $users = $stmt->fetchAll();
        $totalPages = (int) ceil($total / $limit);

        $this->view('admin/users', [
            'title'      => 'Manage Users',
            'users'      => $users,
            'keyword'    => $keyword,
            'page'       => $page,
            'totalPages' => $totalPages,
            'username'   => $_SESSION['username'] ?? '',
        ]);
    }

    public function toggleRole(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || $userId === $currentUserId) {
            Flash::error('You cannot change your own role.');
            $this->redirect('/admin/users');
        }

        $userModel = new User($this->db);
        $this->db->beginTransaction();
        try {
            $activeAdmins = $userModel->countActiveAdminsForUpdate();
            $user = $userModel->findById($userId);
            if (!$user) {
                throw new RuntimeException('User not found.');
            }
            if ($user['role'] === 'admin' && empty($user['is_banned']) && !empty($user['email_verified']) && $activeAdmins <= 1) {
                throw new DomainException('The last active administrator cannot be demoted.');
            }
            $userModel->toggleRole($userId);
            $this->db->commit();
            ErrorHandler::log('AUDIT', 'Admin ' . $currentUserId . ' changed role for user ' . $userId);
            Flash::success('Role updated successfully.');
        } catch (DomainException|RuntimeException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::error($e->getMessage());
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            ErrorHandler::log('ADMIN', 'Role update failed: ' . $e->getMessage());
            Flash::error('Could not update this role.');
        }

        $this->redirect('/admin/users');
    }

    public function deleteUser(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || $userId === $currentUserId) {
            Flash::error('You cannot delete your own account here.');
            $this->redirect('/admin/users');
        }

        $userModel = new User($this->db);
        try {
            $media = $userModel->deleteById($userId);
            $this->removeAccountMedia($media);
            ErrorHandler::log('AUDIT', 'Admin ' . $currentUserId . ' deleted user ' . $userId);
            Flash::success('User deleted successfully.');
        } catch (DomainException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::error($e->getMessage());
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            ErrorHandler::log('ADMIN', 'User deletion failed: ' . $e->getMessage());
            Flash::error('Could not delete this user.');
        }

        $this->redirect('/admin/users');
    }

    public function toggleBan(): void
    {
        $this->validateCsrf();
        $userId = (int) ($_POST['id'] ?? 0);
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || $userId === $currentUserId) {
            Flash::error('You cannot suspend your own account.');
            $this->redirect('/admin/users');
        }

        $userModel = new User($this->db);
        $this->db->beginTransaction();
        try {
            $activeAdmins = $userModel->countActiveAdminsForUpdate();
            $user = $userModel->findById($userId);
            if ($user) {
                $willBan = empty($user['is_banned']);
                if ($willBan && $user['role'] === 'admin' && !empty($user['email_verified']) && $activeAdmins <= 1) {
                    throw new DomainException('The last active administrator cannot be suspended.');
                }
                $userModel->setBanned($userId, $willBan);
                $this->db->commit();
                ErrorHandler::log('AUDIT', 'Admin ' . $currentUserId . ($willBan ? ' suspended user ' : ' restored user ') . $userId);
                Flash::success(empty($user['is_banned'])
                    ? 'User suspended.'
                    : 'User unsuspended.');
            } else {
                throw new RuntimeException('User not found.');
            }
        } catch (DomainException|RuntimeException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::error($e->getMessage());
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            ErrorHandler::log('ADMIN', 'User suspension failed: ' . $e->getMessage());
            Flash::error('Could not update this account.');
        }

        $this->redirect('/admin/users');
    }

    public function editUserForm(): void
    {
        $userId = (int) ($_GET['id'] ?? 0);
        if ($userId <= 0) { $this->redirect('/admin/users'); }

        $userModel = new User($this->db);
        $user = $userModel->findById($userId);
        if (!$user) {
            Flash::error('User not found.');
            $this->redirect('/admin/users');
        }

        $this->view('admin/edit_user', [
            'title'    => 'Edit User',
            'user'     => $user,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function editUser(): void
    {
        $this->validateCsrf();
        $userId  = (int) ($_POST['id'] ?? 0);
        $email   = trim($_POST['email'] ?? '');
        $newPass = $_POST['password'] ?? '';

        if ($userId <= 0) { $this->redirect('/admin/users'); }

        $userModel = new User($this->db);
        $user = $userModel->findById($userId);
        if (!$user) {
            Flash::error('User not found.');
            $this->redirect('/admin/users');
        }

        $emailChanged = $email !== '' && strcasecmp($email, $user['email']) !== 0;
        if ($emailChanged) {
            $err = Validator::email($email);
            if ($err !== null) { $this->fail($err); }
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
            $stmt->execute(['email' => $email, 'id' => $userId]);
            if ($stmt->fetch()) {
                Flash::error('Email already in use.');
                $this->redirect('/admin/users/edit?id=' . $userId);
            }
        }

        if ($newPass !== '') {
            $err = Validator::password($newPass);
            if ($err !== null) { $this->fail($err); }
        }

        $verification = $emailChanged ? bin2hex(random_bytes(32)) : null;
        $this->db->beginTransaction();
        try {
            $activeAdmins = $emailChanged ? $userModel->countActiveAdminsForUpdate() : null;
            $stmt = $this->db->prepare('SELECT email, role, is_banned, email_verified FROM users WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $userId]);
            $lockedUser = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedUser || $lockedUser['email'] !== $user['email']) {
                throw new DomainException('The account changed. Please try again.');
            }
            if ($emailChanged && $activeAdmins <= 1 && $lockedUser['role'] === 'admin'
                && empty($lockedUser['is_banned']) && !empty($lockedUser['email_verified'])) {
                throw new DomainException('Verify another administrator before changing this email.');
            }
            if ($emailChanged || $newPass !== '') {
                $this->db->prepare('DELETE FROM password_resets WHERE email = :email')->execute(['email' => $user['email']]);
            }
            if ($emailChanged) {
                $this->db->prepare('UPDATE users SET email = :email, email_verified = 0,
                    verification_token = NULL, verification_expires_at = NULL,
                    remember_token = NULL, session_version = session_version + 1 WHERE id = :id')
                    ->execute(['email' => $email, 'id' => $userId]);
                if (!$userModel->setVerificationToken($userId, $verification, $email)) {
                    throw new RuntimeException('Could not prepare email verification.');
                }
            }
            if ($newPass !== '') {
                $userModel->updatePasswordAndRevokeSessions($userId, password_hash($newPass, PASSWORD_DEFAULT));
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Flash::error($e instanceof DomainException ? $e->getMessage() : 'Could not update this user.');
            $this->redirect('/admin/users');
        }
        if ($verification !== null) {
            require_once __DIR__ . '/../../core/Mailer.php';
            if (!Mailer::sendVerificationEmail($email, $verification)) {
                Flash::error('Email updated, but verification could not be sent. Use resend verification.');
                $this->redirect('/admin/users');
            }
        }

        Flash::success('User updated successfully.');
        $this->redirect('/admin/users');
    }

    public function userDetail(): void
    {
        $userId = (int) ($_GET['id'] ?? 0);
        if ($userId <= 0) { $this->redirect('/admin/users'); }

        $userModel = new User($this->db);
        $user = $userModel->findById($userId);
        if (!$user) {
            Flash::error('User not found.');
            $this->redirect('/admin/users');
        }

        $songModel = new Song($this->db);
        $uploadedSongs = $songModel->findByUserId($userId);

        $stmt = $this->db->prepare('SELECT id, name FROM playlists WHERE user_id = :uid ORDER BY name');
        $stmt->execute(['uid' => $userId]);
        $playlists = $stmt->fetchAll();

        $stmt = $this->db->prepare(
            'SELECT s.id, s.title, s.artist, s.play_count, lh.listened_at
             FROM listen_history lh JOIN songs s ON lh.song_id = s.id
             WHERE lh.user_id = :uid ORDER BY lh.listened_at DESC LIMIT 50'
        );
        $stmt->execute(['uid' => $userId]);
        $history = $stmt->fetchAll();

        $stmt = $this->db->prepare(
            'SELECT s.id, s.title, s.artist
             FROM favorites f JOIN songs s ON f.song_id = s.id
             WHERE f.user_id = :uid ORDER BY f.created_at DESC'
        );
        $stmt->execute(['uid' => $userId]);
        $favorites = $stmt->fetchAll();

        $this->view('admin/user_detail', [
            'title'         => 'User Details',
            'user'          => $user,
            'uploadedSongs' => $uploadedSongs,
            'playlists'     => $playlists,
            'history'       => $history,
            'favorites'     => $favorites,
            'username'      => $_SESSION['username'] ?? '',
        ]);
    }

    public function albums(): void
    {
        $albumModel = new Album($this->db);

        $this->view('admin/albums', [
            'title'    => 'Manage Albums',
            'albums'   => $albumModel->findAll(),
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function createAlbumForm(): void
    {
        $this->view('admin/edit_album', [
            'title'    => 'Create Album',
            'album'    => null,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function createAlbum(): void
    {
        $this->validateCsrf();

        $title  = trim($_POST['title'] ?? '');
        $artist = trim($_POST['artist'] ?? '');

        if ($title === '' || $artist === '') {
            Flash::error('Title and artist are required.');
            $this->redirect('/admin/albums/create');
        }

        $coverPath = null;
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $coverPath = $this->handleCoverUpload($cover);
            if ($coverPath === false) return;
        }

        $albumModel = new Album($this->db);
        $this->replaceMediaFile(__DIR__ . '/../../public/uploads/covers/', null, $coverPath, fn () => $albumModel->create([
            'title'      => $title,
            'artist'     => $artist,
            'cover_path' => $coverPath,
            'year'       => $_POST['year'] ?? '',
            'genre'      => $_POST['genre'] ?? '',
        ]));

        Flash::success('Album created successfully.');
        $this->redirect('/admin/albums');
    }

    public function editAlbumForm(): void
    {
        $albumId = (int) ($_GET['id'] ?? 0);
        $albumModel = new Album($this->db);
        $album = $albumModel->findById($albumId);

        if (!$album) {
            Flash::error('Album not found.');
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
            Flash::error('Album not found.');
            $this->redirect('/admin/albums');
        }

        $coverPath = $album['cover_path'];
        $cover = $_FILES['cover'] ?? null;
        if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
            $uploaded = $this->handleCoverUpload($cover);
            if ($uploaded === false) return;
            $coverPath = $uploaded;
        }

        $this->replaceMediaFile(__DIR__ . '/../../public/uploads/covers/', $album['cover_path'], $coverPath, fn () => $albumModel->update($albumId, [
            'title'      => $_POST['title'] ?? '',
            'artist'     => $_POST['artist'] ?? '',
            'cover_path' => $coverPath,
            'year'       => $_POST['year'] ?? '',
            'genre'      => $_POST['genre'] ?? '',
        ], $album['cover_path'], $coverPath !== $album['cover_path']));

        Flash::success('Album updated successfully.');
        $this->redirect('/admin/albums');
    }

    public function deleteAlbum(): void
    {
        $this->validateCsrf();
        $albumId = (int) ($_POST['id'] ?? 0);

        if ($albumId > 0) {
            $albumModel = new Album($this->db);
            $album = $albumModel->findById($albumId);
            if ($album && $albumModel->deleteById($albumId, $album['cover_path'])) {
                $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $album['cover_path']);
                Flash::success('Album deleted successfully.');
            }
        }

        $this->redirect('/admin/albums');
    }

    public function batchDeleteAlbums(): void
    {
        $this->validateCsrf();
        $ids = $_POST['ids'] ?? '';

        $albumModel = new Album($this->db);
        $idArr = array_filter(array_map('intval', explode(',', $ids)));

        if (empty($idArr)) {
            Flash::error('No albums selected.');
            $this->redirect('/admin/albums');
        }

        $deleted = 0;
        foreach ($idArr as $id) {
            $album = $albumModel->findById($id);
            if ($album && $albumModel->deleteById($id, $album['cover_path'])) {
                $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $album['cover_path']);
                $deleted++;
            }
        }

        Flash::success("$deleted album(s) deleted.");
        $this->redirect('/admin/albums');
    }

    public function removeSongFromAlbum(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['song_id'] ?? 0);
        $albumId = (int) ($_POST['album_id'] ?? 0);

        if ($songId <= 0 || $albumId <= 0) {
            $this->redirect('/albums');
        }

        $this->db->prepare('UPDATE songs SET album_id = NULL WHERE id = :sid AND album_id = :aid')
                 ->execute(['sid' => $songId, 'aid' => $albumId]);

        Flash::success('Song removed from album.');
        $this->redirect('/albums?id=' . $albumId);
    }

    public function removeAlbumCover(): void
    {
        $this->validateCsrf();
        $albumId = (int) ($_POST['id'] ?? 0);

        if ($albumId <= 0) {
            $this->redirect('/admin/albums');
        }

        $albumModel = new Album($this->db);
        $album = $albumModel->findById($albumId);

        if ($album && $album['cover_path']) {
            $this->replaceMediaFile(__DIR__ . '/../../public/uploads/covers/', $album['cover_path'], null,
                fn () => $albumModel->updateCover($albumId, null, $album['cover_path']));
        }

        Flash::success('Cover removed.');
        $this->redirect('/admin/albums/edit?id=' . $albumId);
    }

    private function handleCoverUpload(array $file): string|false
    {
        $allowed = array_filter(array_map('trim', explode(',', ALLOWED_IMAGE_MIMES)));
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!in_array($mime, $allowed, true) || !isset($extensions[$mime])) {
            Flash::error('Only JPEG, PNG, WebP, and GIF images are allowed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        if ($file['size'] > MAX_COVER_SIZE) {
            Flash::error('Cover image must be under 2MB.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        $coverDir = __DIR__ . '/../../public/uploads/covers/';
        if (!is_dir($coverDir)) {
            mkdir($coverDir, 0755, true);
        }

        $filename = 'cover_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];

        if (!move_uploaded_file($file['tmp_name'], $coverDir . $filename)) {
            Flash::error('Failed to upload cover.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin/albums');
            return false;
        }

        return $filename;
    }

    public function health(): void
    {
        $logDir = __DIR__ . '/../../storage/logs/';
        $songDir = UPLOAD_PATH;
        $coverDir = __DIR__ . '/../../public/uploads/covers/';

        $logSize = is_dir($logDir) ? self::dirSize($logDir) : 0;
        $songSize = is_dir($songDir) ? self::dirSize($songDir) : 0;
        $coverSize = is_dir($coverDir) ? self::dirSize($coverDir) : 0;
        $dbSize = 0;
        try {
            $stmt = $this->db->prepare("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size FROM information_schema.tables WHERE table_schema = :dbname");
            $stmt->execute(["dbname" => DB_NAME]);
            $row = $stmt->fetch();
            $dbSize = $row ? (float) $row['size'] : 0;
        } catch (PDOException $e) {}

        $logCount = is_dir($logDir) ? count(glob($logDir . '*.log')) : 0;
        $logFiles = is_dir($logDir) ? array_reverse(glob($logDir . '*.log')) : [];
        $recentLogs = [];
        foreach (array_slice($logFiles, 0, 5) as $lf) {
            $recentLogs[] = [
                'name' => basename($lf),
                'size' => filesize($lf),
                'modified' => date('Y-m-d H:i', filemtime($lf)),
            ];
        }

        $isIni = @ini_get('file_uploads');
        $maintenance = file_exists(__DIR__ . '/../../storage/.maintenance');

        $this->view('admin/health', [
            'title'       => 'System Health',
            'phpVersion'  => PHP_VERSION,
            'server'      => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
            'dbSize'      => $dbSize,
            'songSize'    => $songSize,
            'coverSize'   => $coverSize,
            'logSize'     => $logSize,
            'logCount'    => $logCount,
            'recentLogs'  => $recentLogs,
            'uploadMax'   => ini_get('upload_max_filesize'),
            'postMax'     => ini_get('post_max_size'),
            'memoryLimit' => ini_get('memory_limit'),
            'fileUploads' => $isIni,
            'maintenance' => $maintenance,
            'username'    => $_SESSION['username'] ?? '',
        ]);
    }

    public function logs(): void
    {
        $logDir = __DIR__ . '/../../storage/logs/';
        $date = $_GET['date'] ?? date('Y-m-d');
        $level = $_GET['level'] ?? '';

        $file = $logDir . 'error-' . $date . '.log';
        $entries = [];

        if (file_exists($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                preg_match('/^\[(.*?)\]\s+\[(.*?)\]\s+(.*)/', $line, $m);
                $entryLevel = $m[2] ?? 'INFO';
                if ($level !== '' && $entryLevel !== $level) continue;
                $entries[] = [
                    'timestamp' => $m[1] ?? '',
                    'level'     => $entryLevel,
                    'message'   => $m[3] ?? $line,
                ];
            }
            $entries = array_reverse($entries);
        }

        $this->view('admin/logs', [
            'title'   => 'Error Logs',
            'entries' => $entries,
            'date'    => $date,
            'level'   => $level,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function clearLogs(): void
    {
        $this->validateCsrf();
        $logDir = __DIR__ . '/../../storage/logs/';
        $date = $_POST['date'] ?? '';
        if ($date !== '') {
            $file = $logDir . 'error-' . $date . '.log';
            if (file_exists($file)) unlink($file);
            Flash::success("Log cleared for $date.");
        } else {
            array_map('unlink', glob($logDir . '*.log'));
            Flash::success('All logs cleared.');
        }
        $this->redirect('/admin/logs');
    }

    public function uploads(): void
    {
        $songDir = UPLOAD_PATH;
        $files = [];

        if (is_dir($songDir)) {
            $iterator = new DirectoryIterator($songDir);
            foreach ($iterator as $f) {
                if ($f->isFile()) {
                    $files[] = [
                        'name'     => $f->getFilename(),
                        'size'     => $f->getSize(),
                        'modified' => date('Y-m-d H:i', $f->getMTime()),
                    ];
                }
            }
            usort($files, fn($a, $b) => $b['modified'] <=> $a['modified']);
        }

        $totalSize = array_sum(array_column($files, 'size'));

        $this->view('admin/uploads', [
            'title'     => 'Manage Uploads',
            'files'     => $files,
            'totalSize' => $totalSize,
            'username'  => $_SESSION['username'] ?? '',
        ]);
    }

    public function deleteUpload(): void
    {
        $this->validateCsrf();
        $name = basename($_POST['file'] ?? '');
        if ($name === '') $this->redirect('/admin/uploads');

        $file = UPLOAD_PATH . $name;
        if (is_file($file)) {
            $this->db->beginTransaction();
            try {
                $records = $this->db->prepare('SELECT cover_path FROM songs WHERE file_path = :fp FOR UPDATE');
                $records->execute(['fp' => $name]);
                $covers = $records->fetchAll(PDO::FETCH_COLUMN);
                $this->db->prepare('DELETE FROM songs WHERE file_path = :fp')->execute(['fp' => $name]);
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                throw $e;
            }
            $this->removeMediaFile(UPLOAD_PATH, $name);
            foreach (array_unique($covers) as $cover) {
                $this->removeMediaFile(__DIR__ . '/../../public/uploads/covers/', $cover);
            }
            if (is_file($file)) Flash::error('The record was deleted, but the audio file still needs cleanup.');
            else Flash::success('File deleted.');
        }
        $this->redirect('/admin/uploads');
    }

    public function toggleMaintenance(): void
    {
        $this->validateCsrf();
        $file = __DIR__ . '/../../storage/.maintenance';
        if (file_exists($file)) {
            unlink($file);
            Flash::success('Maintenance mode disabled.');
        } else {
            file_put_contents($file, date('Y-m-d H:i:s'));
            Flash::success('Maintenance mode enabled.');
        }
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin');
    }

    private static function dirSize(string $dir): float
    {
        $size = 0;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
            $size += $f->getSize();
        }
        return round($size / 1048576, 2);
    }
}
