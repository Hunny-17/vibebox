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
            'INSERT INTO playlists (user_id, name, cover_path, is_public, created_at)
             VALUES (:user_id, :name, :cover_path, :is_public, NOW())'
        );

        $stmt->execute([
            'user_id' => $data['user_id'],
            'name'    => $data['name'],
            'cover_path' => $data['cover_path'] ?? null,
            'is_public' => !empty($data['is_public']) ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getSongs(int $playlistId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, ps.sort_order
             FROM songs s
             JOIN playlist_songs ps ON s.id = ps.song_id
             WHERE ps.playlist_id = :playlist_id
             ORDER BY ps.sort_order ASC, ps.added_at ASC'
        );
        $stmt->execute(['playlist_id' => $playlistId]);

        return $stmt->fetchAll();
    }

    public function addSong(int $playlistId, int $songId): bool
    {
        $exists = $this->db->prepare(
            'SELECT 1 FROM playlist_songs WHERE playlist_id = :pid AND song_id = :sid LIMIT 1'
        );
        $exists->execute(['pid' => $playlistId, 'sid' => $songId]);
        if ($exists->fetchColumn()) return false;

        $maxOrder = $this->db->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM playlist_songs WHERE playlist_id = :pid'
        );
        $maxOrder->execute(['pid' => $playlistId]);
        $nextOrder = (int) $maxOrder->fetchColumn();

        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO playlist_songs (playlist_id, song_id, added_at, sort_order)
             VALUES (:playlist_id, :song_id, NOW(), :sort_order)'
        );

        $stmt->execute([
            'playlist_id' => $playlistId,
            'song_id'     => $songId,
            'sort_order'  => $nextOrder,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function removeSong(int $playlistId, int $songId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM playlist_songs WHERE playlist_id = :pid AND song_id = :sid'
        );
        return $stmt->execute(['pid' => $playlistId, 'sid' => $songId]);
    }

    public function reorderSongs(int $playlistId, array $songIds): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE playlist_songs SET sort_order = :ord WHERE playlist_id = :pid AND song_id = :sid'
        );
        $this->db->beginTransaction();
        try {
            foreach ($songIds as $i => $sid) {
                $stmt->execute(['ord' => $i, 'pid' => $playlistId, 'sid' => (int) $sid]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
        return true;
    }

    public function getSongIds(int $playlistId): array
    {
        $stmt = $this->db->prepare(
            'SELECT song_id FROM playlist_songs WHERE playlist_id = :pid ORDER BY song_id ASC'
        );
        $stmt->execute(['pid' => $playlistId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function rename(int $id, int $userId, string $name): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE playlists SET name = :name WHERE id = :id AND user_id = :user_id'
        );

        return $stmt->execute(['name' => $name, 'id' => $id, 'user_id' => $userId]);
    }

    public function updateCover(int $id, ?string $coverPath, ?string $expectedCover): bool
    {
        $stmt = $this->db->prepare('UPDATE playlists SET cover_path = :cover WHERE id = :id AND cover_path <=> :expected');
        $stmt->execute(['cover' => $coverPath, 'id' => $id, 'expected' => $expectedCover]);
        return $stmt->rowCount() === 1;
    }

    public function setVisibility(int $id, int $userId, bool $isPublic): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE playlists SET is_public = :public WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'public' => $isPublic ? 1 : 0,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, int $userId, ?string $expectedCover): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM playlists WHERE id = :id AND user_id = :user_id AND cover_path <=> :cover'
        );

        $stmt->execute(['id' => $id, 'user_id' => $userId, 'cover' => $expectedCover]);
        return $stmt->rowCount() === 1;
    }
}
