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

        $this->view('profile/index', [
            'title'         => 'Profile',
            'user'          => $user,
            'uploadedSongs' => $uploadedSongs,
            'username'      => $_SESSION['username'] ?? '',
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

        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute([
            'password' => password_hash($new, PASSWORD_DEFAULT),
            'id'       => $userId,
        ]);

        $userModel->bumpSessionVersion($userId);
        Middleware::destroySession();
        Flash::success('Password changed successfully. Please login again.');
        $this->redirect('/login');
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

        $this->db->prepare('DELETE FROM favorites WHERE user_id = :uid')->execute(['uid' => $userId]);
        $this->db->prepare('DELETE FROM listen_history WHERE user_id = :uid')->execute(['uid' => $userId]);
        $stmt = $this->db->prepare('SELECT id FROM playlists WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $pids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pids as $pid) {
            $this->db->prepare('DELETE FROM playlist_songs WHERE playlist_id = :pid')->execute(['pid' => $pid]);
        }
        $this->db->prepare('DELETE FROM playlists WHERE user_id = :uid')->execute(['uid' => $userId]);
        $this->db->prepare('DELETE FROM password_resets WHERE email = (SELECT email FROM users WHERE id = :uid)')
                 ->execute(['uid' => $userId]);

        $userModel->deleteById($userId);

        Middleware::destroySession();
        $this->redirect('/login');
    }
}
