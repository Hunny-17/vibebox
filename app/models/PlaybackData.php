<?php

require_once __DIR__ . '/../../core/Model.php';

final class PlaybackData extends Model
{
    public const SOURCES = ['library', 'queue', 'playlist', 'radio', 'repeat', 'resume', 'restored'];
    private const RETENTION = 90 * 86400;

    public function available(): bool
    {
        try {
            $this->db->query('SELECT revision FROM vb_listening_preferences WHERE 1=0');
            $this->db->query('SELECT a.sequence_no, b.end_ms, c.position_ms FROM vb_playback_sessions a
                JOIN vb_playback_intervals b JOIN vb_resume_positions c WHERE 1=0');
            return true;
        } catch (PDOException $error) {
            if ($error->getCode() === '42S02' || $error->getCode() === '42S22') return false;
            throw $error;
        }
    }

    private function sql(string $sql, array $args): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function preferences(int $uid, bool $lock = false): array
    {
        if ($lock) $this->sql('INSERT IGNORE INTO vb_listening_preferences(user_id) VALUES (?)', [$uid]);
        $defaults = ['save_history' => 1, 'save_sessions' => 0, 'save_resume' => 0, 'revision' => 1, 'pruned_at' => 0];
        try {
            return $this->sql('SELECT * FROM vb_listening_preferences WHERE user_id=?' . ($lock ? ' FOR UPDATE' : ''), [$uid])->fetch() ?: $defaults;
        } catch (PDOException $error) {
            if (!$lock && $error->getCode() === '42S02') return $defaults;
            throw $error;
        }
    }

    public function change(int $uid, string $action, array $input = []): int
    {
        $this->db->beginTransaction();
        $deleted = 0;
        try {
            $old = $this->preferences($uid, true);
            $this->sql('UPDATE vb_listening_preferences SET revision=revision+1 WHERE user_id=?', [$uid]);
            if ($action === 'preferences') {
                $this->sql('UPDATE vb_listening_preferences SET save_history=?,save_sessions=?,save_resume=? WHERE user_id=?',
                    [(int) isset($input['history']), (int) isset($input['sessions']), (int) isset($input['resume']), $uid]);
                if (!isset($input['resume'])) $this->sql('UPDATE vb_playback_sessions SET last_position_ms=NULL WHERE user_id=?', [$uid]);
            }
            if (in_array($action, ['history', 'sessions'], true)) {
                $this->sql('DELETE FROM vb_playback_sessions WHERE user_id=?', [$uid]);
            }
            if ($action === 'history' || $action === 'resume') {
                $this->sql('DELETE FROM vb_resume_positions WHERE user_id=?', [$uid]);
                $this->sql('UPDATE vb_playback_sessions SET last_position_ms=NULL WHERE user_id=?', [$uid]);
            }
            if ($action === 'resume-one') {
                $song = (int) ($input['song'] ?? 0);
                $this->sql('DELETE FROM vb_resume_positions WHERE user_id=? AND song_id=?', [$uid, $song]);
                $this->sql('UPDATE vb_playback_sessions SET last_position_ms=NULL WHERE user_id=? AND song_id=?', [$uid, $song]);
            }
            if ($action === 'history') $deleted = $this->sql('DELETE FROM listen_history WHERE user_id=?', [$uid])->rowCount();
            if ($action === 'history' || ($action === 'preferences' && (bool) $old['save_history'] !== isset($input['history']))) {
                $this->sql('DELETE FROM api_listen_tickets WHERE user_id=?', [$uid]);
            }
            $this->db->commit();
            return $deleted;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function allowQualifiedWrite(int $uid, ?int $revision, callable $write): ?bool
    {
        if (!$this->available()) return $write();
        $owns = !$this->db->inTransaction();
        if ($owns) $this->db->beginTransaction();
        try {
            $prefs = $this->preferences($uid, true);
            $result = $prefs['save_history'] && ($revision === null || $revision === (int) $prefs['revision']) ? $write() : null;
            if ($owns) $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($owns) $this->db->rollBack();
            throw $error;
        }
    }

    public static function validEvent(mixed $event): bool
    {
        if (!is_array($event) || !is_string($event['id'] ?? null) || !preg_match('/^[0-9a-f]{32}$/D', $event['id'])) return false;
        foreach (['song', 'seq', 'start', 'end', 'content', 'position', 'duration', 'source', 'outcome'] as $key) {
            if (!is_int($event[$key] ?? null) || $event[$key] < 0) return false;
        }
        $span = $event['end'] - $event['start'];
        return $event['song'] > 0 && $event['song'] <= 2147483647 && $event['seq'] >= 1 && $event['seq'] <= 10000
            && $span >= 0 && $span <= 20000 && $event['content'] <= $span * 4 + 150
            && ($span > 0 || ($event['content'] === 0 && $event['outcome'] > 0))
            && $event['position'] <= $event['duration'] && $event['duration'] <= 86400000
            && $event['source'] < count(self::SOURCES) && $event['outcome'] <= 3;
    }

    public function accept(int $uid, int $revision, int $issued, array $events, int $now): ?array
    {
        $this->db->beginTransaction();
        try {
            $prefs = $this->preferences($uid, true);
            if ((int) $prefs['revision'] !== $revision || (!$prefs['save_sessions'] && !$prefs['save_resume'])) {
                $this->db->rollBack();
                return null;
            }
            if ((int) $prefs['pruned_at'] < intdiv($now, 1000) - 86400) {
                $cutoff = $now - self::RETENTION * 1000;
                $sessions = $this->sql('DELETE FROM vb_playback_sessions WHERE user_id=? AND
                    (updated_ms<? OR (deck_ms=0 AND updated_ms<?)) ORDER BY updated_ms LIMIT 100',
                    [$uid, $cutoff, $now - 7200000])->rowCount();
                $resume = $this->sql('DELETE FROM vb_resume_positions WHERE user_id=? AND updated_ms<?
                    ORDER BY updated_ms LIMIT 100', [$uid, $cutoff])->rowCount();
                // Let active accounts drain a backlog without pruning on every batch.
                $next = ($sessions === 100 || $resume === 100) ? 300 : 86400;
                $this->sql('UPDATE vb_listening_preferences SET pruned_at=? WHERE user_id=?',
                    [intdiv($now, 1000) - 86400 + $next, $uid]);
            }
            $results = [];
            foreach ($events as $e) {
                $results[] = $this->event($uid, $prefs, $e, $issued, $now);
            }
            $this->db->commit();
            return $results;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function event(int $uid, array $prefs, array $e, int $issued, int $now): string
    {
        $id = hex2bin($e['id']);
        $args = [$uid, $id];
        $session = $this->sql('SELECT * FROM vb_playback_sessions WHERE user_id=? AND playback_id=? FOR UPDATE', $args)->fetch();
        if ($session && (int) $session['song_id'] !== $e['song']) return 'track';
        $sequence = (int) ($session['sequence_no'] ?? 0);
        if ($e['seq'] <= $sequence) return 'duplicate';
        if ($e['start'] < $issued - 1000 || $e['start'] < $now - 120000 || $e['end'] > $now) return 'clock';
        if ($e['seq'] !== $sequence + 1) return 'gap';
        if ($session && ($session['outcome'] || $e['start'] < (int) $session['last_end_ms']
            || $e['source'] !== (int) $session['source'])) return 'overlap';
        $song = $this->sql('SELECT duration FROM songs WHERE id=?', [$e['song']])->fetch();
        if (!$song) return 'track';
        $span = $e['end'] - $e['start'];
        if ($span < 0 || ($span === 0 && $e['outcome'] === 0)) return 'clock';
        $end = $e['start'] + $span;
        $position = $e['position'];
        $catalog = (int) $song['duration'] * 1000;
        $validPosition = $catalog > 0 && abs($e['duration'] - $catalog) <= max(2000, $catalog * 0.02);
        $completed = $e['outcome'] === 1 && $validPosition && $position >= max(0, $e['duration'] - 2000);
        $outcome = $e['outcome'] === 1 && !$completed ? 3 : $e['outcome'];
        if (!$session) {
            $this->sql('INSERT INTO vb_playback_sessions(user_id,playback_id,song_id,opened_ms,updated_ms,source) VALUES (?,?,?,?,?,?)',
                [$uid, $id, $e['song'], $e['start'], $end, $e['source']]);
        }
        $saveSession = (bool) $prefs['save_sessions'];
        $this->sql('UPDATE vb_playback_sessions SET updated_ms=?,sequence_no=?,last_end_ms=?,last_position_ms=?,deck_ms=deck_ms+?,
            content_ms=content_ms+?,outcome=? WHERE user_id=? AND playback_id=?',
            [$end, $e['seq'], $end, $prefs['save_resume'] && $validPosition ? $position : null, $saveSession ? $span : 0,
                $saveSession ? min($e['content'], 4 * $span) : 0, $saveSession ? $outcome : ($outcome ? 3 : 0), $uid, $id]);
        if ($saveSession && $span > 0) {
            $merged = 0;
            if ($session && (int) $session['last_end_ms'] === $e['start']) {
                $merged = $this->sql('UPDATE vb_playback_intervals SET end_ms=? WHERE user_id=? AND playback_id=? AND end_ms=?
                    ORDER BY start_ms DESC LIMIT 1', [$end, $uid, $id, $e['start']])->rowCount();
            }
            if (!$merged) $this->sql('INSERT INTO vb_playback_intervals VALUES (?,?,?,?)', [$uid, $id, $e['start'], $end]);
        }
        if ($prefs['save_resume'] && $validPosition) {
            if ($completed || ($span > 0 && $position >= $e['duration'] - 5000)) {
                $this->sql('DELETE FROM vb_resume_positions WHERE user_id=? AND song_id=? AND updated_ms<=?', [$uid, $e['song'], $end]);
            } elseif ($position >= 5000 && $span > 0) {
                $last = $this->sql('SELECT updated_ms FROM vb_resume_positions WHERE user_id=? AND song_id=?', [$uid, $e['song']])->fetchColumn();
                if ($last === false || $end >= (int) $last) {
                    $this->sql('INSERT INTO vb_resume_positions VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE
                        position_ms=VALUES(position_ms),duration_ms=VALUES(duration_ms),updated_ms=VALUES(updated_ms)',
                        [$uid, $e['song'], $position, $e['duration'], $end]);
                }
            }
        }
        return 'ok';
    }

    public function resume(int $uid, ?int $song = null): array
    {
        if (!$this->preferences($uid)['save_resume']) return [];
        return $this->sql('SELECT s.id,s.title,s.artist,s.file_path,s.cover_path,p.position_ms,p.duration_ms
            FROM vb_resume_positions p JOIN songs s ON s.id=p.song_id WHERE p.user_id=? AND p.updated_ms>?
            AND s.duration>0 AND ABS(s.duration*1000-p.duration_ms)<=GREATEST(2000,s.duration*20)
            AND p.position_ms < LEAST(p.duration_ms,s.duration*1000)-5000' . ($song ? ' AND s.id=?' : '') .
            ' ORDER BY p.updated_ms DESC LIMIT 6',
            [$uid, (time() - self::RETENTION) * 1000, ...($song ? [$song] : [])])->fetchAll();
    }

    public function summary(int $uid, ?DateTimeImmutable $start, DateTimeImmutable $end): ?array
    {
        $from = max((time() - self::RETENTION) * 1000, ($start?->getTimestamp() ?? 0) * 1000);
        $to = $end->getTimestamp() * 1000;
        if (!$this->preferences($uid)['save_sessions']) return null;
        $rows = $this->sql('SELECT start_ms,end_ms FROM vb_playback_intervals WHERE user_id=? AND start_ms<? AND end_ms>?
            ORDER BY start_ms,end_ms', [$uid, $to, $from]);
        $wall = $deck = $last = 0;
        $first = null;
        while ($row = $rows->fetch()) {
            $a = max($from, (int) $row['start_ms']);
            $b = min($to, (int) $row['end_ms']);
            $first ??= $a;
            $wall += max(0, $b - max($a, $last));
            $deck += $b - $a;
            $last = max($last, $b);
        }
        if (!$wall) return null;
        $sessions = $this->sql('SELECT source,outcome,COUNT(*) AS count FROM vb_playback_sessions
            WHERE user_id=? AND opened_ms>=? AND opened_ms<? AND deck_ms>0 GROUP BY source,outcome',
            [$uid, $from, $to])->fetchAll();
        $sources = [];
        $completed = $skipped = $final = 0;
        foreach ($sessions as $row) {
            $sources[self::SOURCES[$row['source']]] = ($sources[self::SOURCES[$row['source']]] ?? 0) + (int) $row['count'];
            if ((int) $row['outcome'] === 1) $completed += (int) $row['count'];
            if ((int) $row['outcome'] === 2) $skipped += (int) $row['count'];
            if (in_array((int) $row['outcome'], [1, 2], true)) $final += (int) $row['count'];
        }
        return compact('wall', 'deck', 'first', 'completed', 'skipped', 'final', 'sources');
    }
}
