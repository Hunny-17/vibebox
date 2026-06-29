<?php

require_once __DIR__ . '/../../core/Model.php';

class Favorite extends Model
{
    public function exists(int $userId, int $songId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM favorites WHERE user_id = :user_id AND song_id = :song_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'song_id' => $songId]);

        return (bool) $stmt->fetch();
    }

    public function add(int $userId, int $songId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO favorites (user_id, song_id) VALUES (:user_id, :song_id)'
        );
        $stmt->execute(['user_id' => $userId, 'song_id' => $songId]);
    }

    public function remove(int $userId, int $songId): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM favorites WHERE user_id = :user_id AND song_id = :song_id'
        );
        $stmt->execute(['user_id' => $userId, 'song_id' => $songId]);
    }

    public function findByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
             'SELECT s.*, COALESCE(u.username, \'N/A\') AS uploader
              FROM favorites f
              JOIN songs s ON f.song_id = s.id
              LEFT JOIN users u ON s.uploaded_by = u.id
              WHERE f.user_id = :user_id
              ORDER BY f.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }
}
