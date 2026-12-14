<?php

require_once __DIR__.'/../app/models/DiscoveryCatalog.php';
$port=(int)getenv('QA_FIXTURE_DB_PORT');
if ($port<1024 || getenv('QA_FIXTURE_SCHEMA')!=='vb_player31_fixture') throw new RuntimeException('Disposable fixture required');
define('UPLOAD_PATH',__DIR__.'/../public/uploads/songs/');
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player31_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec('CREATE TEMPORARY TABLE digits(n INT PRIMARY KEY)');
$db->exec('INSERT INTO digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$set='SELECT a.n+b.n*10+c.n*100+d.n*1000+e.n*10000 number FROM digits a CROSS JOIN digits b CROSS JOIN digits c CROSS JOIN digits d CROSS JOIN digits e';
$db->exec("INSERT INTO albums(title,artist) SELECT CONCAT('Bench Album ',number),CONCAT('Artist ',MOD(number,180)) FROM ($set) n WHERE number<300");
$db->exec("INSERT INTO songs(title,artist,genre,file_path,created_at,album_id,play_count)
    SELECT CONCAT('Bench ',number),CONCAT('Artist ',MOD(number,180)),IF(MOD(number,17)=0,NULL,CONCAT('Genre ',MOD(number,12))),
    CONCAT('fixture',1+MOD(FLOOR(number/12),4),'.wav'),TIMESTAMPADD(MINUTE,-4*number,NOW()),2+MOD(number,300),MOD(number,300)
    FROM ($set) n WHERE number<20000");
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at)
    SELECT 1,5+MOD(number,20000),TIMESTAMPADD(MINUTE,-number,NOW()) FROM ($set) n WHERE MOD(number,5)<>0");
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at)
    SELECT 2,5+MOD(number,20000),TIMESTAMPADD(MINUTE,-number,NOW()) FROM ($set) n WHERE MOD(number,5)=0");
$db->query('ANALYZE TABLE songs,listen_history')->fetchAll();
$public=static fn (array $r)=>array_intersect_key($r,array_flip(['id','title','artist','why','created_at']));
function measure(string $schema, string $case, callable $run): void
{
    if (function_exists('memory_reset_peak_usage')) memory_reset_peak_usage();
    $samples=[];$payload=$metrics=[];
    for ($i=0;$i<10;$i++) {
        $start=hrtime(true);
        [$payload,$metrics]=$run();
        $samples[]=(hrtime(true)-$start)/1e6;
    }
    $firstMs=array_shift($samples);
    sort($samples);
    echo 'DISCOVERY_BENCH '.json_encode(compact('schema','case','firstMs','metrics')+[
        'p50'=>$samples[4],'p95'=>$samples[8],'projectedJsonBytes'=>strlen(json_encode($payload,JSON_THROW_ON_ERROR)),
        'processPeakMiB'=>memory_get_peak_usage(true)/1048576],JSON_THROW_ON_ERROR).PHP_EOL;
}
foreach (['legacy','indexed+feedback'] as $schema) {
    if ($schema!=='legacy') {
        foreach (['20261213_listening_foundation.sql','20261213_vibeintelligence.sql'] as $file) {
            $raw=preg_replace('/^--[^\r\n]*/m','',file_get_contents(__DIR__.'/../migrations/'.$file));
            foreach (explode(';',$raw) as $sql) if (trim($sql)!=='') $db->exec($sql);
        }
        $db->query('ANALYZE TABLE listen_history')->fetchAll();
    }
    $work=[
        'hub guest'=>static function (DiscoveryCatalog $c) use ($public) {
            return [array_slice($c->genres()['rows'],0,12),$c->albums(null,6),
                array_map($public,array_slice($c->page(0,'new')['rows'],0,6)),array_map($public,array_slice($c->page(0,'gems')['rows'],0,6))];
        },
        'hub account'=>static function (DiscoveryCatalog $c) use ($public) {
            $c->feedback(1);
            return [array_slice($c->genres()['rows'],0,12),$c->albums(null,6),
                array_map($public,array_slice($c->page(1,'new')['rows'],0,6)),array_map($public,array_slice($c->page(1,'gems')['rows'],0,6))];
        },
        'related artists'=>static fn (DiscoveryCatalog $c)=>$c->relatedArtists('Artist 0'),
        'genre popular'=>static fn (DiscoveryCatalog $c)=>array_map($public,$c->page(1,'popular',2,30,'Genre 0')['rows']),
        'new to vibebox'=>static fn (DiscoveryCatalog $c)=>array_map($public,$c->page(1,'new')['rows']),
        'hidden gems'=>static fn (DiscoveryCatalog $c)=>array_map($public,$c->page(1,'gems')['rows']),
    ];
    foreach ($work as $case=>$query) measure($schema,$case,static function () use ($db,$query) {
        $c=new DiscoveryCatalog($db);
        return [$query($c),['queries'=>$c->countQueries()]];
    });
    measure($schema,'similar tracks',static function () use ($db,$public) {
        $v=new VibeIntelligence($db);
        $tracks=$v->generate(1,'similar',5)['shelves'][0]['tracks'];
        if (!$tracks || count($tracks)>24) throw new RuntimeException('Invalid similarity benchmark');
        return [array_map($public,$tracks),$v->metrics];
    });
    $eligible=VibeIntelligence::ELIGIBLE.' AND s.created_at<=NOW()';
    $queries=[
        'genre popular'=>"BINARY TRIM(s.genre)=BINARY 'Genre 0' ORDER BY s.play_count DESC,s.id DESC LIMIT 21 OFFSET 20",
        'new to vibebox'=>"s.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) ORDER BY s.created_at DESC,s.id DESC LIMIT 21",
        'hidden gems'=>SmartLibrary::DEEP_CUT.' AND NOT EXISTS(SELECT 1 FROM listen_history h WHERE h.user_id=1
            AND h.song_id=s.id AND h.listened_at<=NOW()) ORDER BY s.play_count ASC,s.created_at DESC,s.id DESC LIMIT 21',
        'similar artist'=>"s.artist='Artist 0' ORDER BY s.id DESC LIMIT 64",
    ];
    foreach ($queries as $case=>$tail) {
        $plan=$db->query("EXPLAIN SELECT s.id,s.title FROM songs s WHERE $eligible AND $tail")->fetchAll();
        echo 'DISCOVERY_PLAN '.json_encode(compact('schema','case')+['steps'=>array_map(static fn ($row)=>
            array_intersect_key($row,array_flip(['select_type','table','type','key','rows','Extra'])),$plan)],JSON_THROW_ON_ERROR).PHP_EOL;
    }
}

