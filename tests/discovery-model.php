<?php

require_once __DIR__.'/../app/models/DiscoveryCatalog.php';
$port=(int)getenv('QA_FIXTURE_DB_PORT');
if ($port<1024 || getenv('QA_FIXTURE_SCHEMA')!=='vb_player31_fixture') throw new RuntimeException('Disposable fixture required');
define('UPLOAD_PATH',__DIR__.'/../public/uploads/songs/');
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player31_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$now=time();
$cutoff=$now-3600;
function requireDiscovery(bool $value,string $message): void
{
    if (!$value) throw new RuntimeException($message);
}
$engine=new VibeIntelligence($db);
$similar=$engine->generate(1,'similar',1,[],$cutoff)['shelves'][0]['tracks'];
$radio=$engine->generate(1,'song',1,[],$cutoff)['shelves'][0]['tracks'];
$beyond=$engine->generate(1,'beyond',0,[],$cutoff)['shelves'][0]['tracks'];
$ids=array_column($similar,'id');
requireDiscovery($ids[0]===2 && count($ids)===5 && !array_intersect($ids,[1,6,7,9,10,11,12]),'Eligible similar coverage');
requireDiscovery(count(array_unique(array_column(array_slice($similar,0,3),'artist')))===3,'Artist diversity');
requireDiscovery(count(array_unique(array_column(array_slice($similar,0,3),'album_id')))===2,'Album diversity');
$holdout=$db->prepare('SELECT DISTINCT song_id FROM listen_history WHERE user_id=1 AND listened_at>FROM_UNIXTIME(?) AND listened_at<=FROM_UNIXTIME(?)');
$holdout->execute([$cutoff,$now]);
$future=array_map('intval',$holdout->fetchAll(PDO::FETCH_COLUMN));
requireDiscovery($future===[5] && in_array(5,array_column($beyond,'id'),true),'Chronological holdout isolated from training');
$popular=$similar;
usort($popular,static fn ($a,$b)=>($b['play_count']<=>$a['play_count']) ?: ($a['id']<=>$b['id']));
$metrics=[];
foreach (['discovery'=>$similar,'popularity_same_pool'=>$popular,'vibe30_song_radio'=>$radio] as $name=>$tracks) {
    $top=array_slice($tracks,0,3);
    $index=array_search(5,array_column($top,'id'),true);
    $metrics[$name]=['hitAt3'=>$index!==false,'ndcgAt3'=>$index===false?0:1/log($index+2,2),
        'artistsAt3'=>count(array_unique(array_column($top,'artist'))),'albumsAt3'=>count(array_unique(array_column($top,'album_id'))),
        'eligibleResults'=>count($tracks)];
}
echo 'DISCOVERY_HOLDOUT '.json_encode($metrics,JSON_THROW_ON_ERROR).PHP_EOL;
