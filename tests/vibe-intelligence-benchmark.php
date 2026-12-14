<?php

require_once __DIR__.'/../app/models/VibeIntelligence.php';
$port=(int)getenv('QA_FIXTURE_DB_PORT');
if ($port<1024 || getenv('QA_FIXTURE_SCHEMA')!=='vb_player30_fixture') throw new RuntimeException('Disposable fixture required');
define('UPLOAD_PATH',__DIR__.'/../public/uploads/songs/');
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player30_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec('CREATE TEMPORARY TABLE digits(n INT PRIMARY KEY)');
$db->exec('INSERT INTO digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$set='SELECT a.n+b.n*10+c.n*100+d.n*1000+e.n*10000 number FROM digits a CROSS JOIN digits b CROSS JOIN digits c CROSS JOIN digits d CROSS JOIN digits e';
$db->exec("INSERT INTO songs(title,artist,genre,file_path,created_at,album_id,play_count)
    SELECT CONCAT('Bench ',n.number),CONCAT('Artist ',MOD(n.number,60)),IF(MOD(n.number,2)=0,'Jazz','Pop'),
    'fixture1.wav',TIMESTAMPADD(MINUTE,-n.number,NOW()),1,MOD(n.number,300) FROM ($set) n WHERE n.number<20000");
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at)
    SELECT 1,5+MOD(n.number,20000),TIMESTAMPADD(MINUTE,-n.number,NOW()) FROM ($set) n");
$db->query('ANALYZE TABLE songs,listen_history')->fetchAll();
function benchmarkVibe(PDO $db,string $case): void
{
    $samples=[];
    $metrics=[];
    for($i=0;$i<10;$i++){
        // New model per request. No application result cache, so repeats warm only MariaDB/OS buffers.
        $model=new VibeIntelligence($db);
        $result=$model->generate(1,'home');
        if (!$result['personal'] || count($result['shelves'])>3 || $model->metrics['candidates']>352) throw new RuntimeException('Unbounded benchmark');
        $samples[]=$model->metrics['totalMs'];
        $metrics=$model->metrics;
    }
    $first=array_shift($samples);
    sort($samples);
    echo 'VIBE_BENCH '.json_encode(compact('case','first','metrics')+['warmP50'=>$samples[4],
        'warmP95'=>$samples[8],'peakMb'=>memory_get_peak_usage(true)/1048576],JSON_THROW_ON_ERROR).PHP_EOL;
    $plan=$db->query('EXPLAIN SELECT song_id,listened_at FROM listen_history WHERE user_id=1
        AND listened_at<=NOW() ORDER BY listened_at DESC,id DESC LIMIT 5000')->fetch();
    echo 'VIBE_PLAN '.json_encode(['case'=>$case]+array_intersect_key($plan,array_flip(['type','key','rows','Extra']))).PHP_EOL;
}
benchmarkVibe($db,'legacy');
$db->exec('ALTER TABLE listen_history ADD INDEX vb_history_period(user_id,listened_at,id,song_id),
    ADD INDEX vb_history_track(user_id,song_id,listened_at)');
$db->query('ANALYZE TABLE listen_history')->fetchAll();
benchmarkVibe($db,'indexed');