if (getenv('QA_DISCOVERY_AUDIO')==='1') {
    $manifest=__DIR__.'/../storage/fixture-audio-quality.json';
    $directory=AudioFeatures::directory($manifest);
    if (is_dir($directory) || !mkdir($directory)) throw new RuntimeException('Use a fresh disposable fixture');
    $shards=[];
    for ($i=0;$i<20000;$i++) {
        $name='synthetic-measurement-'.$i.'.wav';
        $shards[AudioFeatures::shard($name)][$name]=['status'=>'analyzed','version'=>AudioFeatures::VERSION,
            'stat'=>['size'=>1920044,'mtime'=>1700000000],'contentHash'=>hash('sha256',$name),
            'bpm'=>88+$i%32,'tempoStrength'=>.74,'key'=>'A minor','keyStrength'=>.6,'centroidHz'=>380,'bandwidthHz'=>350,
            'rolloffHz'=>740,'rmsDbfs'=>-21,'low'=>.27,'mid'=>.65,'high'=>.08,'rhythm'=>.74];
    }
    for ($i=1;$i<=4;$i++) {
        $name='fixture'.$i.'.wav';
        $shards[AudioFeatures::shard($name)][$name]=['status'=>'analyzed','version'=>AudioFeatures::VERSION,
            'stat'=>AudioQuality::stat(UPLOAD_PATH.$name),'contentHash'=>hash_file('sha256',UPLOAD_PATH.$name),
            'centroidHz'=>300+$i*22,'bandwidthHz'=>350,'rolloffHz'=>700,'low'=>.3,'mid'=>.66,'high'=>.04];
    }
    foreach ($shards as $shard=>$rows) file_put_contents($directory.'/'.$shard.'.json',json_encode(['tracks'=>$rows],JSON_THROW_ON_ERROR));
    $written=array_keys($shards);
    unset($shards,$rows);
    echo 'FEATURE_INDEX_BYTES '.array_sum(array_map('filesize',glob($directory.'/*.json'))).PHP_EOL;
    try {
        measure('indexed+feedback','similar audio guest',static function () use ($db,$public,$manifest) {
            $v=new VibeIntelligence($db,new AudioFeatures($manifest));
            $tracks=$v->generate(0,'similar',5)['shelves'][0]['tracks'];
            if ($v->metrics['audioCompared']!==32) throw new RuntimeException('Expected bounded comparisons');
            return [array_map($public,$tracks),$v->metrics];
        });
        measure('indexed+feedback','similar audio account',static function () use ($db,$public,$manifest) {
            $v=new VibeIntelligence($db,new AudioFeatures($manifest));
            $tracks=$v->generate(1,'similar',5)['shelves'][0]['tracks'];
            if ($v->metrics['audioCompared']!==32) throw new RuntimeException('Expected bounded comparisons');
            return [array_map($public,$tracks),$v->metrics];
        });
        $suffix=" ORDER BY s.play_count DESC,s.id DESC LIMIT 21 OFFSET 20";
        $original="SELECT s.id FROM songs s WHERE BINARY TRIM(s.genre)=BINARY 'Genre 0'".$suffix;
        $prefilter="SELECT s.id FROM songs s WHERE (s.genre='Genre 0' OR s.genre LIKE ' %') AND BINARY TRIM(s.genre)=BINARY 'Genre 0'".$suffix;
        $reference=$db->query($original)->fetchAll(PDO::FETCH_COLUMN);
        foreach (['legacy original'=>[$original,false],'legacy prefilter'=>[$prefilter,false],'candidate index'=>[$prefilter,true]] as $name=>[$sql,$index]) {
            if ($index) $db->exec('ALTER TABLE songs ADD INDEX vb_genre_trial(genre)');
            measure('genre experiment',$name,static function () use ($db,$sql,$reference) {
                $rows=$db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
                if ($rows!==$reference) throw new RuntimeException('Genre experiment changed semantics');
                return [$rows,['queries'=>1]];
            });
            $plan=$db->query('EXPLAIN '.$sql)->fetch();
            echo 'GENRE_TRIAL '.json_encode(['name'=>$name]+array_intersect_key($plan,array_flip(['type','key','rows','Extra']))).PHP_EOL;
        }
    } finally {
        foreach ($written as $shard) unlink($directory.'/'.$shard.'.json');
        rmdir($directory);
    }
}
