<?php

require_once __DIR__ . '/../../core/Model.php';

final class ListeningInsights extends Model
{
    private const JOIN = ' FROM listen_history lh LEFT JOIN songs s ON s.id = lh.song_id ';
    private int $queryCount = 0;

    public function queryCount(): int { return $this->queryCount; }

    private function query(string $sql, array $params): PDOStatement
    {
        $this->queryCount++;
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    private function scope(int $userId, ?DateTimeImmutable $start, ?DateTimeImmutable $end): array
    {
        $sql = ' WHERE lh.user_id = :uid';
        $args = ['uid' => $userId];
        foreach ([['>=', 'start', $start], ['<', 'end', $end]] as [$op, $key, $date]) {
            if (!$date) continue;
            $sql .= " AND lh.listened_at $op FROM_UNIXTIME(:$key)";
            $args[$key] = $date->getTimestamp();
        }
        return [$sql, $args];
    }

    public function history(int $userId, string $search, ?DateTimeImmutable $start, ?DateTimeImmutable $end, int $page): array
    {
        [$where, $args] = $this->scope($userId, $start, $end);
        if ($search !== '') {
            $where .= " AND (s.title LIKE :title ESCAPE '!' OR s.artist LIKE :artist ESCAPE '!')";
            $args['title'] = $args['artist'] = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $total = (int) $this->query('SELECT COUNT(*)' . ($search === '' ? ' FROM listen_history lh' : self::JOIN) . $where, $args)->fetchColumn();
        $page = min(max(1, $page), max(1, (int) ceil($total / 20)));
        $rows = $this->query('SELECT lh.id, lh.listened_at, UNIX_TIMESTAMP(lh.listened_at) AS listened_epoch,
                s.id AS song_id, s.title, s.artist, s.file_path, s.cover_path, s.duration'
            . self::JOIN . $where . ' ORDER BY lh.listened_at DESC, lh.id DESC LIMIT 20 OFFSET :offset',
            $args + ['offset' => ($page - 1) * 20])->fetchAll();
        return compact('rows', 'total', 'page');
    }

    private function localDateSql(DateTimeZone $zone, int $first, int $last): string
    {
        $epoch = 'UNIX_TIMESTAMP(lh.listened_at)';
        $transitions = $zone->getTransitions($first, max($first + 1, $last));
        if (!$transitions) {
            $offset = $zone->getOffset(new DateTimeImmutable('@' . $first));
        } else {
            $base = array_shift($transitions);
            $offset = (string) (int) $base['offset'];
            if ($transitions) {
                $case = 'CASE';
                foreach (array_reverse($transitions) as $step) $case .= ' WHEN ' . $epoch . ' >= ' . (int) $step['ts'] . ' THEN ' . (int) $step['offset'];
                $offset = $case . ' ELSE ' . $offset . ' END';
            }
        }
        return "TIMESTAMPADD(SECOND, $epoch + ($offset), '1970-01-01 00:00:00')";
    }

    public function stats(int $userId, ?DateTimeImmutable $start, DateTimeImmutable $end, DateTimeZone $zone, string $bucket): array
    {
        [$where, $args] = $this->scope($userId, $start, $end);
        $summary = $this->query("SELECT COALESCE(SUM(g.plays),0) AS plays, COUNT(*) AS tracks,
            COUNT(DISTINCT NULLIF(TRIM(s.artist),'')) AS artists, COUNT(DISTINCT a.id) AS albums,
            COALESCE(SUM(IF(NULLIF(TRIM(s.genre),'') IS NULL,0,g.plays)),0) AS genre_plays,
            UNIX_TIMESTAMP(MIN(g.first_at)) AS first_epoch, COALESCE(MAX(g.last_id),0) AS last_id
            FROM (SELECT lh.song_id,COUNT(*) AS plays,MIN(lh.listened_at) AS first_at,MAX(lh.id) AS last_id
            FROM listen_history lh" . $where . ' GROUP BY lh.song_id) g
            LEFT JOIN songs s ON s.id=g.song_id LEFT JOIN albums a ON a.id=s.album_id', $args)->fetch();
        $out = ['summary' => $summary, 'tracks' => [], 'artists' => [], 'albums' => [], 'genres' => [],
            'activity' => [], 'heatmap' => [], 'peakDay' => null, 'peakHour' => null, 'discovered' => null];
        if (!(int) $summary['plays']) return $out;

        // Cache only this session's temporal summaries, keyed by the live row count and newest ID.
        // Metadata rankings are queried fresh so catalog edits are reflected immediately.
        $key = hash('sha256', json_encode([$userId, $zone->getName(), $args['start'] ?? null, $args['end'], $bucket,
            $summary['plays'], $summary['last_id']]));
        $cached = $_SESSION['_listening_calendar'] ?? null;
        if (is_array($cached) && ($cached['key'] ?? null) === $key && ($cached['until'] ?? 0) >= time()) {
            $out = array_replace($out, $cached['value']);
        } else {
            $date = $this->localDateSql($zone, (int) ($summary['first_epoch'] ?? 0), $end->getTimestamp());
            $temporal = $this->query("SELECT DATE_FORMAT($date, '%Y-%m-%d') AS local_day, HOUR($date) AS local_hour,
                WEEKDAY($date) AS local_weekday, COUNT(*) AS plays"
                . ' FROM listen_history lh' . $where . ' GROUP BY local_day, local_hour, local_weekday HAVING local_day IS NOT NULL ORDER BY local_day', $args);
            $days = $months = $hours = $heat = [];
            while ($row = $temporal->fetch()) {
                $day = $row['local_day']; $hour = (int) $row['local_hour']; $plays = (int) $row['plays'];
                $weekday = (int) $row['local_weekday'];
                $days[$day] = ($days[$day] ?? 0) + $plays;
                $month = substr($day, 0, 7);
                $months[$month] = ($months[$month] ?? 0) + $plays;
                $hours[$hour] = ($hours[$hour] ?? 0) + $plays;
                $index = $weekday * 24 + $hour;
                $heat[$index] = ($heat[$index] ?? 0) + $plays;
            }
            foreach (array_slice($bucket === 'month' ? $months : $days, -90, null, true) as $label => $plays) {
                $out['activity'][] = ['bucket' => $label, 'plays' => $plays];
            }
            foreach ($heat as $index => $plays) $out['heatmap'][] = ['weekday'=>intdiv($index,24), 'hour'=>$index%24, 'plays'=>$plays];
            if ($days) $out['peakDay'] = ['day'=>array_search(max($days), $days, true), 'plays'=>max($days)];
            ksort($hours);
            if ($hours) $out['peakHour'] = array_search(max($hours), $hours, true);
            if ($start) {
                $out['discovered'] = (int) $this->query('SELECT COUNT(*) FROM (
                    SELECT MIN(lh.listened_at) AS first_seen FROM listen_history lh
                    WHERE lh.user_id = :uid AND lh.listened_at < FROM_UNIXTIME(:end)
                    GROUP BY lh.song_id HAVING first_seen >= FROM_UNIXTIME(:start)
                ) discoveries', $args)->fetchColumn();
            } else {
                $out['discovered'] = (int) $summary['tracks'];
            }
            $_SESSION['_listening_calendar'] = ['key' => $key, 'until' => time() + 45,
                'value' => array_intersect_key($out, array_flip(['activity', 'heatmap', 'peakDay', 'peakHour', 'discovered']))];
        }
        $collections = "WITH grouped AS (SELECT lh.song_id, COUNT(*) AS plays FROM listen_history lh" . $where .
            " GROUP BY lh.song_id), catalog AS (
              SELECT s.id, s.title, s.artist, s.genre, a.id AS album_id, a.title AS album_title,
                a.artist AS album_artist, g.plays
              FROM grouped g JOIN songs s ON s.id=g.song_id LEFT JOIN albums a ON a.id=s.album_id)
            (SELECT 'tracks' AS kind,id,title AS label,artist AS detail,plays FROM catalog ORDER BY plays DESC,title,id LIMIT 5)
            UNION ALL
            (SELECT 'artists',NULL,TRIM(artist),NULL,SUM(plays) plays FROM catalog
              WHERE NULLIF(TRIM(artist),'') IS NOT NULL GROUP BY TRIM(artist) ORDER BY plays DESC,TRIM(artist) LIMIT 5)
            UNION ALL
            (SELECT 'albums',album_id,album_title,album_artist,SUM(plays) plays FROM catalog
              WHERE album_id IS NOT NULL GROUP BY album_id,album_title,album_artist ORDER BY plays DESC,album_title,album_id LIMIT 5)
            UNION ALL
            (SELECT 'genres',NULL,TRIM(genre),NULL,SUM(plays) plays FROM catalog
              WHERE NULLIF(TRIM(genre),'') IS NOT NULL GROUP BY TRIM(genre) ORDER BY plays DESC,TRIM(genre) LIMIT 5)";
        // MariaDB can materialize each CTE reference separately; group the summary before joining as well.
        foreach ($this->query($collections, $args) as $rank) $out[$rank['kind']][] = $rank;
        return $out;
    }
}
