<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/Album.php';

class AlbumController extends Controller
{
    public function index(): void
    {
        $albumModel = new Album($this->db);
        $albums = $albumModel->findAll();

        $selectedId = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $selected = null;
        $songs = [];

        if ($selectedId) {
            $selected = $albumModel->findById($selectedId);
            if ($selected) {
                $songs = $albumModel->getSongs($selectedId);
            }
        }

        $userId = $this->currentUserId();
        $stmt = $this->db->prepare('SELECT song_id FROM favorites WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $favorites = array_flip(array_column($stmt->fetchAll(), 'song_id'));

        $this->view('albums/index', [
            'title'    => 'Albums',
            'albums'   => $albums,
            'selected' => $selected,
            'songs'    => $songs,
            'username' => $_SESSION['username'] ?? '',
            'favorites' => $favorites,
        ]);
    }
}
