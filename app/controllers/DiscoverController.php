<?php

require_once __DIR__.'/../../core/Controller.php';
require_once __DIR__.'/../../core/RateLimiter.php';
require_once __DIR__.'/../models/DiscoveryCatalog.php';
require_once __DIR__.'/VibeController.php';

final class DiscoverController extends Controller
{
    private function identity(): int
    {
        header('Cache-Control: private, no-store');
        return (int)$this->currentUserId();
    }

    private function input(string $name, int $max): string
    {
        $raw=$_GET[$name] ?? '';
        return is_string($raw) && mb_check_encoding($raw,'UTF-8') && mb_strlen($raw)<=$max ? trim($raw) : '';
    }

    private function number(string $name, int $fallback, int $max): int
    {
        return filter_input(INPUT_GET,$name,FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>1,'max_range'=>$max]]) ?: $fallback;
    }

    public function index(): void
    {
        $uid=$this->identity();
        $catalog=new DiscoveryCatalog($this->db);
        $kind=$this->input('view',16);
        if (!in_array($kind,['genres','genre','new','gems','albums','album','similar','artists'],true)) $kind='hub';
        $page=$this->number('page',1,500);
        $days=$this->number('days',30,90);
        if (!in_array($days,DiscoveryCatalog::DAYS,true)) $days=30;
        $genre=$this->input('genre',50);
        $artist=$this->input('artist',255);
        $song=$this->number('song',0,2147483647);
        $album=$this->number('album',0,2147483647);
        $tab=$this->input('tab',12);
        if (!in_array($tab,['popular','recent','artists','albums'],true)) $tab='popular';
        $sections=[];
        $genres=$artists=$albums=[];
        $more=false;
        $heading='Discover';
        $seed=null;
        $albumInfo=null;
        $feedback=$uid>0 && $catalog->feedback($uid);
        $beyond=false;
        if ($kind==='hub') {
            $genres=array_slice($catalog->genres()['rows'],0,12);
            $albums=$catalog->albums(null,6);
            $new=array_slice($catalog->page($uid,'new')['rows'],0,6);
            $gems=array_slice($catalog->page($uid,'gems')['rows'],0,6);
            if ($new) $sections[]=['label'=>'New to Vibebox','tracks'=>$new,'kind'=>'new','more'=>true];
            if ($gems) $sections[]=['label'=>'Hidden Gems','tracks'=>$gems,'kind'=>'gems','more'=>true];
            $beyond=$uid>0;
        } elseif ($kind==='genres') {
            $heading='Explore by Genre';
            ['rows'=>$genres,'more'=>$more]=$catalog->genres($page);
        } elseif ($kind==='albums') {
            $heading='Explore Albums';
            $albums=$catalog->albums(null,21,$page);
            $more=count($albums)>20;
            $albums=array_slice($albums,0,20);
        } elseif ($kind==='album') {
            $albumInfo=$album?$catalog->album($album):null;
            $heading=$albumInfo['title'] ?? 'Album';
            if (!$albumInfo) http_response_code(404);
            else {
                $result=$catalog->page($uid,'album',$page,album:$album);
                $more=$result['more'];
                $sections[]=['label'=>'Tracks','tracks'=>$result['rows'],'kind'=>'album','more'=>false];
            }
        } elseif ($kind==='similar') {
            $heading='Similar Tracks';
            $result=(new VibeIntelligence($this->db))->generate($uid,'similar',$song);
            $seed=$result['seed'] ?? null;
            if (!$seed) http_response_code(404);
            $sections[]=['label'=>'Similar Tracks','tracks'=>$seed?$result['shelves'][0]['tracks']:[],'kind'=>'similar','more'=>false];
        } elseif ($kind==='artists') {
            $heading='Related Artists';
            $artists=$artist!==''?$catalog->relatedArtists($artist):[];
        } elseif ($kind==='genre' && $tab==='albums') {
            $heading=$genre ?: 'Genre';
            $albums=$genre!==''?$catalog->albums($genre,21,$page):[];
            $more=count($albums)>20;
            $albums=array_slice($albums,0,20);
        } elseif ($kind==='genre' && $tab==='artists') {
            $heading=$genre ?: 'Genre';
            $artists=$genre!==''?$catalog->artists($genre,$page):[];
            $more=count($artists)>20;
            $artists=array_slice($artists,0,20);
        } else {
            $heading=match($kind) {'new'=>'New to Vibebox','gems'=>'Hidden Gems',default=>$genre ?: 'Genre'};
            $result=$catalog->page($uid,$kind==='genre'?$tab:$kind,$page,$days,$genre);
            $more=$result['more'];
            $sections[]=['label'=>$kind==='genre'?($tab==='recent'?'Recently added tracks':'Popular tracks'):$heading,
                'tracks'=>$result['rows'],'kind'=>$kind==='genre'?$tab:$kind,'more'=>false];
        }
        $this->view('discover/index',compact('uid','kind','page','days','genre','artist','song','tab','sections','genres',
            'artists','albums','more','heading','seed','feedback','beyond','album','albumInfo')+['title'=>$heading]);
    }

    public function results(): void
    {
        $uid=$this->identity();
        if (RateLimiter::isLimited('discover_results',40,60,$uid?(string)$uid:'')) $this->json(['error'=>'Try again in a moment.'],429);
        $kind=$this->input('kind',16);
        $catalog=new DiscoveryCatalog($this->db);
        if ($kind==='beyond' || $kind==='similar') {
            $song=$this->number('song',0,2147483647);
            if ($kind==='similar' && !$song) $this->json(['tracks'=>[]],404);
            $result=(new VibeIntelligence($this->db))->generate($uid,$kind,$song);
            if ($kind==='similar' && empty($result['seed'])) $this->json(['tracks'=>[]],404);
            $rows=$result['shelves'][0]['tracks'];
        } elseif (in_array($kind,['new','gems','recent','popular','album'],true)) {
            $window=$this->input('window',1)==='1';
            $rows=$catalog->page($uid,$kind,$this->number('page',1,500),$this->number('days',30,90),
                $this->input('genre',50),!$window,$this->number('album',0,2147483647))['rows'];
        } else {
            $this->json(['error'=>'Invalid collection.'],422);
        }
        $publicTrack=static fn ($row)=>array_intersect_key($row,array_flip(['id','title','artist','why','created_at']));
        $this->json(['feedback'=>$catalog->feedback($uid),'tracks'=>array_map(static function ($row) use ($uid,$publicTrack) {
            $row+=['why'=>''];
            return $uid ? VibeController::track($row)+$publicTrack($row) : $publicTrack($row);
        },$rows ?? [])]);
    }
}
