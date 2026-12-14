<?php

require_once __DIR__.'/../../core/Controller.php';
require_once __DIR__.'/../../core/RateLimiter.php';
require_once __DIR__.'/../models/IntelligentSearch.php';
require_once __DIR__.'/../models/DiscoveryCatalog.php';

final class SearchController extends Controller
{
    private function query(): string
    {
        $q=$_GET['q'] ?? '';
        if (!is_string($q) || !mb_check_encoding($q,'UTF-8') || mb_strlen($q)>120) throw new InvalidArgumentException('Từ khóa không hợp lệ (tối đa 120 ký tự).');
        return trim($q);
    }

    public static function href(string $section,array $row,int $uid): string
    {
        return BASE_URL.match($section){
            'tracks'=>'/songs?id='.(int)$row['id'],
            'artists'=>'/artists/view?name='.rawurlencode($row['label']),
            'albums'=>'/albums?id='.(int)$row['id'],
            'genres'=>'/discover?view=genre&genre='.rawurlencode($row['label']),
            'playlists'=>((int)$row['user_id']===$uid?'/playlists?id=':'/share/playlist?id=').(int)$row['id'],
            'smart'=>'/library/smart?id='.(int)$row['id'],
        };
    }

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $uid=(int)$this->currentUserId();
        $q=$error='';$criteria=['term'=>'','filters'=>[],'parsed'=>[]];$groups=$genres=$albums=$favorites=[];
        $category=$_GET['category'] ?? 'all';
        if (!is_string($category) || !isset(IntelligentSearch::CATEGORIES[$category])) $category='all';
        $sort=$_GET['sort'] ?? 'relevance';
        if (!in_array($sort,['relevance','title','popular'],true)) $sort='relevance';
        $page=filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>40]]) ?: 1;
        $active=$limited=$audio=false;
        try {
            $q=$this->query();$criteria=MusicSearch::parse($q,$_GET);
            $active=$q!=='' || (bool)$criteria['filters'];
            if ($active) {
                ['groups'=>$groups,'audio'=>$audio,'limited'=>$limited]=(new IntelligentSearch($this->db))->find($uid,$criteria,$category,false,$sort);
                $ids=array_column($groups['tracks'] ?? [],'id');
                if ($ids) {
                    $marks=implode(',',array_fill(0,count($ids),'?'));
                    $s=$this->db->prepare("SELECT song_id FROM favorites WHERE user_id=? AND song_id IN ($marks)");
                    $s->execute([$uid,...$ids]);$favorites=array_fill_keys($s->fetchAll(PDO::FETCH_COLUMN),true);
                }
            } else {
                $catalog=new DiscoveryCatalog($this->db);
                $genres=array_slice($catalog->genres()['rows'],0,8);
                $albums=$catalog->albums(null,4);
            }
        } catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
        $this->view('search/index',compact('uid','q','error','criteria','category','sort','page','active','limited','audio','groups','genres','albums','favorites')+['title'=>'Intelligent Search']);
    }

    public function suggest(): void
    {
        header('Cache-Control: private, no-store');
        $uid=(int)$this->currentUserId();
        if (RateLimiter::isLimited('intelligent_search_suggest',90,60,(string)$uid)) $this->json(['items'=>[]],429);
        try { $q=$this->query();$criteria=MusicSearch::parse($q,[]); }
        catch (InvalidArgumentException $e) { $this->json(['items'=>[]],422); }
        if (mb_strlen($criteria['term'])<2 || $criteria['filters']) $this->json(['items'=>[]]);
        $result=(new IntelligentSearch($this->db))->find($uid,$criteria,'all',true);
        $items=[];
        foreach ($result['groups'] as $key=>$rows) foreach (array_slice($rows,0,2) as $row) {
            $items[]=['label'=>$row['label'],'category'=>IntelligentSearch::CATEGORIES[$key],'href'=>self::href($key,$row,$uid),
                'cover'=>empty($row['cover_path'])?'':COVER_URL.rawurlencode($row['cover_path']),'rank'=>$row['rank']];
        }
        usort($items,static fn($a,$b)=>($b['rank']<=>$a['rank'])?:strcmp($a['label'],$b['label']));
        $this->json(['items'=>array_map(static function ($item) { unset($item['rank']);return $item; },$items)]);
    }
}
