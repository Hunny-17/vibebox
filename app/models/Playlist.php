<?php

require_once __DIR__ . '/../../core/Model.php';

class Playlist extends Model
{
    public function findByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, COUNT(ps.song_id) AS song_count
             FROM playlists p
             LEFT JOIN playlist_songs ps ON p.id = ps.playlist_id
             WHERE p.user_id = :user_id
             GROUP BY p.id
             ORDER BY p.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM playlists WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        $playlist = $stmt->fetch();

        return $playlist ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO playlists (user_id, name, created_at)
             VALUES (:user_id, :name, NOW())'
        );

        $stmt->execute([
            'user_id' => $data['user_id'],
            'name'    => $data['name'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getSongs(int $playlistId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*
             FROM songs s
             JOIN playlist_songs ps ON s.id = ps.song_id
             WHERE ps.playlist_id = :playlist_id
             ORDER BY ps.added_at ASC'
        );
        $stmt->execute(['playlist_id' => $playlistId]);

        return $stmt->fetchAll();
    }

    public function addSong(int $playlistId, int $songId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO playlist_songs (playlist_id, song_id, added_at)
             VALUES (:playlist_id, :song_id, NOW())'
        );

        return $stmt->execute([
            'playlist_id' => $playlistId,
            'song_id'     => $songId,
        ]);
    }

    public function rename(int $id, int $userId, string $name): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE playlists SET name = :name WHERE id = :id AND user_id = :user_id'
        );

        return $stmt->execute(['name' => $name, 'id' => $id, 'user_id' => $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $this->db->prepare('DELETE FROM playlist_songs WHERE playlist_id = :pid')
                 ->execute(['pid' => $id]);

        $stmt = $this->db->prepare(
            'DELETE FROM playlists WHERE id = :id AND user_id = :user_id'
        );

        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
