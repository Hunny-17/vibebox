<?php

require_once __DIR__ . '/../core/ListeningPeriod.php';
require_once __DIR__ . '/../app/models/ListeningInsights.php';

function expectListening(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) throw new RuntimeException($label);
}

$bangkok = new DateTimeZone('Asia/Bangkok');
$ny = new DateTimeZone('America/New_York');
$utc = new DateTimeZone('UTC');
expectListening(ListeningPeriod::zone('Etc/GMT+7')?->getName(), 'Etc/GMT+7', 'IANA aliases accepted');
expectListening(ListeningPeriod::zone('+08:00'), null, 'Only IANA zones accepted');
expectListening(ListeningPeriod::date('2025-02-29', $utc), null, 'Invalid leap date rejected');
expectListening(ListeningPeriod::date('2024-02-29', $utc)?->format('Y-m-d'), '2024-02-29', 'Leap date accepted');
$fixed = new DateTimeImmutable('2025-01-02T18:00:00', $bangkok);
[$start, $end] = ListeningPeriod::dashboard('year', $fixed);
expectListening($start->setTimezone($utc)->format('Y-m-d H:i:s'), '2024-12-31 17:00:00', 'Local year boundary');
expectListening($end->format('Y-m-d'), '2025-01-03', 'End is tomorrow exclusive');
[$start, $end] = ListeningPeriod::dashboard('7', $fixed);
expectListening($start->format('Y-m-d'), '2024-12-27', 'Seven local calendar dates');
[$start, $end] = ListeningPeriod::wrapped('2024', $fixed);
expectListening($end->format('Y-m-d'), '2025-01-01', 'Wrapped year excludes next year');
[$start, $end] = ListeningPeriod::wrapped('2024-02', $fixed);
expectListening($end->format('Y-m-d'), '2024-03-01', 'Wrapped leap month excludes next month');
[$start, $end] = ListeningPeriod::wrapped('2024-03', $fixed->setTimezone($ny));
expectListening($end->getTimestamp() - $start->getTimestamp(), 31 * 86400 - 3600, 'Local calendar span accounts for DST');
echo "PASS Calendar parsing and inclusive/exclusive local boundaries\n";

// The caller must provide a disposable schema; no application config is loaded.
if (!getenv('QA_FIXTURE_DB_PORT')) exit(0);
$port = (int) getenv('QA_FIXTURE_DB_PORT');
if ($port < 1024) throw new RuntimeException('A disposable non-default MariaDB port is required.');
$db = new PDO('mysql:host=127.0.0.1;port=' . $port . ';dbname=vb_player24_fixture;charset=utf8mb4',
    'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false]);
$model = new ListeningInsights($db);
$db->exec("SET time_zone='+00:00'");
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at) VALUES
    (3,1,'2024-03-10 06:55:00'),(3,1,'2024-03-10 07:05:00'),
    (3,1,'2024-11-03 05:55:00'),(3,2,'2024-11-03 06:05:00')");
$stats = $model->stats(3, new DateTimeImmutable('2024-01-01',$ny), new DateTimeImmutable('2025-01-01',$ny), $ny, 'month');
$hours = array_column($stats['heatmap'], 'plays', 'hour');
expectListening((int) $hours[1], 3, 'Repeated DST hour aggregates both offsets');
expectListening((int) $hours[3], 1, 'Spring time uses new UTC offset');
expectListening((int) $stats['summary']['plays'], 4, 'Only current user events');
$db->exec('SET FOREIGN_KEY_CHECKS=0');
$db->exec("INSERT INTO listen_history(user_id,song_id,listened_at) VALUES (3,99999,'2024-01-01 16:00:00')");
$db->exec('SET FOREIGN_KEY_CHECKS=1');
$rows = $model->history(3, '', null, null, 1)['rows'];
expectListening(end($rows)['song_id'], null, 'Orphan history leaves no playable song ID');
echo "PASS SQL aggregation across DST and missing catalog rows\n";

$db->exec('CREATE TEMPORARY TABLE scale_digits(n INT PRIMARY KEY)');
$db->exec('INSERT INTO scale_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$db->exec("INSERT INTO listen_history (user_id,song_id,listened_at)
    SELECT 2, 1 + MOD(a.n*10+b.n, 4),
        TIMESTAMPADD(MINUTE, a.n+b.n*10+c.n*100+d.n*1000+e.n*10000, '2025-01-01 00:00:00')
    FROM scale_digits a CROSS JOIN scale_digits b CROSS JOIN scale_digits c CROSS JOIN scale_digits d CROSS JOIN scale_digits e");
$start = new DateTimeImmutable('2025-02-01',$utc);
$end = new DateTimeImmutable('2025-03-01',$utc);
$clock = hrtime(true);
$stats = $model->stats(2, $start, $end, $utc,'day');
$elapsed = round((hrtime(true) - $clock) / 1e6, 1);
expectListening((int) $stats['summary']['plays'], 40320, 'Period count on 100k fixture rows');
expectListening(count($stats['activity']), 28, 'Only aggregate buckets reach client');
expectListening(count($model->history(2,'',null,null,2)['rows']), 20, 'History returns only 20 detail rows');
$plan = $db->query("EXPLAIN SELECT COUNT(*) FROM listen_history WHERE user_id = 2
    AND listened_at >= '2025-02-01 00:00:00' AND listened_at < '2025-03-01 00:00:00'")->fetch();
echo 'QUERY_PROFILE ' . json_encode(['fixtureRows' => 100000, 'uncachedMs' => $elapsed,
    'access' => $plan['type'], 'key' => $plan['key'], 'estimatedRows' => $plan['rows']], JSON_THROW_ON_ERROR) . PHP_EOL;
