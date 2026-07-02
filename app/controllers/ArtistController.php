<?php

require_once __DIR__ . '/../../core/Controller.php';

class ArtistController extends Controller
{
    public function index(): void
    {
        $stmt = $this->db->query(
            'SELECT artist, COUNT(*) AS song_count, SUM(play_count) AS total_plays
             FROM songs GROUP BY artist ORDER BY artist ASC'
        );
        $artists = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->view('artists/index', [
            'title'   => 'Artists',
            'artists' => $artists,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }
}
