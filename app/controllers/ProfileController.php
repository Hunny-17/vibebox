<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Middleware.php';
require_once __DIR__ . '/../models/User.php';

class ProfileController extends Controller
{
    public function index(): void
    {
        $userModel = new User($this->db);
        $user      = $userModel->findById($this->currentUserId());

        $this->view('profile/index', [
            'title'    => 'Profile',
            'user'     => $user,
            'username' => $_SESSION['username'] ?? '',
            'success'  => $_SESSION['flash_success'] ?? null,
            'error'    => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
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
            $_SESSION['flash_error'] = 'Current password is incorrect.';
            $this->redirect('/profile');
        }

        if ($new !== $confirm || strlen($new) < 6) {
            $_SESSION['flash_error'] = 'New password must match confirmation and be at least 6 characters.';
            $this->redirect('/profile');
        }

        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute([
            'password' => password_hash($new, PASSWORD_DEFAULT),
            'id'       => $userId,
        ]);

        $userModel->bumpSessionVersion($userId);
        Middleware::destroySession();
        $_SESSION['flash_success'] = 'Password changed successfully. Please login again.';
        $this->redirect('/login');
    }

    public function changeUsername(): void
    {
        $this->validateCsrf();
        $username = trim($_POST['username'] ?? '');
        $userId   = $this->currentUserId();

        if ($username === '' || strlen($username) < 2) {
            $_SESSION['flash_error'] = 'Username must be at least 2 characters.';
            $this->redirect('/profile');
        }

        $userModel = new User($this->db);
        $existing  = $userModel->findByUsername($username);

        if ($existing && (int) $existing['id'] !== $userId) {
            $_SESSION['flash_error'] = 'Username is already taken.';
            $this->redirect('/profile');
        }

        $userModel->updateUsername($userId, $username);
        $_SESSION['username'] = $username;
        $_SESSION['flash_success'] = 'Username updated successfully.';
        $this->redirect('/profile');
    }

    public function deleteAccount(): void
    {
        $this->validateCsrf();
        $userId = $this->currentUserId();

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

        $userModel = new User($this->db);
        $userModel->deleteById($userId);

        session_destroy();
        $this->redirect('/login');
    }
}
