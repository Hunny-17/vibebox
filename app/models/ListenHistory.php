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

    public function addIfNotRecent(int $userId, int $songId, int $seconds): bool
    {
        $seconds = max(1, min(3600, $seconds));
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT id FROM listen_history
                 WHERE user_id = :uid AND song_id = :sid
                   AND listened_at >= DATE_SUB(NOW(), INTERVAL ' . $seconds . ' SECOND)
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue('sid', $songId, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->fetchColumn()) {
                if ($ownsTransaction) $this->db->commit();
                return false;
            }
            $this->add($userId, $songId);
            if ($ownsTransaction) $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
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

    public function getPaginated(int $userId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT lh.id, lh.listened_at, s.id AS song_id, s.title, s.artist, s.file_path, s.cover_path, s.duration, s.mood, s.genre
             FROM listen_history lh
             JOIN songs s ON lh.song_id = s.id
             WHERE lh.user_id = :uid
             ORDER BY lh.listened_at DESC
             LIMIT :lim OFFSET :off'
        );
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM listen_history WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function clearByUser(int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM listen_history WHERE user_id = :uid');
        return $stmt->execute(['uid' => $userId]);
    }

    public function removeByUser(int $userId, int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM listen_history WHERE user_id = :uid AND id = :id');
        $stmt->execute(['uid' => $userId, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }
}
