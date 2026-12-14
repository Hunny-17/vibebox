<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../models/PlaybackData.php';

final class PlaybackDataController extends Controller
{
    public function settings(): void
    {
        header('Cache-Control: private, no-store');
        $model = new PlaybackData($this->db);
        $available = $model->available();
        $settings = $available ? $model->preferences($this->currentUserId()) : [];
        $this->view('history/privacy', compact('available', 'settings') + ['section' => 'privacy', 'title' => 'Listening Privacy']);
    }

    public function update(): void
    {
        $this->validateCsrf();
        $model = new PlaybackData($this->db);
        $action = $_POST['action'] ?? '';
        if ($model->available() && in_array($action, ['preferences', 'sessions', 'resume', 'resume-one'], true)) {
            $model->change($this->currentUserId(), $action, $_POST);
            unset($_SESSION['_listen_tickets'], $_SESSION['_vb_playback_grant']);
            Flash::success('Listening privacy updated.');
        }
        $this->redirect($action === 'resume-one' ? '/listening' : '/listening/privacy');
    }

    public function consent(): void
    {
        header('Cache-Control: private, no-store');
        $model = new PlaybackData($this->db);
        if (!$model->available()) $this->json(['enabled' => false]);
        $uid = $this->currentUserId();
        if (RateLimiter::isLimited('playback_consent', 40, 60, (string) $uid)) $this->json(['error' => 'Too many requests'], 429);
        $prefs = $model->preferences($uid);
        $now = (int) floor(microtime(true) * 1000);
        if (!$prefs['save_sessions'] && !$prefs['save_resume']) $this->json(['enabled' => false]);
        $grant = $_SESSION['_vb_playback_grant'] ?? null;
        if (!$grant || $grant['uid'] !== $uid || $grant['revision'] !== (int) $prefs['revision'] || $now - $grant['issued'] > 6600000) {
            $grant = ['token' => bin2hex(random_bytes(24)), 'uid' => $uid, 'revision' => (int) $prefs['revision'], 'issued' => $now];
            $_SESSION['_vb_playback_grant'] = $grant;
        }
        $this->json(['enabled' => true, 'token' => $grant['token'], 'now' => $now, 'resume' => (bool) $prefs['save_resume']]);
    }

    public function batch(): void
    {
        header('Cache-Control: private, no-store');
        if (!$this->isValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) $this->json(['error' => 'Invalid request'], 403);
        $uid = $this->currentUserId();
        if (RateLimiter::isLimited('playback_batch', 120, 60, (string) $uid)) $this->json(['error' => 'Too many requests'], 429);
        $raw = file_get_contents('php://input', false, null, 0, 8193);
        if ($raw === false || strlen($raw) > 8192) $this->json(['error' => 'Batch too large'], 413);
        $payload = json_decode($raw, true, 8);
        $events = $payload['events'] ?? null;
        if (!is_array($events) || !array_is_list($events) || !$events || count($events) > 20) $this->json(['error' => 'Invalid batch'], 422);
        foreach ($events as $event) {
            if (!PlaybackData::validEvent($event)) $this->json(['error' => 'Invalid event'], 422);
        }
        $grant = $_SESSION['_vb_playback_grant'] ?? null;
        $token = $payload['grant'] ?? null;
        $now = (int) floor(microtime(true) * 1000);
        if (!$grant || $grant['uid'] !== $uid || $now - $grant['issued'] > 7200000
            || !is_string($token) || !hash_equals($grant['token'], $token)) $this->json(['error' => 'Expired session'], 409);
        $model = new PlaybackData($this->db);
        if (!$model->available()) $this->json(['error' => 'Not available'], 409);
        $results = $model->accept($uid, $grant['revision'], $grant['issued'], $events, $now);
        if ($results === null) $this->json(['error' => 'Consent changed'], 409);
        $this->json(['results' => $results]);
    }
}
