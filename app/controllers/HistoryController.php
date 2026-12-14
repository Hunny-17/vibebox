<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/ListenHistory.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../core/ListeningPeriod.php';
require_once __DIR__ . '/../models/ListeningInsights.php';
require_once __DIR__ . '/../models/PlaybackData.php';

class HistoryController extends Controller
{
    public function start(): void
    {
        $this->validateCsrf();
        $prefs = (new PlaybackData($this->db))->preferences($this->currentUserId());
        if (!$prefs['save_history']) $this->json(['ok' => false, 'disabled' => true]);
        if (RateLimiter::isLimited('history_start', 120, 60)) {
            $this->json(['ok' => false, 'error' => 'Too many requests'], 429);
        }

        $songId = (int) ($_POST['song_id'] ?? 0);
        $stmt = $this->db->prepare('SELECT id, duration FROM songs WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $songId]);
        $song = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$song) $this->json(['ok' => false, 'error' => 'Song not found'], 404);

        $duration = max(0, (int) ($song['duration'] ?? 0));
        $threshold = $duration > 0 ? min(30, max(1, (int) ceil($duration * 0.5))) : 30;
        $ticket = bin2hex(random_bytes(24));
        $_SESSION['_listen_tickets'][$ticket] = [
            'song_id' => $songId,
            'started_at' => time(),
            'threshold' => $threshold,
            'revision' => (int) $prefs['revision'],
        ];
        if (count($_SESSION['_listen_tickets']) > 20) {
            $_SESSION['_listen_tickets'] = array_slice($_SESSION['_listen_tickets'], -20, null, true);
        }
        $this->json(['ok' => true, 'ticket' => $ticket, 'threshold' => $threshold]);
    }

    public function index(): void
    {
        $zone = $this->timezone();
        $search = mb_substr(trim($this->param('q')), 0, 100);
        $start = ListeningPeriod::date($this->param('from'), $zone);
        $last = ListeningPeriod::date($this->param('to'), $zone);
        $error = ($this->param('from') !== '' && !$start) || ($this->param('to') !== '' && !$last)
            || ($start && $last && $start > $last);
        $results = $error ? ['rows' => [], 'total' => 0, 'page' => 1]
            : (new ListeningInsights($this->db))->history($this->currentUserId(), $search, $start, $last?->modify('+1 day'), (int) $this->param('page', '1'));
        $this->view('history/index', [
            'title' => 'Listening History', 'section' => 'history', 'zone' => $zone,
            'history' => $results['rows'], 'page' => $results['page'], 'totalPages' => (int) ceil($results['total'] / 20),
            'search' => $search, 'from' => $start?->format('Y-m-d') ?? '', 'to' => $last?->format('Y-m-d') ?? '', 'filterError' => $error,
        ]);
    }

    public function insights(): void
    {
        $zone = $this->timezone();
        $now = new DateTimeImmutable('now', $zone);
        $ranges = ['7' => '7 days', '30' => '30 days', '90' => '90 days', 'year' => 'This year', 'all' => 'All time'];
        $range = $this->param('range', '30');
        if (!array_key_exists($range, $ranges)) $range = '30';
        [$start, $end] = ListeningPeriod::dashboard($range, $now);
        $bucket = in_array($range, ['year', 'all'], true) ? 'month' : 'day';
        $stats = (new ListeningInsights($this->db))->stats($this->currentUserId(), $start, $end, $zone, $bucket);
        $playback = new PlaybackData($this->db);
        $available = $playback->available();
        $measured = $available ? $playback->summary($this->currentUserId(), $start, $end) : null;
        $resumable = $available ? $playback->resume($this->currentUserId()) : [];
        $this->view('history/insights', compact('zone', 'ranges', 'range', 'stats', 'start', 'end', 'bucket', 'measured', 'resumable') +
            ['title' => 'Listening Insights', 'section' => 'insights']);
    }

