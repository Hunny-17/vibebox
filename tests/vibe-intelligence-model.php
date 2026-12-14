<?php

require_once __DIR__.'/../app/models/VibeIntelligence.php';
$port=(int)getenv('QA_FIXTURE_DB_PORT');
if ($port<1024 || getenv('QA_FIXTURE_SCHEMA')!=='vb_player30_fixture') throw new RuntimeException('Disposable fixture required');
define('UPLOAD_PATH',__DIR__.'/../public/uploads/songs/');
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player30_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("SET time_zone='+00:00'");
function checkVibe(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); }
function tracksVibe(array $result): array { return array_merge(...array_column($result['shelves'],'tracks')); }
$old=new VibeIntelligence($db);
checkVibe(!$old->available(),'Legacy capability');
$now=time();
$train=$now-3600;
$base=$old->generate(3,'home',0,[],$train);
checkVibe(!$base['personal'] && $base['shelves'][0]['key']==='catalog','Cold start');
$ranked=$old->generate(1,'song',1,[1],$train);
$tracks=tracksVibe($ranked);
$ids=array_column($tracks,'id');
checkVibe(!in_array(7,$ids) && !in_array(9,$ids) && !in_array(1,$ids),'Missing file, future track and seed exclusion');
checkVibe($tracks[0]['id']===2 && $tracks[0]['related'],'Artist affinity');
checkVibe(array_search(5,$ids)<array_search(4,$ids) && array_search(3,$ids)<array_search(4,$ids),'Genre outranks global chart');
checkVibe(tracksVibe($old->generate(1,'artist',1,[],$train))[0]['id']===2,'Artist radio');
checkVibe($ranked===$old->generate(1,'song',1,[1],$train),'Stable cycle');
checkVibe($tracks[array_search(5,$ids)]['novel'],'Later listen excluded from retained history at cutoff');
checkVibe(in_array(6,$ids),'Unlabeled catalog track can remain eligible');
$duplicateArtist=['artist'=>'A','album_id'=>1,'score'=>1.0,'novel'=>false];
$diverse=VibeRanking::diverse([['id'=>1]+$duplicateArtist,['id'=>2]+$duplicateArtist,
    ['id'=>3,'artist'=>'B','album_id'=>2,'score'=>.9,'novel'=>true],['id'=>1]+$duplicateArtist],3);
checkVibe(array_column($diverse,'id')===[1,3,2],'Adjacent artist penalty, novelty and identity deduplication');
$popular=$tracks;
usort($popular,static fn($a,$b)=>($b['play_count']<=>$a['play_count']) ?: ($a['id']<=>$b['id']));
$ndcg=static function (array $rows): float {
    $index=array_search(5,array_column(array_slice($rows,0,3),'id'));
    return $index===false?0.0:1/log($index+2,2);
};
$personalNdcg=$ndcg($tracks);
$popularNdcg=$ndcg($popular);
checkVibe($personalNdcg>$popularNdcg,'Controlled holdout vs popularity');
echo 'HOLDOUT '.json_encode(['k'=>3,'precision'=>[$personalNdcg>0?1/3:0,$popularNdcg>0?1/3:0],
    'recall'=>[(int)($personalNdcg>0),(int)($popularNdcg>0)],'ndcg'=>[$personalNdcg,$popularNdcg],
    'distinctArtists'=>array_map(static fn ($rows)=>count(array_unique(array_column(array_slice($rows,0,3),'artist'))),[$tracks,$popular])]).PHP_EOL;
$old->setSessionPreference(1,false);
checkVibe(!$old->generate(1)['personal'],'Legacy disabled');
unset($_SESSION['_vb_rec_enabled']);
$apply=static function (string $file) use ($db): void {
    $raw=preg_replace('/^--[^\r\n]*/m','',file_get_contents(__DIR__.'/../migrations/'.$file));
    foreach(explode(';',$raw) as $sql) if(trim($sql)!=='') $db->exec($sql);
};
$apply('20261213_vibeintelligence.sql');
$model=new VibeIntelligence($db);
checkVibe($model->available(),'Independent migration');
checkVibe($model->change(1,'hide',2),'Hide');
checkVibe(!in_array(2,array_column(tracksVibe($model->generate(1,'song',1)),'id')),'Hidden in radio');
checkVibe(in_array(2,array_column(tracksVibe($model->generate(3,'song',1)),'id')),'Account isolation');
$model->change(1,'undo',2);
checkVibe(in_array(2,array_column(tracksVibe($model->generate(1,'song',1)),'id')),'Undo');
$model->change(1,'disable');
checkVibe(!$model->generate(1)['personal'],'Disabled');
$model->change(1,'enable');
$model->change(1,'reset');
$db->exec('DELETE FROM playlist_songs WHERE playlist_id=1');
$db->exec('DELETE FROM favorites WHERE user_id=1');
$db->exec('DELETE FROM listen_history WHERE user_id=1');
checkVibe(!$model->generate(1)['personal'],'No reuse after source deletion');
$apply('rollback/20261213_vibeintelligence.sql');
checkVibe(!(new VibeIntelligence($db))->available(),'Rollback');
checkVibe((int)$db->query('SELECT COUNT(*) FROM songs')->fetchColumn()===9,'Rollback does not change catalog');
echo "PASS recommendation correctness, chronological qualified-history holdout, privacy, capability and rollback\n";
