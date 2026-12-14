<?php

require_once __DIR__ . '/../app/models/PlaybackData.php';

$port = (int) getenv('QA_FIXTURE_DB_PORT');
if ($port < 1024 || getenv('QA_FIXTURE_SCHEMA') !== 'vb_player241_fixture') throw new RuntimeException('Disposable fixture required');
$db = new PDO('mysql:host=127.0.0.1;port=' . $port . ';dbname=vb_player241_fixture;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("SET time_zone = '+00:00'");
$model = new PlaybackData($db);
function same(mixed $actual, mixed $expected, string $label): void {
    if ($actual !== $expected) throw new RuntimeException($label . ': ' . json_encode([$actual, $expected]));
}
same($model->available(), false, 'Legacy schema');
same((int) $model->preferences(1)['save_history'], 1, 'Legacy history default');
$old = $db->query('SELECT * FROM listen_history ORDER BY id')->fetchAll();
function applySql(PDO $db, string $path): void {
    $sql = preg_replace('/^--[^\r\n]*/m', '', file_get_contents($path));
    foreach (explode(';', $sql) as $statement) if (trim($statement) !== '') $db->exec($statement);
}
applySql($db, __DIR__ . '/../migrations/20261213_listening_foundation.sql');
same($model->available(), true, 'Migrated schema');
same($db->query('SELECT * FROM listen_history ORDER BY id')->fetchAll(), $old, 'Qualified history unchanged');
same($model->resume(1), [], 'Resume opt-in default');
$model->change(1, 'preferences', ['history'=>'on','sessions'=>'on','resume'=>'on']);
$rev = (int) $model->preferences(1)['revision'];
$now = time() * 1000;
function event(string $id, int $song, int $seq, int $start, int $end, int $position, int $source = 0, int $outcome = 0): array {
    return ['id'=>str_repeat($id,32),'song'=>$song,'seq'=>$seq,'start'=>$start,'end'=>$end,
        'content'=>$end-$start,'position'=>$position,'duration'=>60000,'source'=>$source,'outcome'=>$outcome];
}
$a = event('a',1,1,$now-16000,$now-6000,10000);
$b = event('b',2,1,$now-11000,$now-1000,10000,1);
$tail = event('a',1,2,$now-6000,$now-4000,58000,0,1);
$skip = event('b',2,2,$now-1000,$now-1000,10000,1,2);
$forged = $a; $forged['content'] = 999999;
same(PlaybackData::validEvent($forged), false, 'Forged rate');
same($model->accept(2,1,$now-21000,[$a],$now), null, 'Account cannot persist without consent');
same($model->accept(1,$rev,$now-21000,[$a,$a,$tail,$b,$skip],$now),
    ['ok','duplicate','ok','ok','ok'], 'Exactly once batch');
$ahead = event('b',2,4,$now-200,$now-100,10100,1);
same($model->accept(1,$rev,$now-21000,[$ahead],$now), ['gap'], 'Future sequence rejected');
same($model->accept(1,$rev,$now-21000,[event('c',2,1,$now-100,$now+400,1000)],$now), ['clock'], 'Future duration rejected');
$summary = $model->summary(1,null,new DateTimeImmutable('+1 day'));
same([$summary['wall'],$summary['deck'],$summary['final'],$summary['completed'],$summary['skipped']],
    [15000,22000,2,1,1], 'Wall union, deck sum and outcomes');
same(count($model->resume(1)),1,'Completion removes only its resume');
$model->change(1,'resume-one',['song'=>2]);
same($model->resume(1),[],'Resume remove');
same($model->accept(1,$rev,$now-21000,[$b],$now),null,'Privacy revision invalidates pending batch');
$model->change(1,'history');
same($model->summary(1,null,new DateTimeImmutable('+1 day')),null,'Erase derived session data');
same($db->query('SELECT COUNT(*) FROM listen_history WHERE user_id=1')->fetchColumn(),0,'Erase qualified history');
applySql($db, __DIR__ . '/../migrations/rollback/20261213_listening_foundation.sql');
same($model->available(), false, 'Source works after rollback');
same((int) $model->preferences(1)['save_history'], 1, 'Legacy defaults restored');
echo "PASS migration/rollback, opt-in, auth scope, idempotency, sequence, duration bounds, overlap union, resume and deletion\n";
