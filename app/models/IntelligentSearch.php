<?php

require_once __DIR__.'/../../core/Model.php';
require_once __DIR__.'/../../core/MusicSearch.php';
require_once __DIR__.'/../../core/AudioFeatures.php';

final class IntelligentSearch extends Model
{
    public const PAGE=15;
    public const CATEGORIES=['tracks'=>'Bài hát','artists'=>'Nghệ sĩ','albums'=>'Album','genres'=>'Thể loại','playlists'=>'Playlist','smart'=>'Smart Playlist'];
    private const CANDIDATES=120;
    public int $queries=0;

    private function rows(string $sql,array $params): array
    {
        $this->queries++;
        $s=$this->db->prepare($sql);$s->execute($params);return $s->fetchAll();
    }

    private static function folded(string $field): string
    {
        return "REPLACE(LOWER(CONVERT($field USING utf8mb4)), 'đ', 'd') COLLATE utf8mb4_unicode_ci";
    }

    public function find(int $uid,array $criteria,string $section='all',bool $suggest=false,string $sort='relevance'): array
    {
        $term=$criteria['term'];$filters=$criteria['filters'];
        $audio=(bool)array_intersect(['min','max','key','mode'],array_keys($filters));
        $groups=[];$limited=false;
        $categories=$filters?['tracks']:array_keys(self::CATEGORIES);
        if ($suggest) $categories=array_intersect($categories,['tracks','artists','albums','genres']);
        $repository=$audio?new AudioFeatures():null;
        $quality=null;
        foreach ($categories as $category) {
            [$projection,$from,$field,$group,$stable]=match($category){
                'tracks'=>['s.id,s.title label,s.artist subtitle,s.genre,s.file_path,s.cover_path,s.play_count,s.duration','songs s LEFT JOIN albums a ON a.id=s.album_id','s.title','','s.id'],
                'artists'=>['s.artist label','songs s','s.artist',' GROUP BY s.artist','BINARY s.artist'],
                'genres'=>['TRIM(s.genre) label','songs s','TRIM(s.genre)',' GROUP BY BINARY TRIM(s.genre),TRIM(s.genre)','BINARY TRIM(s.genre)'],
                'albums'=>['a.id,a.title label,a.artist subtitle,a.cover_path','albums a','a.title','','a.id'],
                'playlists'=>['p.id,p.name label,p.cover_path,p.user_id','playlists p','p.name','','p.id'],
                'smart'=>['p.id,p.name label','vb_smart_playlists p','p.name','','p.id'],
            };
            $where=["NULLIF(TRIM($field),'') IS NOT NULL"];$params=[];
            if ($category==='artists') $group=' GROUP BY BINARY s.artist,s.artist';
            if ($category==='playlists') { $where[]='(p.user_id=? OR p.is_public=1)';$params[]=$uid; }
            if ($category==='smart') { $where[]='p.user_id=?';$params[]=$uid; }
            if ($category==='tracks') foreach (['genre'=>'s.genre','artist'=>'s.artist','album'=>'a.title'] as $k=>$f) {
                if (isset($filters[$k])) { $where[]="BINARY TRIM($f)=BINARY ?";$params[]=$filters[$k]; }
            }
            $folded=self::folded($field);$order=$stable;$orderParams=[];
            if ($term!=='') {
                $needle=MusicSearch::clean($term,true);
                $like=static fn (string $v)=>strtr($v,['!'=>'!!','%'=>'!%','_'=>'!_']);
                if ($needle==='') { $groups[$category]=[];continue; }
                $tokens=array_slice(explode(' ',$needle),0,8);
                $first=mb_substr($needle,0,2);
                $last=mb_substr($needle,-(mb_strlen($needle)>=8?4:2));
                $parts=[];
                foreach ($tokens as $token) { $parts[]="$folded LIKE ? ESCAPE '!'";$params[]='%'.$like($token).'%'; }
                $match='('.implode(' AND ',$parts).')';
                if (mb_strlen($needle)>=4) {
                    $match.=" OR ($folded LIKE ? ESCAPE '!' AND ABS(CHAR_LENGTH($field)-?)<=2)";
                    $match.=" OR ($folded LIKE ? ESCAPE '!' AND ABS(CHAR_LENGTH($field)-?)<=2)";
                    array_push($params,$like($first).'%',mb_strlen($needle),'%'.$like($last),mb_strlen($needle));
                }
                if ($category==='tracks') {
                    $match.=" OR ".self::folded('s.artist')." LIKE ? ESCAPE '!' OR ".self::folded('s.genre')." = ?";
                    array_push($params,'%'.$like($needle).'%',$needle);
                }
                $where[]='('.$match.')';
                $order="CASE WHEN BINARY LOWER($field)=BINARY ? THEN 0 WHEN $folded=? THEN 1 WHEN $folded LIKE ? ESCAPE '!' THEN 2 ELSE 3 END,$stable";
                $orderParams=[MusicSearch::clean($term),$needle,$like($needle).'%'];
                if (mb_strlen($needle)>=8) {
                    $order="CASE WHEN BINARY LOWER($field)=BINARY ? THEN 0 WHEN $folded=? THEN 1 WHEN $folded LIKE ? ESCAPE '!' THEN 2 WHEN $folded LIKE ? ESCAPE '!' THEN 3 ELSE 4 END,$stable";
                    $orderParams[]='%'.$like($last);
                }
            }
            $limit=$audio?480:self::CANDIDATES;
            try {
                $rows=$this->rows("SELECT $projection FROM $from WHERE ".implode(' AND ',$where).$group." ORDER BY $order LIMIT ".($limit+1),[...$params,...$orderParams]);
            } catch (PDOException $e) {
                if ($category==='smart' && $e->getCode()==='42S02') continue;
                throw $e;
            }
            $limited=$limited || count($rows)>$limit;
            $ret=[];
            foreach (array_slice($rows,0,$limit) as $row) {
                $rank=MusicSearch::rank($term,$row['label']);
                if ($category==='tracks' && $term!=='') {
                    $rank=max($rank,max(0,MusicSearch::rank($term,$row['subtitle'])-12));
                    if ($rank===0 && isset($row['genre']) && MusicSearch::rank($term,$row['genre'])>=90) $rank=50;
                }
                if (!$rank) continue;
                if ($audio) {
                    $quality ??= AudioQuality::entries(AudioQuality::MANIFEST);
                    $expected=$quality[$row['file_path']]['fingerprint'] ?? null;
                    if (!AudioQuality::filename($row['file_path']) || !is_string($expected) || ($quality[$row['file_path']]['stat'] ?? null)!==AudioQuality::stat(UPLOAD_PATH.$row['file_path'])
                        || ($quality[$row['file_path']]['version'] ?? null)!==AudioQuality::VERSION) continue;
                    $f=$repository->lookup($row['file_path'],UPLOAD_PATH,$expected);
                    $bpm=$f['bpm'] ?? null;
                    if ($bpm!==null && isset($filters['min'],$filters['max']) && $filters['min']===$filters['max']) $bpm=round($bpm);
                    if ($f['status']!=='analyzed' || (isset($filters['min']) && ($bpm===null || $bpm<$filters['min'])) ||
                        (isset($filters['max']) && ($bpm===null || $bpm>$filters['max'])) ||
                        (isset($filters['key']) && ($f['key'] ?? null)!==$filters['key']) ||
                        (isset($filters['mode']) && !str_ends_with($f['key'] ?? '',' '.$filters['mode']))) continue;
                    $row['audio']=array_intersect_key($f,array_flip(['bpm','key']));
                }
                $row['rank']=$rank;
                $ret[]=$row;
            }
            usort($ret,static function ($a,$b) use ($sort) {
                $primary=match($sort){'title'=>strcmp(MusicSearch::clean($a['label'],true),MusicSearch::clean($b['label'],true)),
                    'popular'=>($b['play_count'] ?? 0)<=>($a['play_count'] ?? 0),default=>$b['rank']<=>$a['rank']};
                return $primary ?: ($b['rank']<=>$a['rank']) ?: strcmp($a['label'],$b['label']) ?: (($a['id'] ?? 0)<=>($b['id'] ?? 0));
            });
            $groups[$category]=$ret;
        }
        return ['groups'=>$groups,'limited'=>$limited,'audio'=>$audio];
    }
}
