<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Favorite.php';

class FavoriteController extends Controller
{
    public function index(): void
    {
        $favorite = new Favorite($this->db);
        $userId   = $this->currentUserId();

        $this->view('favorites/index', [
            'title'    => 'My Favorites',
            'songs'    => $favorite->findByUserId($userId),
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function toggle(): void
    {
        $this->validateCsrf();
        $songId = (int) ($_POST['song_id'] ?? 0);
        $userId = $this->currentUserId();

        if ($songId <= 0 || !$userId) {
            $this->redirect('/songs');
        }

        $favorite = new Favorite($this->db);

        if ($favorite->exists($userId, $songId)) {
            $favorite->remove($userId, $songId);
        } else {
            $favorite->add($userId, $songId);
        }

        $this->redirect('/songs');
    }
}
