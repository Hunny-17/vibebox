<?php

require_once __DIR__.'/VibeIntelligence.php';
require_once __DIR__.'/SmartLibrary.php';

final class DiscoveryCatalog extends Model
{
    public const PAGE = 20;
    public const DAYS = [7,30,90];
    private int $queries = 0;
    private ?bool $feedback = null;
    private const GENRE = "BINARY TRIM(s.genre)";
    private const TRACK = "s.id,s.title,s.artist,s.genre,s.album_id,s.cover_path,s.file_path,s.play_count,s.created_at";

    private function rows(string $sql, array $args = []): array
    {
        $this->queries++;
        $stmt=$this->db->prepare($sql);
        foreach ($args as $index=>$value) $stmt->bindValue($index+1,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countQueries(): int { return $this->queries; }

    private function usesHistory(int $uid): bool
    {
        if ($uid<=0) return false;
        if (!$this->feedback($uid)) return ($_SESSION['_vb_rec_enabled'][$uid] ?? true) === true;
        $preferences=$this->rows('SELECT enabled FROM vb_recommendation_preferences WHERE user_id=?',[$uid]);
        return !$preferences || (bool)$preferences[0]['enabled'];
    }

    public function feedback(int $uid): bool
    {
        if ($uid<=0) return false;
        if ($this->feedback!==null) return $this->feedback;
        try {
            $this->rows('SELECT f.hidden FROM vb_recommendation_feedback f JOIN vb_recommendation_preferences p ON 1=0');
            return $this->feedback=true;
        } catch (PDOException $error) {
            if (!in_array($error->getCode(),['42S02','42S22'],true)) throw $error;
            return $this->feedback=false;
        }
    }

    public function genres(int $page = 1): array
    {
        $rows=$this->rows("SELECT ".self::GENRE." AS genre,COUNT(*) AS tracks FROM songs s
            WHERE NULLIF(TRIM(s.genre),'') IS NOT NULL AND ".VibeIntelligence::ELIGIBLE."
            AND s.created_at<=NOW() GROUP BY ".self::GENRE." ORDER BY genre LIMIT ? OFFSET ?",
            [self::PAGE+1,($page-1)*self::PAGE]);
        return ['rows'=>array_slice($rows,0,self::PAGE),'more'=>count($rows)>self::PAGE];
    }

    public function albums(?string $genre = null, int $limit = 8, int $page = 1): array
    {
        $condition=$genre===null?'':' AND '.self::GENRE.'=BINARY ?';
        return $this->rows('SELECT a.id,a.title,a.artist,a.cover_path,COUNT(*) AS tracks
            FROM songs s JOIN albums a ON a.id=s.album_id WHERE '.VibeIntelligence::ELIGIBLE.
            ' AND s.created_at<=NOW()'.$condition.' GROUP BY a.id,a.title,a.artist,a.cover_path
            ORDER BY a.id DESC LIMIT ? OFFSET ?', $genre===null?[$limit,($page-1)*20]:[$genre,$limit,($page-1)*20]);
    }

    public function artists(string $genre, int $page = 1): array
    {
        return $this->rows("SELECT s.artist,COUNT(*) AS tracks FROM songs s WHERE ".self::GENRE."=BINARY ?
            AND NULLIF(TRIM(s.artist),'') IS NOT NULL AND s.created_at<=NOW() AND ".VibeIntelligence::ELIGIBLE."
            GROUP BY s.artist ORDER BY tracks DESC,s.artist LIMIT ? OFFSET ?",[$genre,self::PAGE+1,($page-1)*self::PAGE]);
    }

    public function album(int $id): ?array
    {
        return $this->rows('SELECT id,title,artist FROM albums WHERE id=?',[$id])[0] ?? null;
    }

    public function page(int $uid, string $kind, int $page = 1, int $days = 30, string $genre = '', bool $snapshot = false, int $album = 0): array
    {
        $args=[];
        $where=[VibeIntelligence::ELIGIBLE,'s.created_at<=NOW()'];
        $order='s.created_at DESC,s.id DESC';
        if ($kind==='new') {
            $where[]='s.created_at>=DATE_SUB(NOW(),INTERVAL ? DAY)';
            $args[]=in_array($days,self::DAYS,true)?$days:30;
        } elseif ($kind==='gems') {
            $where[]=SmartLibrary::DEEP_CUT;
            if ($this->usesHistory($uid)) {
                $where[]='NOT EXISTS (SELECT 1 FROM listen_history h WHERE h.user_id=? AND h.song_id=s.id AND h.listened_at<=NOW())';
                $args[]=$uid;
            }
            $order='s.play_count ASC,s.created_at DESC,s.id DESC';
        } elseif ($kind==='album') {
            $where[]='s.album_id=?';
            $args[]=$album;
        } else {
            $where[]=self::GENRE.'=BINARY ?';
            $args[]=$genre;
            if ($kind==='popular') $order='s.play_count DESC,s.id DESC';
        }
        if ($this->feedback($uid)) {
            $where[]='NOT EXISTS (SELECT 1 FROM vb_recommendation_feedback f WHERE f.user_id=? AND f.song_id=s.id AND f.hidden=1)';
            $args[]=$uid;
        }
        $size=$snapshot?60:self::PAGE;
        // Scan a single bounded window. Missing files do not shift subsequent SQL offsets.
        $rows=$this->rows('SELECT '.self::TRACK.' FROM songs s WHERE '.implode(' AND ',$where).' ORDER BY '.$order.
            ' LIMIT ? OFFSET ?',[...$args,$size+1,$snapshot?0:($page-1)*$size]);
        $more=count($rows)>$size && !$snapshot;
        $items=array_values(array_filter(array_slice($rows,0,$size),[VibeIntelligence::class,'localTrack']));
        if ($kind==='gems') {
            foreach ($items as $index=>&$item) $item+=['score'=>1-$index/max(1,count($items))*.2,'novel'=>true];
            unset($item);
            $items=VibeRanking::diverse($items,$size,false);
        }
        return ['rows'=>$items,'more'=>$more];
    }

    public function relatedArtists(string $artist): array
    {
        return $this->rows("WITH own_genres AS (
                SELECT ".self::GENRE." genre FROM songs s WHERE s.artist=? AND NULLIF(TRIM(s.genre),'') IS NOT NULL
                AND s.created_at<=NOW() AND ".VibeIntelligence::ELIGIBLE." GROUP BY ".self::GENRE." ORDER BY COUNT(*) DESC,genre LIMIT 12
            ), own_albums AS (
                SELECT s.album_id FROM songs s WHERE s.artist=? AND s.album_id IS NOT NULL
                AND s.created_at<=NOW() AND ".VibeIntelligence::ELIGIBLE." GROUP BY s.album_id ORDER BY s.album_id DESC LIMIT 20
            ) SELECT s.artist,COUNT(DISTINCT g.genre) AS genres,COUNT(DISTINCT a.album_id) AS albums,
                MIN(g.genre) AS shared_genre
            FROM songs s LEFT JOIN own_genres g ON g.genre=".self::GENRE."
            LEFT JOIN own_albums a ON a.album_id=s.album_id
            WHERE s.artist<>? AND NULLIF(TRIM(s.artist),'') IS NOT NULL AND (g.genre IS NOT NULL OR a.album_id IS NOT NULL)
                AND s.created_at<=NOW() AND ".VibeIntelligence::ELIGIBLE."
            GROUP BY s.artist ORDER BY (COUNT(DISTINCT g.genre)+2*COUNT(DISTINCT a.album_id)) DESC,s.artist LIMIT 6",
            [$artist,$artist,$artist]);
    }
}
