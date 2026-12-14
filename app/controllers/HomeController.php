<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/PlaybackData.php';
require_once __DIR__ . '/../models/VibeIntelligence.php';

class HomeController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $uid = (int)$this->currentUserId();
        $playback = new PlaybackData($this->db);
        $engine = new VibeIntelligence($this->db);
        $resume = $playback->available() ? array_values(array_filter($playback->resume($uid),[VibeIntelligence::class,'localTrack'])) : [];
        $newReleases = $engine->catalog($uid, false);
        $trendingSongs = $engine->catalog($uid, true);
        $ids = array_unique(array_map('intval',array_column([...$resume,...$newReleases,...$trendingSongs],'id')));
        $favorites = [];
        if ($ids) {
            $stmt=$this->db->prepare('SELECT song_id FROM favorites WHERE user_id=? AND song_id IN (' .
                implode(',',array_fill(0,count($ids),'?')) . ')');
            $stmt->execute([$uid,...$ids]);
            $favorites=array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
        }
        $this->view('home/index', compact('favorites','resume','newReleases','trendingSongs') +
            ['title'=>'Home','username'=>$_SESSION['username'] ?? '']);
    }
}
