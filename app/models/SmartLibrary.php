<?php

require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/../../core/SmartRules.php';
require_once __DIR__ . '/PlaybackData.php';

final class SmartLibrary extends Model
{
    public const DEEP_CUT = 's.album_id IS NOT NULL AND s.play_count<=5';
    public const PAGE = 24;
    public const COLLECTIONS = [
        'repeat' => ['On Repeat', 'At least two qualified listens in the last 30 days.'],
        'top' => ['Top Tracks', 'Tracks ranked by qualified listens in retained history.'],
        'rediscover' => ['Rediscover', 'Previously played, but no qualified listen in the last 30 days.'],
        'recent' => ['Recently Added', 'Tracks added to the shared catalog in the last 30 days.'],
        'favorite-artists' => ['Favorite Artists', 'Tracks by artists represented in your favorites.'],
        'unplayed' => ['Never Played', 'No qualified listen in your retained history.'],
        'deep' => ['Deep Cuts', 'Album tracks with at most five global plays and no qualified listen in your history.'],
        'resume' => ['Continue Listening', 'Your valid, opted-in resume positions from the last 90 days.'],
    ];

    private int $queries = 0;
    public function queryCount(): int { return $this->queries; }

    private function sql(string $query, array $args = []): PDOStatement
    {
        $this->queries++;
        $stmt = $this->db->prepare($query);
        foreach (array_values($args) as $index => $value) $stmt->bindValue($index+1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function capabilities(int $uid): array
    {
        try {
            $this->sql('SELECT definition FROM vb_smart_playlists WHERE 1=0');
            $saved = true;
        } catch (PDOException $error) {
            if (!in_array($error->getCode(), ['42S02','42S22'], true)) throw $error;
            $saved = false;
        }
        $model = new PlaybackData($this->db);
        $prefs = $model->available() ? $model->preferences($uid) : [];
        return ['saved'=>$saved, 'measured'=>!empty($prefs['save_sessions']), 'resume'=>!empty($prefs['save_resume'])];
    }

    public function saved(int $uid, ?int $id = null): array
    {
        return $this->sql('SELECT id,name,definition FROM vb_smart_playlists WHERE user_id=?' .
            ($id === null ? ' ORDER BY id DESC LIMIT 50' : ' AND id=?'), $id === null ? [$uid] : [$uid,$id])->fetchAll();
    }

    public function store(int $uid, string $name, array $definition, int $id): ?int
    {
        $json = json_encode($definition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if ($id > 0) {
            if (!$this->saved($uid,$id)) return null;
            $this->sql('UPDATE vb_smart_playlists SET name=?,definition=? WHERE user_id=? AND id=?', [$name,$json,$uid,$id]);
            return $id;
        }
        $this->db->beginTransaction();
        try {
            $this->sql('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid])->fetchColumn();
            if ((int)$this->sql('SELECT COUNT(*) FROM vb_smart_playlists WHERE user_id=?',[$uid])->fetchColumn() >= 50) {
                throw new DomainException('Limit of 50 smart playlists reached.');
            }
            $this->sql('INSERT INTO vb_smart_playlists(user_id,name,definition) VALUES (?,?,?)', [$uid,$name,$json]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function delete(int $uid, int $id): bool
    {
        return $this->sql('DELETE FROM vb_smart_playlists WHERE user_id=? AND id=?',[$uid,$id])->rowCount() === 1;
    }

    public function options(int $uid): array
    {
        return $this->sql('SELECT id,name FROM playlists WHERE user_id=? ORDER BY name,id LIMIT 200',[$uid])->fetchAll();
    }

    public function bulk(int $uid, string $action, int $playlist, array $ids): ?int
    {
        $marks = implode(',', array_fill(0,count($ids),'?'));
        if ($action === 'unfavorite') return $this->sql("DELETE FROM favorites WHERE user_id=? AND song_id IN ($marks)",[$uid,...$ids])->rowCount();
        $this->db->beginTransaction();
        try {
            $owned = $this->sql('SELECT id FROM playlists WHERE id=? AND user_id=? FOR UPDATE',[$playlist,$uid])->fetchColumn();
            if (!$owned) { $this->db->rollBack(); return null; }
            $start = (int)$this->sql('SELECT COALESCE(MAX(sort_order),0) FROM playlist_songs WHERE playlist_id=?',[$playlist])->fetchColumn();
            $count = $this->sql("INSERT INTO playlist_songs(playlist_id,song_id,sort_order)
                SELECT ?,s.id,?+ROW_NUMBER() OVER (ORDER BY s.id) FROM songs s
                WHERE s.id IN ($marks) AND NOT EXISTS (SELECT 1 FROM playlist_songs p WHERE p.playlist_id=? AND p.song_id=s.id)
                ON DUPLICATE KEY UPDATE sort_order=playlist_songs.sort_order",[$playlist,$start,...$ids,$playlist])->rowCount();
            $this->db->commit();
            return $count;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function tracks(int $uid, array $caps, array $filter, ?array $definition, int $page, bool $snapshot = false): array
    {
        $collection = $filter['collection'] ?? '';
        $sort = $definition['sort'] ?? $filter['sort'] ?? 'title';
        $limit = $definition['limit'] ?? 200;
        $sort = match($collection) {'repeat','top'=>'plays','rediscover'=>'last','recent'=>'added','deep'=>'catalog','resume'=>'resume',default=>$sort};
        if ($collection === 'resume' && !$caps['resume']) return ['rows'=>[],'more'=>false,'unavailable'=>true];
        $fields = array_column($definition['rules'] ?? [], 'field');
        $history = in_array($collection,['repeat','top','rediscover','unplayed','deep'],true) || in_array($sort,['plays','last'],true)
            || (bool)array_intersect($fields,['plays','last']);
        $measured = $caps['measured'] && (bool)array_intersect($fields,SmartRules::FOUNDATION);
        $select = 'SELECT s.id,s.title,s.artist,s.album_id,s.genre,s.cover_path,s.file_path,s.duration,s.created_at,a.title AS album,
            (f.song_id IS NOT NULL) AS favorite,' . ($history ? 'COALESCE(h.plays,0) AS plays,h.last_play' : 'NULL AS plays,NULL AS last_play');
        $join = ' FROM songs s LEFT JOIN albums a ON a.id=s.album_id LEFT JOIN favorites f ON f.user_id=? AND f.song_id=s.id';
        $args = [$uid];
        if ($history) {
            $recent = $collection === 'repeat' ? ' AND listened_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)' : '';
            $join .= ' LEFT JOIN (SELECT song_id,COUNT(*) plays,MAX(listened_at) last_play FROM listen_history
                WHERE user_id=?' . $recent . ' GROUP BY song_id) h ON h.song_id=s.id';
            $args[] = $uid;
        }
        if ($measured) {
            $join .= ' LEFT JOIN (SELECT song_id,SUM(deck_ms)/1000 seconds_played,
                100*SUM(outcome=1)/NULLIF(SUM(outcome IN (1,2)),0) completion,
                100*SUM(outcome=2)/NULLIF(SUM(outcome IN (1,2)),0) skip_rate
                FROM vb_playback_sessions WHERE user_id=? AND updated_ms>? AND deck_ms>0 GROUP BY song_id) m ON m.song_id=s.id';
            array_push($args,$uid,(time()-90*86400)*1000);
        }
        if ($collection === 'resume') {
            $select .= ',r.position_ms,r.duration_ms';
            $join .= ' JOIN vb_resume_positions r ON r.user_id=? AND r.song_id=s.id AND r.updated_ms>?
                AND s.duration>0 AND ABS(s.duration*1000-r.duration_ms)<=GREATEST(2000,s.duration*20)
                AND r.position_ms>=5000 AND r.position_ms<LEAST(r.duration_ms,s.duration*1000)-5000';
            array_push($args,$uid,(time()-90*86400)*1000);
        }
        $where = [];
        if (!empty($filter['favorites'])) $where[] = 'f.song_id IS NOT NULL';
        if (($filter['q'] ?? '') !== '') {
            $where[] = "(s.title LIKE ? ESCAPE '!' OR s.artist LIKE ? ESCAPE '!' OR a.title LIKE ? ESCAPE '!' OR s.genre LIKE ? ESCAPE '!')";
            $pattern = SmartRules::literal($filter['q']);
            array_push($args,$pattern,$pattern,$pattern,$pattern);
        }
        foreach (['artist'=>'s.artist','album'=>'a.title','genre'=>'s.genre'] as $key=>$column) {
            if (($filter[$key] ?? '') === '') continue;
            $where[] = "$column=?";
            $args[] = $filter[$key];
        }
        switch ($collection) {
            case 'repeat': $where[]='h.plays>=2'; break;
            case 'top': $where[]='h.plays>0'; break;
            case 'rediscover': $where[]='h.last_play<DATE_SUB(NOW(),INTERVAL 30 DAY)'; break;
            case 'recent': $where[]='s.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)'; break;
            case 'favorite-artists':
                $where[]="NULLIF(TRIM(s.artist),'') IS NOT NULL AND s.artist IN
                    (SELECT fs.artist FROM favorites ff JOIN songs fs ON fs.id=ff.song_id WHERE ff.user_id=?)";
                $args[]=$uid;
                break;
            case 'unplayed': $where[]='h.song_id IS NULL'; break;
            case 'deep': $where[]=self::DEEP_CUT . ' AND h.song_id IS NULL'; break;
        }
        if ($definition) $where[] = SmartRules::predicate($definition,$args);
        $offset = $snapshot ? 0 : ($page-1)*self::PAGE;
        $remaining = $definition ? max(0,$limit-$offset) : PHP_INT_MAX;
        if (!$remaining) return ['rows'=>[],'more'=>false,'unavailable'=>false];
        $take = $snapshot ? $limit : min(self::PAGE+1,$remaining);
        $sql = $select . $join . ($where ? ' WHERE ' . implode(' AND ',$where) : '') .
            ' ORDER BY ' . SmartRules::SORTS[$sort] . ' LIMIT ? OFFSET ?';
        $rows = $this->sql($sql,[...$args,$take,$offset])->fetchAll();
        return ['rows'=>$snapshot ? $rows : array_slice($rows,0,self::PAGE),
            'more'=>!$snapshot && count($rows)>self::PAGE,'unavailable'=>false];
    }
}
