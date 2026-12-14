<?php

require_once __DIR__ . '/../../core/Model.php';
require_once __DIR__ . '/../../core/VibeRanking.php';
require_once __DIR__ . '/../../core/AudioFeatures.php';

final class VibeIntelligence extends Model
{
    private const COLUMNS = 's.id,s.title,s.artist,s.genre,s.album_id,s.file_path,s.cover_path,s.play_count,UNIX_TIMESTAMP(s.created_at) added_epoch';
    public const ELIGIBLE = "s.file_path<>'' AND (LOWER(s.file_path) LIKE '%.mp3' OR LOWER(s.file_path) LIKE '%.wav')";
    private int $queries = 0;
    private ?bool $feedbackSchema = null;
    public array $metrics = [];
    public function __construct(PDO $db, private ?AudioFeatures $features = null) { parent::__construct($db); }

    private function sql(string $sql, array $args = []): PDOStatement
    {
        $this->queries++;
        $stmt = $this->db->prepare($sql);
        foreach (array_values($args) as $i=>$value) $stmt->bindValue($i+1,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    private static function marks(array $ids): string
    {
        return implode(',',array_fill(0,count($ids),'?'));
    }

    public function available(): bool
    {
        if ($this->feedbackSchema !== null) return $this->feedbackSchema;
        try {
            $this->sql('SELECT p.enabled,f.hidden,f.preference FROM vb_recommendation_preferences p
                JOIN vb_recommendation_feedback f ON 1=0')->closeCursor();
            return $this->feedbackSchema = true;
        } catch (PDOException $error) {
            if (in_array($error->getCode(),['42S02','42S22'],true)) return $this->feedbackSchema = false;
            throw $error;
        }
    }

    public function enabled(int $uid, bool $saved = true): bool
    {
        if (!$saved) return ($_SESSION['_vb_rec_enabled'][$uid] ?? true) === true;
        $value=$this->sql('SELECT enabled FROM vb_recommendation_preferences WHERE user_id=?',[$uid])->fetchColumn();
        return $value === false || (bool)$value;
    }

    public function setSessionPreference(int $uid, bool $enabled): void
    {
        $_SESSION['_vb_rec_enabled'] = [$uid=>$enabled];
    }

    public function change(int $uid, string $action, int $id = 0): bool
    {
        if ($action === 'enable' || $action === 'disable') {
            $value=(int)($action==='enable');
            $this->sql('INSERT INTO vb_recommendation_preferences VALUES (?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)',[$uid,$value]);
            return true;
        }
        if ($action === 'reset') {
            $this->sql('DELETE FROM vb_recommendation_feedback WHERE user_id=?',[$uid]);
            return true;
        }
        if ($action === 'undo') return $this->sql('UPDATE vb_recommendation_feedback SET hidden=0
            WHERE user_id=? AND song_id=? AND hidden=1',[$uid,$id])->rowCount() === 1;
        $value=match($action) {'more'=>1,'less'=>-1,'hide'=>0,default=>null};
        if ($value === null || !$this->sql('SELECT id FROM songs WHERE id=?',[$id])->fetchColumn()) return false;
        $this->sql('INSERT INTO vb_recommendation_feedback VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE '
            . ($action==='hide' ? 'hidden=1' : 'preference=VALUES(preference)'),[$uid,$id,$value,(int)($action==='hide')]);
        return true;
    }

    public function hidden(int $uid, int $after = 0): array
    {
        return $this->sql('SELECT s.id,s.title,s.artist FROM vb_recommendation_feedback f JOIN songs s ON s.id=f.song_id
            WHERE f.user_id=? AND f.hidden=1 AND f.song_id>? ORDER BY f.song_id LIMIT 51',[$uid,$after])->fetchAll();
    }

    public function catalog(int $uid, bool $popular): array
    {
        $saved=$this->available();
        $where=$saved?' AND NOT EXISTS (SELECT 1 FROM vb_recommendation_feedback f WHERE f.user_id=? AND f.song_id=s.id AND f.hidden=1)':'';
        if ($popular) $where.=' AND s.play_count>0';
        $order=$popular?'s.play_count DESC,s.id DESC':'s.created_at DESC,s.id DESC';
        $rows=$this->sql('SELECT '.self::COLUMNS.',a.title AS album_name FROM songs s LEFT JOIN albums a ON a.id=s.album_id
            WHERE '.self::ELIGIBLE.' AND s.created_at<=NOW()'.$where.' ORDER BY '.$order.' LIMIT 32',$saved?[$uid]:[])->fetchAll();
        return array_slice(array_values(array_filter($rows,[self::class,'localTrack'])),0,8);
    }

    private function taste(int $uid, int $now, bool $feedback): array
    {
        $groups = ['artist'=>[], 'genre'=>[], 'album'=>[], 'favoriteArtists'=>[], 'rawArtist'=>[], 'rawGenre'=>[]];
        $sources = [
            $this->sql('SELECT s.artist,s.genre,s.album_id,h.plays,h.last_epoch FROM
                (SELECT song_id,COUNT(*) plays,UNIX_TIMESTAMP(MAX(listened_at)) last_epoch
                    FROM (SELECT song_id,listened_at FROM listen_history WHERE user_id=? AND listened_at<=FROM_UNIXTIME(?)
                        AND listened_at>DATE_SUB(FROM_UNIXTIME(?),INTERVAL 365 DAY)
                        ORDER BY listened_at DESC,id DESC LIMIT 5000) retained GROUP BY song_id
                    ORDER BY last_epoch DESC,song_id LIMIT 160) h JOIN songs s ON s.id=h.song_id',[$uid,$now,$now])->fetchAll(),
            $this->sql('SELECT s.artist,s.genre,s.album_id FROM favorites f JOIN songs s ON s.id=f.song_id
                WHERE f.user_id=? AND f.created_at<=FROM_UNIXTIME(?) ORDER BY f.created_at DESC,f.id DESC LIMIT 100',[$uid,$now])->fetchAll(),
            $this->sql('SELECT s.artist,s.genre,s.album_id FROM playlists p JOIN playlist_songs ps ON p.id=ps.playlist_id
                JOIN songs s ON s.id=ps.song_id WHERE p.user_id=? AND ps.added_at<=FROM_UNIXTIME(?)
                GROUP BY s.id,s.artist,s.genre,s.album_id ORDER BY MAX(ps.added_at) DESC,s.id LIMIT 80',[$uid,$now])->fetchAll(),
            $feedback ? $this->sql('SELECT s.artist,s.genre,s.album_id FROM vb_recommendation_feedback f JOIN songs s ON s.id=f.song_id
                WHERE f.user_id=? AND f.hidden=0 AND f.preference=1 ORDER BY f.song_id DESC LIMIT 60',[$uid])->fetchAll() : [],
        ];
        $cycleTime=intdiv($now,86400)*86400;
        foreach ($sources as $type=>$rows) foreach ($rows as $row) {
            $weight=match($type) {
                0=>log1p((int)$row['plays'])*(.20+.80*exp(-max(0,$cycleTime-(int)$row['last_epoch'])/(60*86400))),
                1=>2.0, 2=>.45, 3=>1.5,
            };
            foreach (['artist','genre','album_id'] as $key) {
                $value=$key==='album_id' ? (int)$row[$key] : VibeRanking::key($row[$key]);
                if ($value==='' || $value===0) continue;
                $target=$key==='album_id'?'album':$key;
                $groups[$target][$value]=($groups[$target][$value] ?? 0)+$weight;
                if ($key==='artist') $groups['rawArtist'][$value]=$row[$key];
                if ($key==='genre') $groups['rawGenre'][$value]=$row[$key];
                if ($type===1 && $key==='artist') $groups['favoriteArtists'][$value]=true;
            }
        }
        foreach (['artist','genre','album'] as $group) {
            arsort($groups[$group],SORT_NUMERIC);
            $max=reset($groups[$group]) ?: 1;
            foreach ($groups[$group] as &$value) $value /= $max;
            unset($value);
        }
        return $groups;
    }

    private function candidates(int $uid, bool $saved, array $groups, ?array $seed, array $exclusions, int $now, string $cycle, bool $similar = false): array
    {
        $queries = [];
        $add = function (string $condition, array $args, string $order, int $limit) use (&$queries,$uid,$saved,$exclusions,$similar,$now): void {
            $join=$saved?' LEFT JOIN vb_recommendation_feedback rf ON rf.user_id=? AND rf.song_id=s.id':'';
            if ($saved && $similar) $join.=' LEFT JOIN vb_recommendation_preferences rp ON rp.user_id=rf.user_id';
            $where=$saved?' AND COALESCE(rf.hidden,0)=0':'';
            $params=$saved?[$uid]:[];
            if ($exclusions) {
                $where.=' AND s.id NOT IN ('.self::marks($exclusions).')';
                array_push($params,...$exclusions);
            }
            if ($similar) {
                $where.=' AND s.created_at<=FROM_UNIXTIME(?)';
                $params[]=$now;
            }
            array_push($params,...$args);
            $preference=$saved?($similar?'CASE WHEN COALESCE(rp.enabled,1)=1 THEN COALESCE(rf.preference,0) ELSE 0 END'
                :'COALESCE(rf.preference,0)'):'0';
            $queries[]=['SELECT '.self::COLUMNS.','.$preference.' AS preference'
                .' FROM songs s'.$join.' WHERE '.self::ELIGIBLE.$where.' AND ('.$condition.') ORDER BY '.$order.' LIMIT '.$limit,$params];
        };
        foreach (['artist'=>'rawArtist','genre'=>'rawGenre'] as $column=>$raw) {
            $values=[];
            foreach (array_slice(array_keys($groups[$column] ?? []),0,8) as $key) $values[]=$groups[$raw][$key];
            if (!empty($seed[$column])) array_unshift($values,$seed[$column]);
            $values=array_values(array_unique($values));
            if ($values) $add($similar && $column==='genre' ? 'BINARY TRIM(s.genre)=BINARY TRIM(?)'
                : "s.$column IN (".self::marks($values).')',$values,'s.id DESC',64);
        }
        $albums=array_slice(array_keys($groups['album'] ?? []),0,8);
        if (!empty($seed['album_id'])) $albums[]=(int)$seed['album_id'];
        if ($albums) $add('s.album_id IN ('.self::marks($albums).')',$albums,'s.id DESC',40);
        if ($groups) {
            $add('EXISTS (SELECT 1 FROM favorites f WHERE f.user_id=? AND f.song_id=s.id)',[$uid],'s.id DESC',32);
            $add('s.id IN (SELECT old.song_id FROM (SELECT song_id FROM listen_history WHERE user_id=?
                AND listened_at BETWEEN FROM_UNIXTIME(?) AND FROM_UNIXTIME(?) ORDER BY listened_at DESC,id DESC LIMIT 2500) old)
                AND NOT EXISTS (SELECT 1 FROM listen_history h WHERE h.user_id=? AND h.song_id=s.id
                    AND h.listened_at>FROM_UNIXTIME(?) AND h.listened_at<=FROM_UNIXTIME(?))',
                [$uid,$now-365*86400,$now-30*86400,$uid,$now-30*86400,$now],'s.id DESC',32);
        }
        if (!$similar) {
            $add('s.created_at<=FROM_UNIXTIME(?)',[$now],'s.id DESC',48);
            $add('s.created_at<=FROM_UNIXTIME(?) AND s.play_count>0',[$now],'s.play_count DESC,s.id DESC',40);
        }
        if (!$similar && ($groups || $seed)) {
            $pivot=(int)$this->sql('SELECT COALESCE(MAX(id),0) FROM songs')->fetchColumn();
            $pivot=$pivot ? (crc32($cycle)%$pivot + $pivot)%$pivot : 0;
            $add('s.id>=? AND s.created_at<=FROM_UNIXTIME(?)',[$pivot,$now],'s.id ASC',32);
        }
        if (!$queries) return [];
        $sql=implode(' UNION ALL ',array_map(static fn ($q)=>'('.$q[0].')',$queries));
        $args=array_merge(...array_column($queries,1));
        $pool=[];
        foreach ($this->sql($sql,$args) as $row) {
            if ((int)($row['added_epoch'] ?? 0)>$now) continue;
            $pool[(int)$row['id']] ??= $row;
        }
        return $pool;
    }

    private function history(int $uid, array $ids, int $now): array
    {
        if (!$ids) return [];
        $rows=$this->sql('SELECT song_id,COUNT(*) plays,UNIX_TIMESTAMP(MAX(listened_at)) last_epoch FROM listen_history
            WHERE user_id=? AND listened_at<=FROM_UNIXTIME(?) AND song_id IN ('.self::marks($ids).') GROUP BY song_id',
            [$uid,$now,...$ids])->fetchAll();
        return array_column($rows,null,'song_id');
    }

    public static function localTrack(array $song): bool
    {
        $file=$song['file_path'];
        return is_string($file) && !preg_match('~[\\\\/:\x00-\x1f]~',$file)
            && !is_link(UPLOAD_PATH . $file) && is_file(UPLOAD_PATH . $file);
    }

    public function generate(int $uid, string $mode='home', int $seedId=0, array $exclude=[], ?int $asOf=null): array
    {
        $started=hrtime(true);
        $this->queries=0;
        $now=$asOf ?? time();
        $cycle=gmdate('Y-m-d',$now);
        $saved=$uid>0 && $this->available();
        $personal=$uid>0 && $mode!=='similar' && $this->enabled($uid,$saved);
        $seedFilter=$mode==='similar'?' AND '.self::ELIGIBLE.' AND s.created_at<=FROM_UNIXTIME(?)':'';
        $seed=$seedId>0 ? ($this->sql('SELECT id,title,artist,genre,album_id,file_path FROM songs s WHERE id=?'.$seedFilter,
            $mode==='similar'?[$seedId,$now]:[$seedId])->fetch() ?: null) : null;
        if ($mode==='similar' && $seed && !self::localTrack($seed)) $seed=null;
        if ($seedId && !$seed && in_array($mode,['song','artist','similar'],true)) {
            return ['cycle'=>$cycle,'personal'=>false,'enabled'=>$personal,'feedback'=>$saved,
                'shelves'=>[['key'=>'catalog','title'=>'Catalog picks','tracks'=>[]]]];
        }
        if ($mode==='artist' && $seed) { $seed['genre']=null; $seed['album_id']=null; }
        if ($seedId>0) $exclude[]=$seedId;
        $groups=$personal ? $this->taste($uid,$now,$saved) : [];
        if ($mode==='beyond' && empty($groups['favoriteArtists'])) {
            $elapsed=(hrtime(true)-$started)/1e6;
            $this->metrics=['queries'=>$this->queries,'candidates'=>0,'candidateMs'=>$elapsed,'rankingMs'=>0,'totalMs'=>$elapsed];
            return ['cycle'=>$cycle,'personal'=>false,'enabled'=>$personal,'feedback'=>$saved,
                'shelves'=>[['key'=>'beyond','title'=>'Beyond Your Favorites','tracks'=>[]]]];
        }
        $hasTaste=!empty($groups['artist']) || !empty($groups['genre']) || !empty($groups['album']);
        $pool=$this->candidates($uid,$saved,$hasTaste?$groups:[],$seed,array_values(array_unique($exclude)),$now,$cycle,$mode==='similar');
        $history=$hasTaste?$this->history($uid,array_keys($pool),$now):[];
        $candidateMs=(hrtime(true)-$started)/1e6;
        $ranked=VibeRanking::rank(array_values($pool),$groups,$history,$hasTaste,intdiv($now,86400)*86400,$seed,$mode==='similar');
        $ranked=array_values(array_filter($ranked,[self::class,'localTrack']));
        $audioMetrics=[];
        if ($mode==='similar') {
            $ranked=array_values(array_filter($ranked,static fn ($row)=>$row['related']));
            $audioStart=hrtime(true);
            $audioMatches=$seed?VibeRanking::blendAudio($ranked,$seed['file_path'],$this->features ?? new AudioFeatures(),UPLOAD_PATH):0;
            $audioMetrics=['audioCompared'=>$audioMatches,'audioMs'=>(hrtime(true)-$audioStart)/1e6];
            $measured=array_filter($ranked,static fn ($row)=>isset($row['audioEvidence']));
            if ($measured && $uid>0 && $this->enabled($uid,$saved)) {
                $taste=$this->taste($uid,$now,$saved);
                $day=intdiv($now,86400)*86400;
                foreach ($measured as $i=>$track) {
                    // Similar already includes explicit feedback; compare only the remaining affinity features.
                    $withTaste=VibeRanking::score(['preference'=>0]+$track,$taste,[],true,$day,null)['score'];
                    $catalog=VibeRanking::score($track,[],[],false,$day,null)['score'];
                    $ranked[$i]['score']+=min(.08,max(0,($withTaste-$catalog-VibeRanking::NOVEL_WEIGHT)*.16));
                }
            }
        }
        if ($mode==='artist' && $seed) {
            $artist = VibeRanking::key($seed['artist']);
            $ranked = array_values(array_filter($ranked,static fn ($row)=>$artist !== '' && VibeRanking::key($row['artist'])===$artist));
        }
        $shelves=[];
        if ($mode==='home' && $hasTaste) {
            $related=array_values(array_filter($ranked,static fn ($row)=>$row['related']));
            $discovery=array_values(array_filter($related,static fn ($row)=>$row['novel']));
            $used=[];
            $add=static function (string $key,string $title,array $rows,int $max,int $minimum=2) use (&$shelves,&$used): void {
                $rows=array_values(array_filter($rows,static fn ($track)=>!isset($used[$track['id']])));
                if (count($rows)<$minimum) return;
                $rows=VibeRanking::diverse($rows,$max,$key==='made');
                foreach ($rows as $row) $used[$row['id']]=true;
                $shelves[]=['key'=>$key,'title'=>$title,'tracks'=>$rows];
            };
            $genre=array_key_first($groups['genre']);
            $artist=array_key_first($groups['artist']);
            $mix=array_values(array_filter($related,static fn ($row)=>$genre!==null
                ? VibeRanking::key($row['genre'])===$genre : VibeRanking::key($row['artist'])===$artist));
            $label=$genre!==null?$groups['rawGenre'][$genre]:($groups['rawArtist'][$artist] ?? '');
            if ($label!=='') $add('daily','Daily Mix: '.$label,$mix,6,3);
            $add('discovery','Discovery Mix',$discovery,6);
            $add('made','Made For You',$related,8,1);
        }
        if ($mode==='beyond') {
            $rows=array_values(array_filter($ranked,static fn ($row)=>
                $row['novel'] && $row['related'] && !isset($groups['favoriteArtists'][VibeRanking::key($row['artist'])])));
            $shelves[]=['key'=>'beyond','title'=>'Beyond Your Favorites','tracks'=>VibeRanking::diverse($rows,6,false)];
        }
        if (!$shelves) $shelves[]=['key'=>'catalog','title'=>'Catalog picks',
            'tracks'=>VibeRanking::diverse($ranked,$mode==='home'?8:($mode==='autoplay'?1:24),$hasTaste)];
        $totalMs=(hrtime(true)-$started)/1e6;
        $this->metrics=['queries'=>$this->queries,'candidates'=>count($pool),'candidateMs'=>$candidateMs,
            'rankingMs'=>$totalMs-$candidateMs,'totalMs'=>$totalMs]+$audioMetrics;
        $result=['cycle'=>$cycle,'personal'=>$hasTaste,'enabled'=>$personal,'feedback'=>$saved,'shelves'=>$shelves];
        if ($mode==='similar') $result['seed']=$seed ? ['id'=>(int)$seed['id'],'title'=>$seed['title'],'artist'=>$seed['artist']] : null;
        return $result;
    }
}
