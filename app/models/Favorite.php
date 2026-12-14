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
            'INSERT INTO favorites (user_id, song_id, created_at) VALUES (:user_id, :song_id, NOW())'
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

    public function findPaginated(int $userId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
             'SELECT s.*, COALESCE(u.username, \'N/A\') AS uploader
              FROM favorites f
              JOIN songs s ON f.song_id = s.id
              LEFT JOIN users u ON s.uploaded_by = u.id
              WHERE f.user_id = :user_id
              ORDER BY f.created_at DESC
              LIMIT :lim OFFSET :off'
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
