<?php

require_once __DIR__ . '/../app/models/SmartLibrary.php';
$port = (int)getenv('QA_FIXTURE_DB_PORT');
if ($port < 1024 || getenv('QA_FIXTURE_SCHEMA') !== 'vb_player25_fixture') throw new RuntimeException('Disposable fixture required');
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb_player25_fixture;charset=utf8mb4",'root','',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec('CREATE TEMPORARY TABLE digits(n INT PRIMARY KEY)');
$db->exec('INSERT INTO digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$numbers='SELECT a.n+b.n*10+c.n*100+d.n*1000+e.n*10000 number FROM digits a CROSS JOIN digits b CROSS JOIN digits c CROSS JOIN digits d CROSS JOIN digits e';
$db->exec("INSERT INTO songs(title,artist,genre,file_path,created_at,album_id)
    SELECT CONCAT('Bench ',n.number),CONCAT('Artist ',MOD(n.number,60)),IF(MOD(n.number,2)=0,'Jazz','Pop'),
    'fixture1.wav',TIMESTAMPADD(MINUTE,-n.number,NOW()),1 FROM ($numbers) n WHERE n.number<20000");
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at)
    SELECT 1,5+MOD(n.number,20000),TIMESTAMPADD(MINUTE,-n.number,NOW()) FROM ($numbers) n");
$db->exec('ALTER TABLE listen_history ADD INDEX vb_history_period(user_id,listened_at,id,song_id)');
$db->query('ANALYZE TABLE songs,listen_history')->fetchAll();
$model=new SmartLibrary($db);
$caps=$model->capabilities(1);
$p1=$model->tracks(1,$caps,['sort'=>'added'],null,1);
$p2=$model->tracks(1,$caps,['sort'=>'added'],null,2);
if (!$p1['more'] || count($p2['rows'])!==24 || array_intersect(array_column($p1['rows'],'id'),array_column($p2['rows'],'id'))) {
    throw new RuntimeException('Pagination duplicated or dropped rows.');
}
$rule=static fn($field,$op,$value)=>compact('field','op','value');
$def=static fn($match,$sort,$rules)=>SmartRules::parse(['version'=>1,'limit'=>200]+compact('match','sort','rules'),false);
$work=[
    'simple'=>[[], $def('all','title',[$rule('artist','is','Artist 1')]),1],
    'and'=>[[], $def('all','plays',[$rule('genre','is','Jazz'),$rule('plays','atLeast',2)]),1],
    'or'=>[[], $def('any','added',[$rule('artist','is','Artist 1'),$rule('genre','is','Jazz')]),1],
    'sort-page'=>[['sort'=>'added'],null,50],
    'on-repeat'=>[['collection'=>'repeat'],null,1],
    'rediscover'=>[['collection'=>'rediscover'],null,1],
];
foreach ($work as $name=>[$filter,$definition,$page]) {
    $times=[];
    $q=$model->queryCount();
    for ($i=0;$i<9;$i++) {
        $start=hrtime(true);
        $data=$model->tracks(1,$caps,$filter,$definition,$page);
        $times[]=(hrtime(true)-$start)/1e6;
        if (count($data['rows'])>24) throw new RuntimeException('Unbounded query');
    }
    $first=array_shift($times);
    sort($times);
    echo 'BENCH '.json_encode(['case'=>$name,'firstMs'=>round($first,1),'warmP50'=>round($times[3],1),'warmP95'=>round($times[7],1),
        'queries'=>($model->queryCount()-$q)/9],JSON_THROW_ON_ERROR).PHP_EOL;
}
$plan=$db->query('EXPLAIN SELECT song_id,COUNT(*) FROM listen_history
    WHERE user_id=1 AND listened_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY song_id')->fetch();
echo 'PLAN '.json_encode(array_intersect_key($plan,array_flip(['type','key','rows','Extra'])),JSON_THROW_ON_ERROR).PHP_EOL;