    public function wrapped(): void
    {
        $zone = $this->timezone();
        $now = new DateTimeImmutable('now', $zone);
        $mode = $this->param('mode') === 'year' ? 'year' : 'month';
        $chosen = $mode === 'year' ? $this->param('year', $now->format('Y')) : $this->param('month', $now->format('Y-m'));
        if (!preg_match($mode === 'year' ? '/^\d{4}$/D' : '/^\d{4}-\d{2}$/D', $chosen)) $chosen = $now->format($mode === 'year' ? 'Y' : 'Y-m');
        [$start, $end, $period, $mode] = ListeningPeriod::wrapped($chosen, $now);
        $stats = (new ListeningInsights($this->db))->stats($this->currentUserId(), $start, $end, $zone, $mode === 'year' ? 'month' : 'day');
        $playback = new PlaybackData($this->db);
        $measured = $playback->available() ? $playback->summary($this->currentUserId(), $start, $end) : null;
        $this->view('history/wrapped', compact('zone', 'now', 'start', 'period', 'mode', 'stats', 'measured') +
            ['title' => 'Vibebox Wrapped', 'section' => 'wrapped']);
    }

    private function param(string $name, string $fallback = ''): string
    {
        return is_string($_GET[$name] ?? null) ? $_GET[$name] : $fallback;
    }

    private function timezone(): DateTimeZone
    {
        header('Cache-Control: private, no-store');
        $zone = ListeningPeriod::zone($_GET['tz'] ?? null);
        if ($zone) $_SESSION['_listening_timezone'] = $zone->getName();
        return $zone ?? ListeningPeriod::zone($_SESSION['_listening_timezone'] ?? null) ?? new DateTimeZone('UTC');
    }

    public function track(): void
    {
        $this->validateCsrf();

        if (RateLimiter::isLimited('history_track', 60, 60)) {
            $this->json(['ok' => false, 'error' => 'Too many requests'], 429);
        }

        $songId = (int) ($_POST['song_id'] ?? 0);
        $ticket = (string) ($_POST['ticket'] ?? '');
        $listen = $_SESSION['_listen_tickets'][$ticket] ?? null;
        if (!$listen || (int) $listen['song_id'] !== $songId || time() - (int) $listen['started_at'] > 7200) {
            $this->json(['ok' => false, 'error' => 'Invalid listening session'], 422);
        }
        $prefs = (new PlaybackData($this->db))->preferences($this->currentUserId());
        if (!$prefs['save_history'] || (int) $prefs['revision'] !== ($listen['revision'] ?? 1)) {
            unset($_SESSION['_listen_tickets'][$ticket]);
            $this->json(['ok' => false, 'disabled' => true]);
        }
        if ((time() - (int) $listen['started_at']) < (int) $listen['threshold']) {
            $this->json(['ok' => false, 'error' => 'Listening threshold not reached'], 425);
        }

        $historyModel = new ListenHistory($this->db);
        try {
            $counted = (new PlaybackData($this->db))->allowQualifiedWrite($this->currentUserId(), (int) ($listen['revision'] ?? 1),
                fn () => $historyModel->addIfNotRecent($this->currentUserId(), $songId, 60));
        } catch (PDOException $e) {
            ErrorHandler::log('HISTORY', 'Listen write failed; ticket retained for retry.');
            $this->json(['ok' => false, 'error' => 'Could not save listening history'], 500);
        }
        unset($_SESSION['_listen_tickets'][$ticket]);
        if ($counted === null) $this->json(['ok' => false, 'disabled' => true]);
        $this->json(['ok' => true, 'counted' => $counted]);
    }

    public function clear(): void
    {
        $this->validateCsrf();
        $playback = new PlaybackData($this->db);
        if ($playback->available()) $playback->change($this->currentUserId(), 'history');
        else (new ListenHistory($this->db))->clearByUser($this->currentUserId());
        unset($_SESSION['_listen_tickets'], $_SESSION['_listening_calendar'], $_SESSION['_vb_playback_grant']);
        Flash::success('Listening history cleared.');
        $this->redirect('/history');
    }

    public function remove(): void
    {
        $this->validateCsrf();
        $id = filter_input(INPUT_POST, 'history_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id && (new ListenHistory($this->db))->removeByUser($this->currentUserId(), $id)) {
            unset($_SESSION['_listening_calendar']);
            Flash::success('Listen removed from history.');
        }
        $this->redirect('/history');
    }
}
