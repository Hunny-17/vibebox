<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../models/VibeIntelligence.php';

final class VibeController extends Controller
{
    public static function track(array $row): array
    {
        return ['id'=>(int)$row['id'],'title'=>$row['title'],'artist'=>$row['artist'],
            'src'=>UPLOAD_URL . rawurlencode($row['file_path']),
            'cover'=>$row['cover_path'] ? COVER_URL . rawurlencode($row['cover_path']) : '',
            'why'=>$row['why']];
    }

    private function prepare(): int
    {
        header('Cache-Control: private, no-store');
        return (int)$this->currentUserId();
    }

    public function mixes(): void
    {
        $uid=$this->prepare();
        if (RateLimiter::isLimited('vibe_mix',30,60,(string)$uid)) $this->json(['error'=>'Try again in a moment.'],429);
        $result=(new VibeIntelligence($this->db))->generate($uid);
        foreach ($result['shelves'] as &$shelf) $shelf['tracks']=array_map([self::class,'track'],$shelf['tracks']);
        unset($shelf);
        $this->json($result);
    }

    public function radio(): void
    {
        $uid=$this->prepare();
        if (RateLimiter::isLimited('vibe_radio',30,60,(string)$uid)) $this->json(['error'=>'Try again in a moment.'],429);
        $mode=$_GET['mode'] ?? '';
        if (!in_array($mode,['song','artist','autoplay'],true)) $this->json(['error'=>'Invalid radio mode.'],422);
        $seed=filter_input(INPUT_GET,'song',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
        if (!$seed && $mode!=='autoplay') $this->json(['error'=>'Choose a seed track.'],422);
        $exclude=[];
        $raw=$_GET['exclude'] ?? '';
        if (is_string($raw) && strlen($raw)<=500) {
            foreach (array_slice(explode(',',$raw),0,24) as $value) {
                if (ctype_digit($value) && (int)$value>0 && (int)$value<=2147483647) $exclude[]=(int)$value;
            }
        }
        $pool=(new VibeIntelligence($this->db))->generate($uid,$mode,$seed,$exclude);
        $this->json(['tracks'=>array_map([self::class,'track'],$pool['shelves'][0]['tracks'])]);
    }

    public function settings(): void
    {
        $uid=$this->prepare();
        $model=new VibeIntelligence($this->db);
        $available=$model->available();
        $enabled=$model->enabled($uid,$available);
        $after=filter_input(INPUT_GET,'after',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
        $hidden=$available?$model->hidden($uid,$after):[];
        $more=count($hidden)>50;
        $hidden=array_slice($hidden,0,50);
        $this->view('home/preferences',compact('available','enabled','hidden','after','more')+['title'=>'Recommendation settings']);
    }

    public function feedback(): void
    {
        $uid=$this->prepare();
        if (!$this->isValidCsrfToken($_POST['_token'] ?? null)) $this->json(['error'=>'Invalid request.'],403);
        if (RateLimiter::isLimited('vibe_feedback',45,60,(string)$uid)) $this->json(['error'=>'Try again in a moment.'],429);
        $action=$_POST['action'] ?? '';
        if (!in_array($action,['more','less','hide','undo','reset','enable','disable'],true)) $this->json(['error'=>'Invalid action.'],422);
        $song=filter_input(INPUT_POST,'song',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
        if (in_array($action,['more','less','hide','undo'],true) && !$song) $this->json(['error'=>'Choose a track.'],422);
        $model=new VibeIntelligence($this->db);
        $available=$model->available();
        if (!$available) {
            if (!in_array($action,['enable','disable'],true)) $this->json(['error'=>'Saving feedback requires the recommendation migration.'],409);
            $model->setSessionPreference($uid,$action==='enable');
        } elseif (!$model->change($uid,$action,$song)) {
            $this->json(['error'=>'Track not found.'],404);
        }
        $this->json(['ok'=>true,'persistent'=>$available]);
    }
}
