<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/ListenHistory.php';

class HistoryController extends Controller
{
    public function index(): void
    {
        $historyModel = new ListenHistory($this->db);
        $history = $historyModel->getRecent($this->currentUserId());

        $this->view('history/index', [
            'title'    => 'Listening History',
            'history'  => $history,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }

    public function track(): void
    {
        $songId = (int) ($_POST['song_id'] ?? 0);
        if ($songId > 0) {
            $historyModel = new ListenHistory($this->db);
            $historyModel->add($this->currentUserId(), $songId);
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
}
