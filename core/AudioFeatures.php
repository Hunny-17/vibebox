<?php

require_once __DIR__.'/AudioQuality.php';

final class AudioFeatures
{
    public const VERSION = 1;
    private const BOUNDS = [
        'rmsDbfs'=>[-120,0], 'centroidHz'=>[0,6000], 'bandwidthHz'=>[0,6000], 'rolloffHz'=>[0,6000],
        'low'=>[0,1], 'mid'=>[0,1], 'high'=>[0,1], 'rhythm'=>[0,1],
    ];
    private array $shards = [];

    public function __construct(private string $manifest = AudioQuality::MANIFEST) {}

    public static function directory(string $manifest): string { return $manifest.'.features'; }
    public static function shard(string $name): string { return substr(hash('sha256',$name),0,2); }

    public function entries(string $shard, bool $strict = false): array
    {
        if (array_key_exists($shard,$this->shards)) return $this->shards[$shard];
        $directory=self::directory($this->manifest);
        $file=$directory.DIRECTORY_SEPARATOR.$shard.'.json';
        if (!preg_match('/^[a-f0-9]{2}$/D',$shard) || is_link($directory) || is_link($file)) {
            if ($strict) throw new RuntimeException('Invalid feature shard target.');
            return [];
        }
        if (!is_file($file)) return $this->shards[$shard]=[];
        $size=@filesize($file);
        $json=$size && $size<=2*1024*1024?@file_get_contents($file,false,null,0,2*1024*1024):null;
        $data=is_string($json)?json_decode($json,true,12):null;
        if ($strict && !is_array($data['tracks'] ?? null)) throw new RuntimeException('Feature shard is invalid; restore or move it before analyzing.');
        return $this->shards[$shard]=is_array($data['tracks'] ?? null)?$data['tracks']:[];
    }

    private static function number(mixed $v, float $min, float $max): bool
    {
        return (is_float($v)||is_int($v)) && is_finite((float)$v) && $v>=$min && $v<=$max;
    }

    public function lookup(string $name, string $directory, ?string $expectedHash = null): array
    {
        if (!AudioQuality::filename($name)) return ['status'=>'unsupported'];
        $entry=$this->entries(self::shard($name))[$name] ?? null;
        if (!is_array($entry)) return ['status'=>'pending'];
        $stat=AudioQuality::stat($directory.DIRECTORY_SEPARATOR.$name);
        $hash=$entry['contentHash'] ?? null;
        if (!$stat || $stat!==($entry['stat'] ?? null) || ($entry['version'] ?? null)!==self::VERSION
            || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D',$hash) || ($expectedHash!==null && $expectedHash!==$hash)) {
            return ['status'=>'stale'];
        }
        $status=$entry['status'] ?? '';
        if ($status!=='analyzed') return ['status'=>in_array($status,['failed','unsupported','unknown'],true)?$status:'unknown'];
        $result=['status'=>'analyzed'];
        foreach (self::BOUNDS as $key=>[$min,$max]) {
            if (self::number($entry[$key] ?? null,$min,$max)) $result[$key]=$entry[$key];
        }
        if (abs(($result['low'] ?? -2)+($result['mid'] ?? -2)+($result['high'] ?? -2)-1)>.015) {
            unset($result['low'],$result['mid'],$result['high']);
        }
        if (self::number($entry['bpm'] ?? null,44,210) && self::number($entry['tempoStrength'] ?? null,.45,1)) {
            $result['bpm']=$entry['bpm'];
            $result['tempoStrength']=$entry['tempoStrength'];
        }
        if (is_string($entry['key'] ?? null) && preg_match('/^(?:[A-G]|[ACDFG]#) (?:major|minor)$/D',$entry['key'])
            && self::number($entry['keyStrength'] ?? null,.45,1)) {
            $result['key']=$entry['key'];
            $result['keyStrength']=$entry['keyStrength'];
        }
        return $result;
    }

    private static function unit(float $distance): float { return max(0,min(1,$distance)); }

    public static function compare(array $a, array $b): ?float
    {
        if (($a['status'] ?? null)!=='analyzed' || ($b['status'] ?? null)!=='analyzed') return null;
        // Log-frequency distances represent ratios. Require independent spectral and band evidence.
        $spectral=[];
        foreach (['centroidHz','bandwidthHz','rolloffHz'] as $key) {
            if (isset($a[$key],$b[$key])) $spectral[]=self::unit(abs(log(($a[$key]+80)/($b[$key]+80),2))/2);
        }
        if (count($spectral)<2 || count(array_intersect(['low','mid','high'],array_keys($a)))!==3
            || count(array_intersect(['low','mid','high'],array_keys($b)))!==3) return null;
        $bands=(abs($a['low']-$b['low'])+abs($a['mid']-$b['mid'])+abs($a['high']-$b['high']))/2;
        $weighted=.43*array_sum($spectral)/count($spectral)+.42*$bands;
        $weight=.85;
        if (isset($a['bpm'],$b['bpm'])) {
            $ratio=abs(log($a['bpm']/$b['bpm'],2));
            $w=.10*min($a['tempoStrength'],$b['tempoStrength']);
            $weighted+=$w*min(1,$ratio*3,abs($ratio-1)*3+.25);
            $weight+=$w;
        }
        if (isset($a['key'],$b['key'])) {
            $notes=explode(' ','C C# D D# E F F# G G# A A# B');
            $tonic=static function (string $key) use ($notes): int {
                [$note,$mode]=explode(' ',$key);
                return ((int)array_search($note,$notes,true)+($mode==='minor'?3:0))%12;
            };
            $fifths=(abs($tonic($a['key'])-$tonic($b['key']))*7)%12;
            $w=.05*min($a['keyStrength'],$b['keyStrength']);
            $weighted+=$w*min($fifths,12-$fifths)/6;
            $weight+=$w;
        }
        return 1-self::unit($weighted/$weight);
    }
}
