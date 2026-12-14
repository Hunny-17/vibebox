<?php

// ========================================
// Song Model - Thao tac bang songs
// CRUD: tao, doc, cap nhat, xoa bai hat
// Tim kiem, loc mood, sap xep, phan trang
// ========================================

require_once __DIR__ . '/../../core/Model.php';

class Song extends Model
{
    private function orderClause(string $sort): string
    {
        return match ($sort) {
            'title_asc'   => 's.title ASC',
            'title_desc'  => 's.title DESC',
            'artist_asc'  => 's.artist ASC',
            'newest'      => 's.created_at DESC',
            'most_played' => 's.play_count DESC',
            'duration_asc' => 's.duration ASC',
            default       => 's.created_at DESC',
        };
    }

    public function findAll(): array
    {
        $stmt = $this->db->query(
             'SELECT s.*, COALESCE(u.username, \'N/A\') AS uploader
              FROM songs s
              LEFT JOIN users u ON s.uploaded_by = u.id
              ORDER BY s.created_at DESC'
        );

        return $stmt->fetchAll();
    }

    public function findAllSorted(string $sort, int $limit, int $offset): array
    {
        $sql = 'SELECT s.*, u.username AS uploader, a.title AS album_name
                FROM songs s
                LEFT JOIN users u ON s.uploaded_by = u.id
                LEFT JOIN albums a ON s.album_id = a.id
                ORDER BY ' . $this->orderClause($sort) . '
                LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findAllPaginated(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.username AS uploader
             FROM songs s
             LEFT JOIN users u ON s.uploaded_by = u.id
             ORDER BY s.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM songs')->fetchColumn();
    }

    public function search(string $keyword, string $sort = 'newest'): array
    {
        $sql = 'SELECT s.*, u.username AS uploader, a.title AS album_name
                FROM songs s
                LEFT JOIN users u ON s.uploaded_by = u.id
                LEFT JOIN albums a ON s.album_id = a.id
                WHERE s.title LIKE :keyword1 OR s.artist LIKE :keyword2
                ORDER BY ' . $this->orderClause($sort);
        $stmt = $this->db->prepare($sql);
        $like = '%' . $keyword . '%';
        $stmt->bindValue('keyword1', $like, PDO::PARAM_STR);
        $stmt->bindValue('keyword2', $like, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findByMood(string $mood, string $sort = 'newest'): array
    {
        $sql = 'SELECT s.*, u.username AS uploader, a.title AS album_name
                FROM songs s
                LEFT JOIN users u ON s.uploaded_by = u.id
                LEFT JOIN albums a ON s.album_id = a.id
                WHERE s.mood = :mood
                ORDER BY ' . $this->orderClause($sort);
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['mood' => $mood]);

        return $stmt->fetchAll();
    }

    public function findByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM songs WHERE uploaded_by = :uploaded_by ORDER BY created_at DESC'
        );
        $stmt->execute(['uploaded_by' => $userId]);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM songs WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        $song = $stmt->fetch();

        return $song ?: null;
    }

    public function findByTitleArtist(string $title, string $artist): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM songs WHERE title = :title AND artist = :artist LIMIT 1'
        );
        $stmt->execute(['title' => $title, 'artist' => $artist]);

        $song = $stmt->fetch();

        return $song ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO songs (uploaded_by, title, artist, file_path, mood, genre, album_id, cover_path, duration, lyrics, created_at)
             VALUES (:uploaded_by, :title, :artist, :file_path, :mood, :genre, :album_id, :cover_path, :duration, :lyrics, NOW())'
        );

        $stmt->execute([
            'uploaded_by' => $data['uploaded_by'],
            'title'       => $data['title'],
            'artist'      => $data['artist'],
            'file_path'   => $data['file_path'],
            'mood'        => $data['mood'] ?? null,
            'genre'       => $data['genre'] ?? null,
            'album_id'    => (isset($data['album_id']) && $data['album_id'] !== '') ? (int) $data['album_id'] : null,
            'cover_path'  => $data['cover_path'] ?? null,
            'duration'   => (int) ($data['duration'] ?? 0),
            'lyrics'     => $data['lyrics'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data, ?string $expectedCover, bool $replaceCover): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE songs SET title = :title, artist = :artist, mood = :mood, genre = :genre, album_id = :album_id, lyrics = :lyrics'
            . ($replaceCover ? ', cover_path = :cover_path WHERE id = :id AND cover_path <=> :expected' : ' WHERE id = :id')
        );
        $stmt->bindValue('title', $data['title'], PDO::PARAM_STR);
        $stmt->bindValue('artist', $data['artist'], PDO::PARAM_STR);
        $stmt->bindValue('mood', $data['mood'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue('genre', $data['genre'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue('album_id', (isset($data['album_id']) && $data['album_id'] !== '') ? (int) $data['album_id'] : null, PDO::PARAM_INT);
        if ($replaceCover) {
            $stmt->bindValue('cover_path', $data['cover_path'] ?? null);
            $stmt->bindValue('expected', $expectedCover);
        }
        $stmt->bindValue('lyrics', $data['lyrics'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return !$replaceCover || $stmt->rowCount() === 1;
    }

    public function deleteById(int $id, ?string $expectedCover): bool
    {
        $this->db->beginTransaction();
        try {
            $guard = $this->db->prepare('SELECT id FROM songs WHERE id = :id AND cover_path <=> :cover FOR UPDATE');
            $guard->execute(['id' => $id, 'cover' => $expectedCover]);
            if (!$guard->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }
            foreach (['playlist_songs', 'favorites', 'listen_history'] as $table) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE song_id = :id');
                $stmt->execute(['id' => $id]);
            }
            $stmt = $this->db->prepare('DELETE FROM songs WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->db->commit();
            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM songs WHERE id = :id AND uploaded_by = :uploaded_by'
        );

        return $stmt->execute(['id' => $id, 'uploaded_by' => $userId]);
    }
}
