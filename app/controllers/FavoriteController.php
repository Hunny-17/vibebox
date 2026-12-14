<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Favorite.php';

class FavoriteController extends Controller
{
    public function index(): void
    {
        $favorite = new Favorite($this->db);
        $userId   = $this->currentUserId();
        $page     = max(1, (int)($_GET['page'] ?? 1));
        $limit    = 20;
        $offset   = ($page - 1) * $limit;
        $total    = $favorite->countByUser($userId);
        $totalPages = (int) ceil($total / $limit);

        $this->view('favorites/index', [
            'title'      => 'My Favorites',
            'songs'      => $favorite->findPaginated($userId, $limit, $offset),
            'page'       => $page,
            'totalPages' => $totalPages,
            'username'   => $_SESSION['username'] ?? '',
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

        // Quay lai trang truoc do (favorites, songs, albums...)
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/songs');
    }
}
