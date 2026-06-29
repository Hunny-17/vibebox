<?php

require_once __DIR__ . '/../../core/Model.php';

class ListenHistory extends Model
{
    public function add(int $userId, int $songId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO listen_history (user_id, song_id, listened_at) VALUES (:uid, :sid, NOW())'
        );
        $stmt->execute(['uid' => $userId, 'sid' => $songId]);

        $this->db->prepare('UPDATE songs SET play_count = play_count + 1 WHERE id = :id')
                 ->execute(['id' => $songId]);

        return true;
    }

    public function getRecent(int $userId, int $limit = 30): array
    {
        $stmt = $this->db->prepare(
            'SELECT lh.id, lh.listened_at, s.id AS song_id, s.title, s.artist, s.file_path, s.mood, s.genre
             FROM listen_history lh
             JOIN songs s ON lh.song_id = s.id
             WHERE lh.user_id = :uid
             ORDER BY lh.listened_at DESC
             LIMIT :lim'
        );
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
