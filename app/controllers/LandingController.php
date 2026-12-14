<?php

require_once __DIR__ . '/../../core/Controller.php';

class LandingController extends Controller
{
    public function index(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->redirect('/home');
        }

        $songs = [];
        $albums = [];
        $heroCovers = [];

        try {
            $songs = $this->db->query(
                'SELECT id, title, artist, cover_path, duration, play_count
                 FROM songs
                 ORDER BY play_count DESC, created_at DESC
                 LIMIT 6'
            )->fetchAll(PDO::FETCH_ASSOC);

            $albums = $this->db->query(
                'SELECT id, title, artist, cover_path, year, genre
                 FROM albums
                 ORDER BY created_at DESC
                 LIMIT 6'
            )->fetchAll(PDO::FETCH_ASSOC);

            $heroCovers = $this->db->query(
                "SELECT title, artist, cover_path
                 FROM songs
                 WHERE cover_path IS NOT NULL AND cover_path <> ''
                 ORDER BY created_at DESC
                 LIMIT 3"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('Landing content query failed: ' . $e->getMessage());
        }

        $this->view('landing/index', [
            'songs' => $songs,
            'albums' => $albums,
            'heroCovers' => $heroCovers,
        ]);
    }
}
