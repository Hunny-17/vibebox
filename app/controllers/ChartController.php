<?php

require_once __DIR__ . '/../../core/Controller.php';

class ChartController extends Controller
{
    public function index(): void
    {
        $weekly = $this->db->query(
            'SELECT s.id, s.title, s.artist, s.play_count, COUNT(lh.id) AS weekly_listens
             FROM songs s
             LEFT JOIN listen_history lh ON s.id = lh.song_id AND lh.listened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY s.id ORDER BY weekly_listens DESC LIMIT 20'
        )->fetchAll();

        $monthly = $this->db->query(
            'SELECT s.id, s.title, s.artist, s.play_count, COUNT(lh.id) AS monthly_listens
             FROM songs s
             LEFT JOIN listen_history lh ON s.id = lh.song_id AND lh.listened_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY s.id ORDER BY monthly_listens DESC LIMIT 20'
        )->fetchAll();

        $allTime = $this->db->query(
            'SELECT title, artist, play_count FROM songs ORDER BY play_count DESC LIMIT 20'
        )->fetchAll();

        $this->view('charts/index', [
            'title'   => 'Charts',
            'weekly'  => $weekly,
            'monthly' => $monthly,
            'allTime' => $allTime,
            'username' => $_SESSION['username'] ?? '',
        ]);
    }
}
