<?php
require_once __DIR__.'/../../core/Model.php';

final class Social extends Model
{
    public function __construct(PDO $db, private int $me) { parent::__construct($db); }

    private function query(string $sql, array $args=[]): PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function ready(): bool
    {
        return (int)$this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()
            AND table_name IN ('vb_social_profile','vb_social_edge','vb_social_artist','vb_social_post',
            'vb_social_comment','vb_social_mark','vb_social_pin','vb_social_notice','vb_recommendation_preferences')")->fetchColumn()===9;
    }

    private function visible(string $id): string
    {
        $m=$this->me;
        return "($id=$m OR EXISTS (SELECT 1 FROM vb_social_profile vp JOIN users vu ON vu.id=vp.uid
            WHERE vp.uid=$id AND vp.public=1 AND vu.is_banned=0 AND NOT EXISTS
            (SELECT 1 FROM vb_social_edge b WHERE b.kind='block' AND
            ((b.uid=$m AND b.target=vp.uid) OR (b.uid=vp.uid AND b.target=$m)))))";
    }

    private function readable(string $p): string
    {
        $m=$this->me;
        return $this->visible("$p.uid")." AND ($p.uid=$m OR $p.audience='public' OR
            ($p.audience='followers' AND EXISTS(SELECT 1 FROM vb_social_edge f WHERE f.uid=$m AND f.target=$p.uid AND f.kind='follow')))
            AND NOT EXISTS(SELECT 1 FROM vb_social_mark h WHERE h.uid=$m AND h.post=$p.id AND h.kind='hide')
            AND ($p.playlist IS NULL OR EXISTS(SELECT 1 FROM playlists l WHERE l.id=$p.playlist AND l.user_id=$p.uid AND l.is_public=1))";
    }

    private function posts(string $where, array $args=[], int $limit=13): array
    {
        $m=$this->me;
        $rows=$this->query("SELECT p.id,p.uid,p.caption,p.audience,p.created,p.original,p.clip,p.offset_ms,
            o.uid AS author,o.caption AS source,o.song,o.album,o.playlist,
            EXISTS(SELECT 1 FROM vb_social_edge f WHERE f.uid=$m AND f.target=p.uid AND f.kind='follow') AS following,
            (SELECT id FROM vb_social_post r WHERE r.uid=$m AND r.original=p.id) AS repost,
            (SELECT COUNT(*) FROM vb_social_mark a JOIN vb_social_profile ap ON ap.uid=a.uid
                WHERE a.post=p.id AND a.kind='like' AND (ap.epoch=a.epoch OR a.uid=$m) AND ".$this->visible('a.uid').") AS likes,
            EXISTS(SELECT 1 FROM vb_social_mark a WHERE a.post=p.id AND a.kind='like' AND a.uid=$m) AS liked,
            EXISTS(SELECT 1 FROM vb_social_mark a WHERE a.post=p.id AND a.kind='save' AND a.uid=$m) AS saved
            FROM vb_social_post p JOIN vb_social_post o ON o.id=COALESCE(p.original,p.id)
            WHERE ($where) AND ".$this->readable('p')." AND ".$this->readable('o')."
            AND (p.original IS NULL OR (o.audience='public' AND o.original IS NULL))
            ORDER BY p.id DESC LIMIT $limit",$args)->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        if (!$rows) return [];
        $ids=implode(',',array_map('intval',array_keys($rows)));
        $comments=$this->query("SELECT c.post,c.uid,c.body,c.song,c.offset_ms FROM vb_social_comment c
            JOIN vb_social_profile cp ON cp.uid=c.uid
            WHERE c.post IN ($ids) AND (cp.epoch=c.epoch OR c.uid=$m) AND ".$this->visible('c.uid')." ORDER BY c.id DESC LIMIT 300")->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);
        foreach ($rows as $id=>&$row) $row+=['id'=>$id,'comments'=>array_reverse($comments[$id]??[])];
        return $rows;
    }

    private function item(string $key, bool $own=false): array
    {
        if (!preg_match('/^(song|album|playlist):([1-9][0-9]{0,9})$/D',$key,$a)) throw new DomainException;
        $kind=$a[1];
        $where=match($kind) {
            'song'=>'s.id=?', 'album'=>'s.album_id=?',
            'playlist'=>'s.id IN (SELECT ps.song_id FROM playlist_songs ps JOIN playlists l ON l.id=ps.playlist_id
                WHERE l.is_public=1 AND l.id=?'.($own?' AND l.user_id='.$this->me:'').')'
        };
        $tracks=$this->query("SELECT s.id,s.duration FROM songs s WHERE $where",[$a[2]])->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!$tracks) throw new DomainException;
        return [$kind,(int)$a[2],$tracks];
    }

    private function notice(int $owner,string $kind,?int $post=null): void
    {
        if ($owner!==$this->me) $this->query('INSERT INTO vb_social_notice(uid,target,post,kind,epoch)
            SELECT o.uid,a.uid,?,?,a.epoch FROM vb_social_profile o JOIN vb_social_profile a ON a.uid=?
            WHERE o.uid=? AND o.alerts=1 AND a.public=1',[$post,$kind,$this->me,$owner]);
    }

    public function write(array $in): void
    {
        $m=$this->me;
        $op=$in['action']??'';
        $id=filter_var($in['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]])?:0;
        $on=($in['on']??'')==='1';
        $body=trim($in['body']??'');
        $nonce=$in['nonce']??'';
        $scope=$in['audience']??'private';
        if (!in_array($scope,['private','followers','public'],true) || mb_strlen($body)>($op==='post'?500:240)
            || (in_array($op,['post','comment','repost'],true) && !preg_match('/^[a-f0-9-]{32,36}$/D',$nonce))) throw new DomainException;
        $this->db->beginTransaction();
        try {
            // Serialize both sides of a follow/block, always in the same order.
            $peer=in_array($op,['follow','block'],true)?$id:$m;
            $this->query('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE',[$m,$peer])->fetchAll();
            $this->query('INSERT INTO vb_social_profile(uid) VALUES(?) ON DUPLICATE KEY UPDATE uid=uid',[$m]);
            $profile=$this->query('SELECT * FROM vb_social_profile WHERE uid=? FOR UPDATE',[$m])->fetch();
            if (!$profile['public'] && $scope!=='private') throw new DomainException;
            if ($op==='privacy') {
                $pub=isset($in['public']);
                $taste=$pub && isset($in['taste']);
                $this->query('UPDATE vb_social_profile SET epoch=epoch+(public<>?),public=?,taste=?,activity=?,compare_ok=?,alerts=? WHERE uid=?',
                    [(int)$pub,(int)$pub,(int)$taste,(int)($pub && isset($in['activity'])),(int)($taste && isset($in['compare_ok'])),(int)isset($in['alerts']),$m]);
                if ((bool)$profile['public']!==$pub) {
                    $this->query("UPDATE vb_social_post SET audience='private' WHERE uid=?",[$m]);
                    $this->query("DELETE FROM vb_social_edge WHERE (target=? OR uid=?) AND kind='follow'",[$m,$m]);
                    if ($this->query('DELETE FROM vb_social_pin WHERE uid=?',[$m])->rowCount()) {
                        $this->query('UPDATE vb_social_profile SET revision=revision+1 WHERE uid=?',[$m]);
                    }
                }
            } elseif ($op==='bio') {
                $this->query('UPDATE vb_social_profile SET bio=? WHERE uid=?',[$body,$m]);
            } elseif ($op==='pins') {
                $keys=array_filter(explode(',',$in['items']??''),'strlen');
                if (count($keys)>3 || count(array_unique($keys))!==count($keys) || (string)$profile['revision']!==($in['revision']??'')) throw new DomainException;
                $this->query('DELETE FROM vb_social_pin WHERE uid=?',[$m]);
                $slot=0;
                foreach ($keys as $key) {
                    [$kind,$ref]=$this->item($key,true);
                    $this->query("INSERT INTO vb_social_pin(uid,slot,$kind) VALUES(?,?,?)",[$m,++$slot,$ref]);
                }
                $this->query('UPDATE vb_social_profile SET revision=revision+1 WHERE uid=?',[$m]);
            } elseif ($op==='artist') {
                $artist=$in['artist']??'';
                if (!$artist || !$this->query('SELECT 1 FROM songs WHERE BINARY artist=? LIMIT 1',[$artist])->fetchColumn()) throw new DomainException;
                $this->query($on?'INSERT INTO vb_social_artist VALUES(?,?) ON DUPLICATE KEY UPDATE uid=uid':'DELETE FROM vb_social_artist WHERE uid=? AND artist=?',[$m,$artist]);
            } elseif ($op==='block' || $op==='follow') {
                if (!$id || $id===$m) throw new DomainException;
                if (!$on) $this->query('DELETE FROM vb_social_edge WHERE uid=? AND target=? AND kind=?',[$m,$id,$op]);
                else {
                    if (!$this->query('SELECT 1 FROM users u WHERE u.id=? AND '.$this->visible('u.id'),[$id])->fetchColumn()) throw new DomainException;
                    if ($op==='block') $this->query("DELETE FROM vb_social_edge WHERE kind='follow' AND ((uid=? AND target=?) OR (uid=? AND target=?))",[$id,$m,$m,$id]);
                    $changed=$this->query('INSERT INTO vb_social_edge VALUES(?,?,?) ON DUPLICATE KEY UPDATE uid=uid',[$m,$id,$op])->rowCount();
                    if ($changed && $op==='follow') $this->notice($id,'follow');
                }
            } elseif ($op==='read') {
                $this->query('UPDATE vb_social_notice SET seen=1 WHERE uid=? AND (id=? OR ?=1)',[$m,$id,(int)isset($in['all'])]);
            } elseif ($op==='delete') {
                $this->query('DELETE FROM vb_social_post WHERE uid=? AND id=?',[$m,$id]);
            } elseif ($op==='post') {
                [$kind,$ref]=$this->item($in['item']??'',true);
                $this->query("INSERT INTO vb_social_post(uid,caption,nonce,audience,$kind) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id",[$m,$body,$nonce,$scope,$ref]);
            } else {
                $p=$this->posts('p.id=?',[$id])[$id]??throw new DomainException;
                $owner=(int)$p['uid'];
                if (in_array($op,['like','save','hide','report'],true)) {
                    $changed=$this->query($on?'INSERT INTO vb_social_mark VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE uid=uid':
                        'DELETE FROM vb_social_mark WHERE uid=? AND post=? AND kind=?',$on?[$m,$id,$op,$profile['epoch']]:[$m,$id,$op])->rowCount();
                    if ($changed && $on && $op==='like') $this->notice($owner,$op,$id);
                } elseif ($op==='comment' || $op==='repost') {
                    $song=$ms=null;
                    if (!empty($in['song'])) {
                        $song=filter_var($in['song'],FILTER_VALIDATE_INT);
                        if (!$song) throw new DomainException;
                        $ms=filter_var($in['ms']??null,FILTER_VALIDATE_INT);
                        $key=self::key($p);
                        $len=($this->item($key)[2][$song]??0)*1000;
                        if ($ms===false || $ms<0 || $ms>=$len || ($op==='repost' && $ms>max(0,$len-15000))) throw new DomainException;
                    }
                    if ($op==='comment') {
                        if ($body==='') throw new DomainException;
                        $changed=$this->query('INSERT INTO vb_social_comment(uid,post,nonce,body,song,offset_ms,epoch) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',[$m,$id,$nonce,$body,$song,$ms,$profile['epoch']])->rowCount();
                    } else {
                        if ($p['original'] || $owner===$m || $p['audience']!=='public') throw new DomainException;
                        $changed=$this->query('INSERT INTO vb_social_post(uid,original,nonce,caption,audience,clip,offset_ms) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',[$m,$id,$nonce,$body,$scope,$song,$ms])->rowCount();
                        $id=(int)$this->db->lastInsertId();
                    }
                    if ($changed) $this->notice($owner,$op,$id);
                } else throw new DomainException;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private static function key(array $row): string
    {
        foreach (['song','album','playlist'] as $k) if ($row[$k]) return "$k:".$row[$k];
        throw new DomainException;
    }

    public function read(array $params,bool $admin): array
    {
        $m=$this->me;
        $page=$params['view']??'feed';
        $id=max(0,(int)($params['id']??0));
        $before=(int)($params['before']??0)?:2147483647;
        $where=match($page) {
            'mine'=>"p.uid=$m", 'profile'=>"p.uid=$id", 'detail'=>"p.id=$id",
            'saved'=>"EXISTS(SELECT 1 FROM vb_social_mark v WHERE v.uid=$m AND v.kind='save' AND v.post=p.id)",
            'reports'=>$admin?"EXISTS(SELECT 1 FROM vb_social_mark v WHERE v.kind='report' AND v.post=p.id)":'0',
            'feed'=>match($params['filter']??''){
                'following'=>"EXISTS(SELECT 1 FROM vb_social_edge f WHERE f.uid=$m AND f.target=p.uid AND f.kind='follow')",
                'mine'=>"p.uid=$m",default=>'1'},
            default=>'0'
        };
        $posts=$where==='0'?[]:$this->posts("($where) AND p.id<$before");
        $more=count($posts)>12;
        if ($more) array_pop($posts);
        $people=$this->query("SELECT u.id,u.username AS name,u.avatar,sp.bio,sp.taste,sp.compare_ok,sp.activity,
            COALESCE(r.enabled,1) AS personal FROM users u LEFT JOIN vb_social_profile sp ON sp.uid=u.id
            LEFT JOIN vb_recommendation_preferences r ON r.user_id=u.id WHERE ".$this->visible('u.id')."
            ORDER BY u.id")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        if (!isset($people[$m])) throw new DomainException;
        $prefs=$this->query('SELECT public,taste,activity,compare_ok,alerts,bio,revision FROM vb_social_profile WHERE uid=?',[$m])->fetch()?:['revision'=>0];
        $target=$page==='profile'?$id:$m;
        $visible=$this->visible('e.uid').' AND '.$this->visible('e.target');
        $edges=$this->query("SELECT e.uid,e.target FROM vb_social_edge e WHERE e.kind='follow' AND $visible
            AND (e.uid IN ($target,$m) OR e.target=$target)")->fetchAll(PDO::FETCH_NUM);
        $blocked=$this->query("SELECT target FROM vb_social_edge WHERE uid=$m AND kind='block'")->fetchAll(PDO::FETCH_COLUMN);
        $artists=$this->query("SELECT artist FROM vb_social_artist WHERE uid=$m")->fetchAll(PDO::FETCH_COLUMN);
        $favorites=$this->query("SELECT f.user_id,f.song_id FROM favorites f LEFT JOIN vb_social_profile s ON s.uid=f.user_id
            WHERE f.user_id=$m OR (s.taste=1 AND ".$this->visible('f.user_id').") ORDER BY f.id DESC")->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_COLUMN);
        foreach ($people as $uid=>&$u) {
            $u['tracks']=$favorites[$uid]??[];
            $u['match']=(bool)($u['personal'] && $u['compare_ok'] && $u['taste']);
            $u['avatar']=$u['avatar']?BASE_URL.'/public/uploads/avatars/'.rawurlencode($u['avatar']):'';
            if ($u['activity'] && $uid===$target && $page==='profile') {
                $u['recent']=$this->query('SELECT song_id FROM listen_history WHERE user_id=? ORDER BY id DESC LIMIT 1',[$uid])->fetchColumn();
            }
            unset($u['personal'],$u['compare_ok'],$u['activity'],$u['taste']);
        }
        unset($u);
        $pins=[];
        if (isset($people[$target])) {
            foreach ($this->query("SELECT * FROM vb_social_pin WHERE uid=? ORDER BY slot",[$target]) as $row) $pins[]=self::key($row);
        }
        $notices=[];
        if ($page==='notifications') {
            $rows=$this->query("SELECT n.id,n.target,n.post,n.kind,n.seen FROM vb_social_notice n
                JOIN vb_social_profile np ON np.uid=n.target AND np.epoch=n.epoch WHERE n.uid=$m AND ".$this->visible('n.target')."
                ORDER BY n.id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
            $ids=implode(',',array_map('intval',array_column($rows,'post')));
            $allowed=$ids?$this->posts("p.id IN ($ids)",[],50):[];
            foreach ($rows as $n) if (!$n['post'] || isset($allowed[$n['post']])) $notices[]=$n;
        }
        $items=[];
        $songs=[];
        foreach ($this->query("SELECT id,title,artist,duration,genre,album_id,file_path,cover_path FROM songs
            WHERE created_at<=NOW() AND (LOWER(file_path) LIKE '%.mp3' OR LOWER(file_path) LIKE '%.wav') ORDER BY id DESC") as $s) {
            $sid=(int)$s['id'];
            $songs[$sid]=['id'=>$sid,'title'=>$s['title'],'artist'=>$s['artist'],'duration'=>(int)$s['duration'],'genre'=>$s['genre'],
                'src'=>UPLOAD_URL.rawurlencode($s['file_path']),'cover'=>$s['cover_path']?COVER_URL.rawurlencode($s['cover_path']):''];
            $items["song:$sid"]=['name'=>$s['title'],'ids'=>[$sid]];
            if ($s['album_id']) $albums[$s['album_id']][]=$sid;
        }
        foreach ($people as &$listener) {
            $listener['tracks']=array_values(array_filter($listener['tracks'],fn($id)=>isset($songs[$id])));
            if (!isset($songs[$listener['recent']??0])) unset($listener['recent']);
        }
        unset($listener);
        foreach ($this->query('SELECT id,title FROM albums') as $a) if (isset($albums[$a['id']])) {
            $items['album:'.$a['id']]=['name'=>$a['title'],'ids'=>$albums[$a['id']]];
        }
        foreach ($this->query("SELECT l.id,l.name,l.user_id,ps.song_id FROM playlists l JOIN playlist_songs ps ON ps.playlist_id=l.id
            WHERE l.is_public=1 AND ".$this->visible('l.user_id')." ORDER BY l.id,ps.sort_order,ps.song_id") as $l) {
            if (!isset($songs[$l['song_id']])) continue;
            $k='playlist:'.$l['id'];
            $items[$k]??=['name'=>$l['name'],'ids'=>[],'owner'=>(int)$l['user_id']];
            $items[$k]['ids'][]=(int)$l['song_id'];
        }
        $pins=array_values(array_filter($pins,fn($k)=>isset($items[$k]) && ($items[$k]['owner']??$target)===$target));
        $next=$posts?array_key_last($posts):0;
        foreach ($posts as $pid=>&$p) {
            $k=$p['item']=self::key($p);
            if (!isset($items[$k])) { unset($posts[$pid]); continue; }
            $valid=fn($song,$ms)=>in_array((int)$song,$items[$k]['ids'],true) && $ms>=0 && $ms<$songs[$song]['duration']*1000;
            if ($p['clip'] && !$valid($p['clip'],$p['offset_ms'])) { unset($posts[$pid]); continue; }
            $p['comments']=array_values(array_filter($p['comments'],fn($c)=>!$c['song'] || $valid($c['song'],$c['offset_ms'])));
        }
        unset($p);
        $posts=array_values($posts);
        // Preserve cursor boundaries; rank only inside this page.
        if ($page==='feed' && ($params['filter']??'all')==='all' && $people[$m]['match']) {
            $score=fn($p)=>$p['following']+count(array_intersect($items[$p['item']]['ids'],$people[$m]['tracks']));
            usort($posts,fn($a,$b)=>$score($b)<=>$score($a));
        }
        return compact('people','prefs','edges','blocked','artists','pins','notices','items','songs','posts','more','next');
    }
}
