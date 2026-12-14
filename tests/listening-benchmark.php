<?php

require_once __DIR__ . '/../app/models/ListeningInsights.php';
$port = (int) getenv('QA_FIXTURE_DB_PORT');
if ($port < 1024 || getenv('QA_FIXTURE_SCHEMA') !== 'vb_player241_fixture') throw new RuntimeException('Disposable fixture required');
$db = new PDO('mysql:host=127.0.0.1;port=' . $port . ';dbname=vb_player241_fixture;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("SET time_zone='+00:00'");
$db->exec('CREATE TEMPORARY TABLE bench_digits(n INT PRIMARY KEY)');
$db->exec('INSERT INTO bench_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$zone = new DateTimeZone('UTC');
$start = new DateTimeImmutable('2025-03-01',$zone);
$end = new DateTimeImmutable('2025-03-31',$zone);
$baseline = <<<'SQL'
SELECT COUNT(*),COUNT(DISTINCT lh.song_id),COUNT(DISTINCT s.artist),COUNT(DISTINCT a.id),COUNT(s.genre),MIN(lh.listened_at),MAX(lh.id)
FROM listen_history lh LEFT JOIN songs s ON s.id=lh.song_id LEFT JOIN albums a ON a.id=s.album_id
WHERE lh.user_id=2 AND lh.listened_at>='2025-03-01' AND lh.listened_at<'2025-03-31'
SQL;
$where = " FROM listen_history lh WHERE lh.user_id=2 AND lh.listened_at>='2025-03-01' AND lh.listened_at<'2025-03-31'";
if (is_file(__DIR__ . '/ListeningInsightsBaseline.fixture.php')) require __DIR__ . '/ListeningInsightsBaseline.fixture.php';
$plan = static function (PDO $db, string $query): array {
    return array_map(static fn ($row) => array_intersect_key($row, array_flip(['table','type','key','rows','Extra'])),
        $db->query('EXPLAIN '.$query)->fetchAll());
};
foreach ([10000,100000,500000,1000000] as $size) {
    $db->exec('DELETE FROM listen_history WHERE user_id=2');
    $db->exec("INSERT INTO listen_history(user_id,song_id,listened_at)
        SELECT 2,1+MOD(number,4),TIMESTAMPADD(SECOND,MOD(number*7919,15552000),'2025-01-01')
        FROM (SELECT a.n+b.n*10+c.n*100+d.n*1000+e.n*10000+f.n*100000 number
        FROM bench_digits a CROSS JOIN bench_digits b CROSS JOIN bench_digits c CROSS JOIN bench_digits d CROSS JOIN bench_digits e CROSS JOIN bench_digits f) n
        WHERE number<$size");
    $expected = (int)$db->query('SELECT COUNT(*)'.$where)->fetchColumn();
    $before = $plan($db, $baseline);
    $beforeReport = null;
    if (class_exists('ListeningInsightsBaseline')) {
        $baselineModel = new ListeningInsightsBaseline($db);
        $samples = [];
        for ($i=0;$i<7;$i++) {
            unset($_SESSION['_listening_calendar']);
            $clock=hrtime(true);
            $old=$baselineModel->stats(2,$start,$end,$zone,'day');
            $samples[]=(hrtime(true)-$clock)/1e6;
            if ((int)$old['summary']['plays'] !== $expected) throw new RuntimeException('Baseline count mismatch');
        }
        sort($samples);
        $beforeReport = ['p50'=>round($samples[3],1),'p95'=>round($samples[6],1),'queries'=>9];
    }
    $db->exec('ALTER TABLE listen_history ADD INDEX vb_history_period (user_id,listened_at,id,song_id),
        ADD INDEX vb_history_track (user_id,song_id,listened_at)');
    $db->query('ANALYZE TABLE listen_history')->fetchAll();
    $after = $plan($db, 'SELECT lh.id,lh.song_id'.$where.' ORDER BY listened_at DESC,id DESC LIMIT 20');
    $model = new ListeningInsights($db);
    $report = [];
    foreach (['cold','warm'] as $mode) {
        $samples = []; $beforeCount = $model->queryCount();
        for ($i=0;$i<7;$i++) {
            if ($mode === 'cold') unset($_SESSION['_listening_calendar']);
            $clock = hrtime(true);
            $result = $model->stats(2,$start,$end,$zone,'day');
            $samples[] = (hrtime(true)-$clock)/1e6;
            if ((int)$result['summary']['plays'] !== $expected || count($result['tracks']) > 4) throw new RuntimeException('Incorrect aggregate');
        }
        sort($samples);
        $report[$mode] = ['p50'=>round($samples[3],1),'p95'=>round($samples[6],1),'queries'=>($model->queryCount()-$beforeCount)/7];
    }
    $clock=hrtime(true);
    if (count($model->history(2,'',$start,$end,2)['rows']) !== min(20,max(0,$expected-20))) throw new RuntimeException('Incorrect pagination');
    echo 'BENCH ' . json_encode(['rows'=>$size,'periodRows'=>$expected,'baseline'=>$beforeReport,'aggregate'=>$report,
        'historyMs'=>round((hrtime(true)-$clock)/1e6,1), 'before'=>$before,'after'=>$after],JSON_THROW_ON_ERROR).PHP_EOL;
    if (!$db->query("SHOW INDEX FROM listen_history WHERE Key_name='vb_history_user_fk_restore'")->fetch()) {
        $db->exec('ALTER TABLE listen_history ADD INDEX vb_history_user_fk_restore(user_id)');
    }
    $db->exec('ALTER TABLE listen_history DROP INDEX vb_history_period,DROP INDEX vb_history_track');
}
