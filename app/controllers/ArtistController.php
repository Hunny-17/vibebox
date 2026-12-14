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
            'title' => 'Artists',
            'artists' => $artists,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function detail(): void
    {
        $artistName = is_string($_GET['name'] ?? null) ? trim($_GET['name']) : '';
        if ($artistName === '' || mb_strlen($artistName, 'UTF-8') > MAX_ARTIST_LENGTH) {
            $this->redirect('/artists');
        }

        $songsStmt = $this->db->prepare(
            'SELECT s.*, a.title AS album_name
             FROM songs s
             LEFT JOIN albums a ON a.id = s.album_id
             WHERE s.artist = :artist
             ORDER BY s.play_count DESC, s.created_at DESC'
        );
        $songsStmt->execute(['artist' => $artistName]);
        $songs = $songsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($songs)) {
            $this->redirect('/artists');
        }

        $favoriteStmt = $this->db->prepare('SELECT song_id FROM favorites WHERE user_id = :user_id');
        $favoriteStmt->execute(['user_id' => $this->currentUserId()]);
        $favorites = array_fill_keys(array_map('intval', $favoriteStmt->fetchAll(PDO::FETCH_COLUMN)), true);

        $albumNames = [];
        $totalDuration = 0;
        $totalPlays = 0;
        foreach ($songs as $song) {
            if (!empty($song['album_name'])) {
                $albumNames[$song['album_name']] = true;
            }
            $totalDuration += (int) ($song['duration'] ?? 0);
            $totalPlays += (int) ($song['play_count'] ?? 0);
        }

        require_once __DIR__.'/../models/DiscoveryCatalog.php';
        $relatedArtists = (new DiscoveryCatalog($this->db))->relatedArtists($artistName);
        $this->view('artists/view', [
            'title' => $artistName,
            'artistName' => $artistName,
            'songs' => $songs,
            'relatedArtists' => $relatedArtists,
            'favorites' => $favorites,
            'albumCount' => count($albumNames),
            'totalDuration' => $totalDuration,
            'totalPlays' => $totalPlays,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }
}
