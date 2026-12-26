<?php
require_once __DIR__.'/../../core/Controller.php';
require_once __DIR__.'/../../core/RateLimiter.php';
require_once __DIR__.'/../models/Social.php';

final class SocialController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $this->view('community',['title'=>'Community','ready'=>(new Social($this->db,$this->currentUserId()))->ready()]);
    }

    public function wave(): void
    {
        require_once __DIR__.'/../../core/AudioQuality.php';
        header('Cache-Control: private, no-store');
        $q=$this->db->prepare('SELECT file_path FROM songs WHERE id=? AND duration>0');
        $q->execute([(int)($_GET['id']??0)]);
        $file=$q->fetchColumn();
        if (!$file || !AudioQuality::filename($file)) $this->json(null);
        $entry=AudioQuality::entries(AudioQuality::MANIFEST)[$file]??[];
        $wave=$entry['wave']??[];
        if (($wave['version']??0)!==1 || ($entry['version']??null)!==AudioQuality::VERSION
            || !preg_match('/^[a-f0-9]{64}$/D',(string)($entry['fingerprint']??''))
            || ($entry['status']??'')!=='analyzed' || empty($entry['stat'])
            || AudioQuality::stat(UPLOAD_PATH.$file)!==$entry['stat']) $this->json(null);
        foreach (['wide'=>220,'narrow'=>110] as $key=>$size) {
            if (!is_array($wave[$key]??null) || count($wave[$key])!==$size) $this->json(null);
            foreach ($wave[$key] as $v) if (!is_int($v) || $v<0 || $v>32768) $this->json(null);
        }
        $this->json(['wide'=>array_values($wave['wide']),'narrow'=>array_values($wave['narrow'])]);
    }

    public function data(): void
    {
        header('Cache-Control: private, no-store');
        $uid=$this->currentUserId();
        $model=new Social($this->db,$uid);
        if (($_GET['account']??'')!==(string)$uid) $this->json(['error'=>'Session changed'],401);
        if (!$model->ready()) $this->json(['error'=>'Social listening is unavailable.'],503);
        try {
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                if (!$this->isValidCsrfToken($_POST['_token']??null)) $this->json(['error'=>'Please refresh.'],403);
                if (RateLimiter::isLimited('community',60,60,(string)$uid)) $this->json(['error'=>'Try again shortly.'],429);
                foreach ($_POST as $v) if (!is_string($v) || strlen($v)>2048 || !mb_check_encoding($v,'UTF-8')) throw new DomainException;
                $model->write($_POST);
                $this->json(['ok'=>true]);
            }
            if (RateLimiter::isLimited('community_read',180,60,(string)$uid)) $this->json(['error'=>'Try again shortly.'],429);
            $this->db->beginTransaction();
            $data=$model->read($_GET,($_SESSION['role']??'')==='admin');
            $this->db->commit();
            $this->json($data);
        } catch (DomainException $e) {
            $this->json(['error'=>'Unavailable or changed. Check your selection and refresh.'],409);
        }
    }
}
