<?php

require_once __DIR__ . '/../../core/Model.php';

class Album extends Model
{
    public function findAll(): array
    {
        return $this->db->query(
            'SELECT a.*, COUNT(s.id) AS song_count
             FROM albums a
             LEFT JOIN songs s ON s.album_id = a.id
             GROUP BY a.id
             ORDER BY a.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM albums WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $album = $stmt->fetch();
        return $album ?: null;
    }

    public function getSongs(int $albumId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.username AS uploader
             FROM songs s
             LEFT JOIN users u ON s.uploaded_by = u.id
             WHERE s.album_id = :album_id
             ORDER BY s.title ASC'
        );
        $stmt->execute(['album_id' => $albumId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO albums (title, artist, cover_path, year, genre, created_at)
             VALUES (:title, :artist, :cover_path, :year, :genre, NOW())'
        );
        $stmt->execute([
            'title'      => $data['title'],
            'artist'     => $data['artist'],
            'cover_path' => $data['cover_path'] ?? null,
            'year'       => !empty($data['year']) ? (int) $data['year'] : null,
            'genre'      => $data['genre'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE albums SET title = :title, artist = :artist, cover_path = :cover_path,
             year = :year, genre = :genre WHERE id = :id'
        );
        return $stmt->execute([
            'title'      => $data['title'],
            'artist'     => $data['artist'],
            'cover_path' => $data['cover_path'] ?? null,
            'year'       => !empty($data['year']) ? (int) $data['year'] : null,
            'genre'      => $data['genre'] ?? null,
            'id'         => $id,
        ]);
    }

    public function deleteById(int $id): bool
    {
        $this->db->prepare('UPDATE songs SET album_id = NULL WHERE album_id = :id')->execute(['id' => $id]);
        $stmt = $this->db->prepare('DELETE FROM albums WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
