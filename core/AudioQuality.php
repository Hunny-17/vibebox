<?php

final class AudioQuality
{
    public const VERSION = 1;

    public static function peaks(string $pcm): array
    {
        $samples=intdiv(strlen($pcm),2);
        if ($samples<220 || strlen($pcm)%2) throw new RuntimeException('Incomplete waveform.');
        $wide=array_fill(0,220,0);
        for ($i=0;$i<$samples;$i+=4096) {
            foreach (unpack('v*',substr($pcm,$i*2,8192)) as $j=>$v) {
                $k=intdiv(($i+$j-1)*220,$samples);
                $wide[$k]=max($wide[$k],min($v,65536-$v));
            }
        }
        return ['version'=>1,'wide'=>$wide,'narrow'=>array_map('max',array_chunk($wide,2))];
    }
    public const MANIFEST = __DIR__ . '/../storage/audio-quality.json';

    public static function filename(string $name): bool
    {
        return $name !== '' && preg_match('~^[^/\\\\:\x00-\x1f]+\.(?:mp3|wav)$~iD', $name) === 1;
    }

    public static function entries(string $manifest): array
    {
        if (!is_file($manifest)) return [];
        $json = @file_get_contents($manifest);
        $data = is_string($json) ? json_decode($json, true) : null;
        return is_array($data['tracks'] ?? null) ? $data['tracks'] : [];
    }

    public static function strictEntries(string $manifest): array
    {
        if (!is_file($manifest)) return [];
        $json=@file_get_contents($manifest);
        $data=is_string($json)?json_decode($json,true,12):null;
        if (!is_array($data['tracks'] ?? null)) throw new RuntimeException('Manifest is invalid; restore or move it before analyzing.');
        return $data['tracks'];
    }

    public static function stat(string $path): ?array
    {
        clearstatcache(true, $path);
        if (is_link($path) || !is_file($path)) return null;
        $stat = @stat($path);
        return $stat ? ['size' => $stat['size'], 'mtime' => $stat['mtime']] : null;
    }

    public static function lookup(string $name, string $directory, string $manifest = self::MANIFEST, ?string &$contentHash = null): array
    {
        $contentHash=null;
        if (!self::filename($name)) return ['status' => 'unsupported'];
        $entry = self::entries($manifest)[$name] ?? null;
        if (!is_array($entry)) return ['status' => 'pending'];
        $stat = self::stat($directory . DIRECTORY_SEPARATOR . $name);
        if (!$stat || $stat !== ($entry['stat'] ?? null) || self::VERSION !== ($entry['version'] ?? null)) {
            return ['status' => 'stale'];
        }
        $status = $entry['status'] ?? null;
        if ($status !== 'analyzed') return ['status' => in_array($status, ['failed', 'unsupported'], true) ? $status : 'pending'];
        if (!preg_match('/^[a-f0-9]{64}$/D', (string) ($entry['fingerprint'] ?? ''))) return ['status' => 'stale'];
        $contentHash=$entry['fingerprint'];
        $result = ['status' => 'analyzed'];
        foreach (['duration', 'bitrate', 'sampleRate', 'channels', 'integrated', 'truePeak', 'range'] as $key) {
            $value = $entry[$key] ?? null;
            if ((is_int($value) || is_float($value)) && is_finite((float) $value)) $result[$key] = $value;
        }
        if (is_string($entry['codec'] ?? null) && preg_match('/^[a-z0-9_]{1,32}$/D', $entry['codec'])) $result['codec'] = $entry['codec'];
        $replay = $entry['replayGain'] ?? [];
        if (($replay['reference'] ?? null) === -18 && is_numeric($replay['gain'] ?? null) && is_finite((float) $replay['gain'])) {
            $result['replayGain'] = ['reference' => -18, 'gain' => (float) $replay['gain']];
        }
        return $result;
    }
}
