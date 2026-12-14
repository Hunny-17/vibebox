<?php

require_once __DIR__ . '/../app/models/SmartLibrary.php';

function verifySmart(bool $condition, string $label): void
{
    if (!$condition) throw new RuntimeException($label);
}
$port = (int)getenv('QA_FIXTURE_DB_PORT');
if ($port < 1024 || getenv('QA_FIXTURE_SCHEMA') !== 'vb_player25_fixture') throw new RuntimeException('Disposable fixture required');
$db = new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player25_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$model = new SmartLibrary($db);
$apply = static function (string $path) use ($db): void {
    $sql=preg_replace('/^--[^\r\n]*/m','',file_get_contents(__DIR__.'/../migrations/'.$path));
    foreach (explode(';',$sql) as $statement) if (trim($statement)!=='') $db->exec($statement);
};
$caps = $model->capabilities(1);
verifySmart($caps === ['saved'=>false,'measured'=>false,'resume'=>false],'Legacy fallback');
$apply('20261213_smart_library.sql');
verifySmart($model->capabilities(1) === ['saved'=>true,'measured'=>false,'resume'=>false],'Independent migration');
$def = SmartRules::parse(['version'=>1,'match'=>'all','sort'=>'title','limit'=>1,'rules'=>[['field'=>'title','op'=>'contains','value'=>'Audit']]],false);
$id = $model->store(1,'Local rule',$def,0);
verifySmart($model->saved(2,$id)===[] && !$model->delete(2,$id),'Ownership');
verifySmart(count($model->tracks(1,$caps,[],$def,1,true)['rows'])===1,'Snapshot limit');
$apply('rollback/20261213_smart_library.sql');
verifySmart(!$model->capabilities(1)['saved'],'Rollback');
verifySmart((int)$db->query('SELECT COUNT(*) FROM playlists')->fetchColumn()===1,'Regular playlists untouched');
$apply('20261213_listening_foundation.sql');
$playback=new PlaybackData($db);
$playback->change(1,'preferences',['history'=>true,'sessions'=>true,'resume'=>true]);
$playback->change(2,'preferences',['history'=>true,'sessions'=>true]);
$now=time()*1000;
$old=$now-91*86400000;
for ($i=1;$i<=105;$i++) {
    $stmt=$db->prepare('INSERT INTO vb_playback_sessions(user_id,playback_id,song_id,opened_ms,updated_ms,deck_ms,source)
        VALUES(1,UNHEX(?),1,?,?,1000,0)');
    $stmt->execute([str_pad(dechex($i),32,'0',STR_PAD_LEFT),$old,$old]);
}
$db->exec("INSERT INTO vb_resume_positions VALUES (1,1,10000,60000,$old)");
$db->exec("INSERT INTO vb_playback_sessions(user_id,playback_id,song_id,opened_ms,updated_ms,deck_ms,source)
    VALUES(2,UNHEX(REPEAT('ff',16)),1,$old,$old,1000,0)");
verifySmart(!$model->tracks(1,$model->capabilities(1),['collection'=>'resume'],null,1)['rows'],'Expired is hidden before prune');
$event=['id'=>str_repeat('d',32),'song'=>1,'seq'=>1,'start'=>$now-2000,'end'=>$now-1000,'content'=>1000,
    'position'=>10000,'duration'=>60000,'source'=>0,'outcome'=>0];
$revision=(int)$playback->preferences(1)['revision'];
verifySmart($playback->accept(1,$revision,$now-5000,[$event],$now)===['ok'],'First batch');
verifySmart((int)$db->query('SELECT COUNT(*) FROM vb_playback_sessions WHERE user_id=1')->fetchColumn()===6,'Removed at most 100 expired sessions');
verifySmart((int)$db->query('SELECT COUNT(*) FROM vb_playback_sessions WHERE user_id=2')->fetchColumn()===1,'Other account untouched');
$event['seq']=2; $event['start']=$now+300000; $event['end']=$now+301000;
verifySmart($playback->accept(1,$revision,$now-5000,[$event],$now+302000)===['ok'],'Backlog drain');
verifySmart((int)$db->query('SELECT COUNT(*) FROM vb_playback_sessions WHERE user_id=1')->fetchColumn()===1,'Expired backlog physically removed');
echo "PASS migration/rollback, ownership, snapshot limit and isolated bounded retention\n";
