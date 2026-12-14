<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Middleware.php';
require_once __DIR__ . '/../../core/Validator.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Song.php';

class ProfileController extends Controller
{
    public function index(): void
    {
        $userModel = new User($this->db);
        $user      = $userModel->findById($this->currentUserId());

        $songModel = new Song($this->db);
        $uploadedSongs = $songModel->findByUserId($this->currentUserId());

        // User stats
        $userId = $this->currentUserId();
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM listen_history WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $totalListens = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT s.artist, COUNT(*) AS plays FROM listen_history lh
             JOIN songs s ON lh.song_id = s.id WHERE lh.user_id = :uid
             GROUP BY s.artist ORDER BY plays DESC LIMIT 5'
        );
        $stmt->execute(['uid' => $userId]);
        $topArtists = $stmt->fetchAll();

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $favCount = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM playlists WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $playlistCount = (int) $stmt->fetchColumn();

        $this->view('profile/index', [
            'title'          => 'Profile',
            'user'           => $user,
            'uploadedSongs'  => $uploadedSongs,
            'totalListens'   => $totalListens,
            'topArtists'     => $topArtists,
            'favCount'       => $favCount,
            'playlistCount'  => $playlistCount,
            'username'       => $_SESSION['username'] ?? '',
        ]);
    }

    public function changePassword(): void
    {
        $this->validateCsrf();
        $current    = $_POST['current_password'] ?? '';
        $new        = $_POST['new_password'] ?? '';
        $confirm    = $_POST['confirm_password'] ?? '';
        $userId     = $this->currentUserId();

        $userModel = new User($this->db);
        $user      = $userModel->findById($userId);

        if (!$user || !password_verify($current, $user['password'])) {
            Flash::error('Current password is incorrect.');
            $this->redirect('/profile');
        }

        if ($new !== $confirm) {
            Flash::error('New password and confirmation do not match.');
            $this->redirect('/profile');
        }

        $err = Validator::password($new);
        if ($err !== null) { $this->fail($err); }

        if (password_verify($new, $user['password'])) {
            Flash::error('New password must be different from your current password.');
            $this->redirect('/profile');
        }

        $userModel->updatePasswordAndRevokeSessions($userId, password_hash($new, PASSWORD_DEFAULT));
        Middleware::destroySession();
        $this->redirect('/login?password_changed=1');
    }

    public function changeUsername(): void
    {
        $this->validateCsrf();
        $username = trim($_POST['username'] ?? '');
        $userId   = $this->currentUserId();

        $err = Validator::username($username);
        if ($err !== null) { $this->fail($err); }

        $userModel = new User($this->db);
        $existing  = $userModel->findByUsername($username);

        if ($existing && (int) $existing['id'] !== $userId) {
            Flash::error('Username is already taken.');
            $this->redirect('/profile');
        }

        $userModel->updateUsername($userId, $username);
        $_SESSION['username'] = $username;
        Flash::success('Username updated successfully.');
        $this->redirect('/profile');
    }

    public function logoutAll(): void
    {
        $this->validateCsrf();
        $userId = $this->currentUserId();
        $password = $_POST['password'] ?? '';
        $userModel = new User($this->db);
        $user = $userModel->findById($userId);

        if (!$user || !password_verify($password, $user['password'])) {
            Flash::error('Password is incorrect.');
            $this->redirect('/profile');
        }

        $userModel->revokeAllSessions($userId);
        Middleware::destroySession();
        $this->redirect('/login?sessions_revoked=1');
    }

    public function deleteAccount(): void
    {
        $this->validateCsrf();
        $userId   = $this->currentUserId();
        $password = $_POST['password'] ?? '';

        $userModel = new User($this->db);
        $user      = $userModel->findById($userId);

        if (!$user || !password_verify($password, $user['password'])) {
            $this->fail('Password is incorrect.');
        }

        try {
            $media = $userModel->deleteById($userId, $user['password']);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('/profile');
        } catch (PDOException $e) {
            ErrorHandler::log('ACCOUNT', 'Account deletion failed; no media removed.');
            Flash::error('Your account could not be deleted. Please try again.');
            $this->redirect('/profile');
        }

        Middleware::destroySession();
        $this->removeAccountMedia($media);
        $this->redirect('/login');
    }

    public function uploadAvatar(): void
    {
        $this->validateCsrf();
        $userId = $this->currentUserId();
        $file = $_FILES['avatar'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Flash::error('Please select an image.');
            $this->redirect('/profile');
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($extensions[$mime])) {
            Flash::error('Only JPEG, PNG, WebP, GIF allowed.');
            $this->redirect('/profile');
        }

        if ($file['size'] > 2097152) {
            Flash::error('Image must be under 2MB.');
            $this->redirect('/profile');
        }

        $dir = __DIR__ . '/../../public/uploads/avatars/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $filename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
            Flash::error('Avatar could not be saved. Please try again.');
            $this->redirect('/profile');
        }

        $userModel = new User($this->db);
        $user = $userModel->findById($userId);
        $old = $user['avatar'] ?? null;
        $this->replaceMediaFile($dir, $old, $filename, function () use ($filename, $userId, $old) {
            $stmt = $this->db->prepare('UPDATE users SET avatar = :av WHERE id = :id AND avatar <=> :old');
            $stmt->execute(['av' => $filename, 'id' => $userId, 'old' => $old]);
            return $stmt->rowCount() === 1;
        });

        Flash::success('Avatar updated!');
        $_SESSION['avatar'] = $filename;
        $this->redirect('/profile');
    }
}
