<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/SmartLibrary.php';

final class SmartLibraryController extends Controller
{
    private function setup(): array
    {
        header('Cache-Control: private, no-store');
        $uid = $this->currentUserId();
        $library = new SmartLibrary($this->db);
        return [$library, $uid, $library->capabilities($uid)];
    }

    private function input(string $key, array $input): string
    {
        $value = $input[$key] ?? '';
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    private function filter(array $input): array
    {
        $filter = [];
        foreach (['q','artist','album','genre'] as $key) $filter[$key] = mb_substr($this->input($key,$input),0,100);
        $filter['favorites'] = $this->input('favorites',$input) === '1' ? '1' : '';
        $sort = $this->input('sort',$input);
        $filter['sort'] = in_array($sort,['title','added','plays','last'],true) ? $sort : 'title';
        $collection = $this->input('collection',$input);
        $filter['collection'] = isset(SmartLibrary::COLLECTIONS[$collection]) ? $collection : '';
        return $filter;
    }

    private function positive(mixed $value): int
    {
        return is_scalar($value) ? (int) filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) : 0;
    }

    private function definition(string $input, bool $measured): array
    {
        if (strlen($input)>8192) throw new InvalidArgumentException('Rules are too large.');
        return SmartRules::parse(json_decode($input,true,8),$measured);
    }

    private function error(string $message, int $code = 422): never
    {
        $this->json(['error'=>$message],$code);
        exit;
    }

    public function index(): void
    {
        [$library,$uid,$caps] = $this->setup();
        $filter = $this->filter($_GET);
        $page = min(500,max(1,$this->positive($_GET['page'] ?? null)));
        $result = $library->tracks($uid,$caps,$filter,null,$page);
        $mode = $this->input('view',$_GET) === 'grid' ? 'grid' : 'list';
        $destinations = $library->options($uid);
        $this->view('library/index',compact('filter','page','result','mode','destinations') +
            ['title'=>'Smart Library','collections'=>SmartLibrary::COLLECTIONS]);
    }

    public function builder(): void
    {
        [$library,$uid,$caps] = $this->setup();
        $id = $this->positive($_GET['id'] ?? null);
        $lists = $caps['saved'] ? $library->saved($uid) : [];
        $selected = $id && $caps['saved'] ? ($library->saved($uid,$id)[0] ?? null) : null;
        if ($id && !$selected) http_response_code(404);
        $fields = [];
        foreach (SmartRules::FIELDS as $key => [$label,$type]) {
            $fields[$key] = ['label'=>$label,'type'=>$type,'ops'=>SmartRules::OPERATORS[$type],
                'enabled'=>$caps['measured'] || !in_array($key,SmartRules::FOUNDATION,true)];
        }
        $this->view('library/builder',compact('caps','id','lists','selected','fields') + ['title'=>'Smart Playlists']);
    }

    public function results(): void
    {
        [$library,$uid,$caps] = $this->setup();
        $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        if ($isPost && !$this->isValidCsrfToken($_POST['_token'] ?? null)) $this->error('Invalid request.',403);
        if (!$isPost && isset($_GET['rules'])) $this->error('Submit preview rules in the request body.');
        $input = $isPost ? $_POST : $_GET;
        $id = $this->positive($input['id'] ?? null);
        $snapshot = $this->input('snapshot',$input) === '1';
        $page = min(500,max(1,$this->positive($input['page'] ?? null)));
        $filter = $this->filter($input);
        try {
            $definition = null;
            if ($id) {
                $list = $caps['saved'] ? ($library->saved($uid,$id)[0] ?? null) : null;
                if (!$list) $this->error('Playlist not found.',404);
                $definition = $this->definition($list['definition'],$caps['measured']);
            } elseif (isset($input['rules'])) {
                $definition = $this->definition($this->input('rules',$input),$caps['measured']);
            }
            if ($definition) $filter = [];
            $result = $library->tracks($uid,$caps,$filter,$definition,$page,$snapshot);
        } catch (InvalidArgumentException|DomainException $error) {
            $this->error($error->getMessage());
        }
        $result['rows'] = array_map(static fn ($row) => [
            'id'=>(int)$row['id'],'title'=>$row['title'],'artist'=>$row['artist'],'album'=>$row['album'],'genre'=>$row['genre'],
            'src'=>UPLOAD_URL . rawurlencode($row['file_path']),
            'cover'=>$row['cover_path'] ? COVER_URL . rawurlencode($row['cover_path']) : '',
            'position'=>isset($row['position_ms']) ? (int)$row['position_ms'] : null,
            'duration'=>isset($row['duration_ms']) ? (int)$row['duration_ms'] : null,
        ],$result['rows']);
        $this->json($result);
    }

    public function save(): void
    {
        [$library,$uid,$caps] = $this->setup();
        if (!$this->isValidCsrfToken($_POST['_token'] ?? null)) $this->error('Invalid request.',403);
        if (!$caps['saved']) $this->error('Saving smart playlists is not available on this server.',409);
        $id = $this->positive($_POST['id'] ?? null);
        $action = $this->input('action',$_POST);
        if (!in_array($action,['save','duplicate','delete'],true)) $this->error('Invalid command.');
        if ($action === 'delete') {
            if (!$id || !$library->delete($uid,$id)) $this->error('Playlist not found.',404);
            $this->json(['ok'=>true]);
        }
        $name = $this->input('name',$_POST);
        try {
            if ($action === 'duplicate') {
                $original = $id ? ($library->saved($uid,$id)[0] ?? null) : null;
                if (!$original) $this->error('Playlist not found.',404);
                $definition = $this->definition($original['definition'],true);
                $name = mb_substr($original['name'],0,93) . ' (copy)';
                $id = 0;
            } else {
                $definition = $this->definition($this->input('rules',$_POST),$caps['measured']);
            }
            if ($name === '' || mb_strlen($name)>100) $this->error('Enter a name of 1 to 100 characters.');
            $stored = $library->store($uid,$name,$definition,$id);
            if (!$stored) $this->error('Playlist not found.',404);
            $this->json(['id'=>$stored]);
        } catch (InvalidArgumentException|DomainException $error) {
            $this->error($error->getMessage());
        }
    }

    public function bulk(): void
    {
        header('Cache-Control: private, no-store');
        if (!$this->isValidCsrfToken($_POST['_token'] ?? null)) $this->error('Invalid request.',403);
        $action = $this->input('action',$_POST);
        $ids = $_POST['track'] ?? null;
        $playlist = $this->positive($_POST['playlist'] ?? null);
        if (!in_array($action,['playlist','unfavorite'],true) || ($action === 'playlist' && !$playlist)
            || !is_array($ids) || count($ids)<1 || count($ids)>24) $this->error('Select up to 24 tracks and an action.');
        $ids = array_values(array_unique(array_map(fn ($value) => $this->positive($value),$ids)));
        if (in_array(0,$ids,true)) $this->error('Invalid track selection.');
        $count = (new SmartLibrary($this->db))->bulk($this->currentUserId(),$action,$playlist,$ids);
        if ($count === null) $this->error('Playlist not found.',404);
        $this->json(['updated'=>$count]);
    }
}
