<?php

// CLI only. No application bootstrap, database, or environment file.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../core/AudioQuality.php';
require_once __DIR__ . '/../../core/AudioFeatures.php';
require_once __DIR__ . '/AudioDsp.php';

function analysisCommand(array $command, int $seconds, int $maxOutput = 262144): array
{
    $out = tmpfile();
    $err = tmpfile();
    if (!$out || !$err) throw new RuntimeException('Unable to open temporary output.');
    try {
        $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => $out, 2 => $err], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Unable to start local tool.');
        fclose($pipes[0]);
        $deadline = microtime(true) + $seconds;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) break;
            if (microtime(true) >= $deadline) { proc_terminate($process, 9); break; }
            usleep(25000);
        } while (true);
        $exit = proc_close($process);
        rewind($out);
        rewind($err);
        return [$status['running'] ? -1 : ($status['exitcode'] >= 0 ? $status['exitcode'] : $exit),
            stream_get_contents($out, $maxOutput), stream_get_contents($err, 262144)];
    } finally {
        fclose($out);
        fclose($err);
    }
}

function measured(mixed $raw, float $low, float $high): int|float|null
{
    if (!is_numeric($raw)) return null;
    $value = $raw + 0;
    return is_finite((float) $value) && $value >= $low && $value <= $high ? $value : null;
}

function replayTags(array $format, array $stream): array
{
    $tags = array_change_key_case((array) ($stream['tags'] ?? [])) + array_change_key_case((array) ($format['tags'] ?? []));
    $result = [];
    $gain = $tags['replaygain_track_gain'] ?? '';
    if (preg_match('/^([+-]?\d+(?:\.\d+)?)\s*dB$/iD', trim($gain), $match)) $result['gain'] = measured($match[1], -60, 60);
    $peak = measured($tags['replaygain_track_peak'] ?? null, 0, 16);
    if ($peak !== null) $result['samplePeak'] = $peak;
    if (preg_match('/^-18(?:\.0+)?\s*LUFS$/iD', trim($tags['replaygain_reference_loudness'] ?? ''))) $result['reference'] = -18;
    return array_filter($result, static fn ($value) => $value !== null);
}

function inspectAudio(string $path, string $ffmpeg, string $ffprobe): array
{
    $demuxer = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    [$code, $probe] = analysisCommand([$ffprobe, '-v', 'error', '-protocol_whitelist', 'file', '-f', $demuxer,
        '-select_streams', 'a:0', '-show_entries',
        'stream=codec_name,duration,bit_rate,sample_rate,channels:format=duration,bit_rate:stream_tags:format_tags',
        '-of', 'json', $path], 30);
    $data = json_decode($probe, true);
    if ($code !== 0 || !is_array($data)) return ['status' => 'failed'];
    $stream = $data['streams'][0] ?? null;
    if (!$stream) return ['status' => 'unsupported'];
    $format = $data['format'] ?? [];
    $details = array_filter([
        'codec' => $stream['codec_name'] ?? null,
        'duration' => measured($stream['duration'] ?? null, 0.001, 604800)
            ?? measured($format['duration'] ?? null, 0.001, 604800),
        'bitrate' => measured($stream['bit_rate'] ?? null, 1, 100000000),
        'sampleRate' => measured($stream['sample_rate'] ?? null, 1, 768000),
        'channels' => measured($stream['channels'] ?? null, 1, 64),
        'replayGain' => replayTags($format, $stream),
    ], static fn ($value) => $value !== null && $value !== []);
    [$code, , $log] = analysisCommand([$ffmpeg, '-hide_banner', '-nostdin', '-nostats', '-xerror',
        '-protocol_whitelist', 'file', '-f', $demuxer, '-i', $path, '-map', '0:a:0',
        '-af', 'loudnorm=print_format=json', '-f', 'null', '-'], 180);
    if ($code !== 0 || !preg_match('/\{\s*"input_i".*?\}/s', $log, $match)) return ['status' => 'failed'];
    $loudness = json_decode($match[0], true);
    if (!is_array($loudness)) return ['status' => 'failed'];
    $integrated = measured($loudness['input_i'] ?? null, -70, 10);
    $peak = measured($loudness['input_tp'] ?? null, -120, 30);
    // Silence or fully gated audio has no finite integrated measurement.
    if ($integrated === null && $peak === null) unset($details['replayGain']['reference']);
    return ['status' => 'analyzed'] + $details + array_filter([
        'integrated' => $integrated, 'truePeak' => $peak, 'range' => $integrated !== null ? measured($loudness['input_lra'] ?? null, 0, 90) : null,
    ], static fn ($value) => $value !== null);
}

function inspectFeatures(string $path, string $ffmpeg, array $quality): array
{
    if ($quality['status']!=='analyzed') return ['status'=>$quality['status']];
    if (!isset($quality['duration'])) return ['status'=>'unknown'];
    $sample=AudioDsp::SAMPLE_SECONDS;
    $duration=(float)$quality['duration'];
    $offsets=$duration>=3*$sample?[0,(int)(($duration-$sample)/2),(int)($duration-$sample)]:[0];
    if (count($offsets)===1) $sample=min($duration,3*$sample);
    // Split shorter files into adjacent windows so a tempo/key change is not averaged away.
    $window=count($offsets)===1 && $sample>=24?$sample/3:$sample;
    $segments=[];
    foreach ($offsets as $offset) {
        [$code,$pcm]=analysisCommand([$ffmpeg,'-v','error','-nostdin','-xerror','-protocol_whitelist','file',
            '-f',strtolower(pathinfo($path,PATHINFO_EXTENSION)),'-ss',(string)$offset,'-i',$path,'-map','0:a:0',
            '-t',(string)$sample,'-ac','1','-ar',(string)AudioDsp::RATE,'-c:a','pcm_s16le','-f','s16le','-'],25,
            (int)ceil($sample*AudioDsp::RATE*2)+2);
        if ($code!==0 || $pcm==='') return ['status'=>'failed'];
        $bytes=(int)floor($window*AudioDsp::RATE)*2;
        foreach (str_split($pcm,$bytes) as $part) if (strlen($part)>=$bytes*.88) $segments[]=$part;
    }
    return AudioDsp::analyze($segments);
}

function publishManifest(string $manifest, array $tracks, int $version): void
{
    $temp=tempnam(dirname($manifest),'.audio-quality-');
    if ($temp===false) throw new RuntimeException('Cannot create manifest staging file.');
    try {
        $json=json_encode(['version'=>$version,'tracks'=>$tracks],JSON_THROW_ON_ERROR);
        if (file_put_contents($temp,$json."\n")!==strlen($json)+1 || !rename($temp,$manifest)) {
            throw new RuntimeException('Cannot publish manifest.');
        }
    } finally {
        if (is_file($temp)) unlink($temp);
    }
}

function runAnalyzer(): int
{
    $options = getopt('', ['track:', 'limit:', 'after:', 'dir:', 'manifest:', 'ffmpeg:', 'ffprobe:', 'features', 'waveform', 'force', 'help']);
    if (isset($options['help']) || (!isset($options['track']) && !isset($options['limit']))) {
        echo "php app/tools/analyze_audio.php --track=FILE.mp3 | --limit=20 [--features] [--waveform] [--force]\n";
        echo "Optional: --after=LAST_BASENAME --dir=PATH --manifest=PATH --ffmpeg=PATH --ffprobe=PATH\n";
        return isset($options['help']) ? 0 : 2;
    }
    $dir = realpath($options['dir'] ?? __DIR__ . '/../../public/uploads/songs');
    $manifest = $options['manifest'] ?? AudioQuality::MANIFEST;
    if (!$dir || !is_dir($dir) || !is_dir(dirname($manifest)) || !preg_match('/^[a-z0-9][a-z0-9._-]*\.json$/iD', basename($manifest))
        || is_link($manifest) || is_link($manifest . '.lock')) throw new RuntimeException('Audio or manifest directory unavailable.');
    $ffmpeg = $options['ffmpeg'] ?? 'ffmpeg';
    $ffprobe = $options['ffprobe'] ?? 'ffprobe';
    foreach ([$ffmpeg, $ffprobe] as $tool) {
        if (analysisCommand([$tool, '-version'], 10)[0] !== 0) throw new RuntimeException('FFmpeg or FFprobe is unavailable; no measurements written.');
    }
    $limit = isset($options['track']) ? 1 : filter_var($options['limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
    if (!$limit) throw new RuntimeException('Batch limit must be 1 to 200.');
    $names = isset($options['track']) ? [$options['track']] : (scandir($dir) ?: []);
    $after=$options['after'] ?? '';
    if ($after!=='' && (!is_string($after) || !AudioQuality::filename($after) || isset($options['track']))) {
        throw new RuntimeException('A batch cursor must be a WAV or MP3 basename.');
    }
    if (isset($options['track']) && (!AudioQuality::filename($names[0]) || !AudioQuality::stat($dir . DIRECTORY_SEPARATOR . $names[0]))) {
        throw new RuntimeException('Track missing or unsupported; use a WAV or MP3 basename.');
    }
    $lock = fopen($manifest . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Another analysis is running or the manifest is not writable.');
    try {
        $tracks = AudioQuality::strictEntries($manifest);
        $features=isset($options['features'])?new AudioFeatures($manifest):null;
        $featureDir=AudioFeatures::directory($manifest);
        if ($features && (is_link($featureDir) || (!is_dir($featureDir) && !mkdir($featureDir,0700)))) {
            throw new RuntimeException('Cannot create private feature manifest directory.');
        }
        $featureUpdates=[];
        $featureCounts=['analyzed'=>0,'unknown'=>0,'failed'=>0,'unsupported'=>0,'unchanged'=>0];
        $qualityDirty=false;
        $counts = ['analyzed' => 0, 'failed' => 0, 'unsupported' => 0, 'unchanged' => 0];
        $processed = 0;
        $visited=0;$last=null;$next=null;
        foreach ($names as $name) {
            if (!AudioQuality::filename($name)) continue;
            if ($after!=='' && strcmp($name,$after)<=0) continue;
            if ($processed>=$limit || ($features && $visited>=max(64,$limit*4))) { $next=$last; break; }
            $visited++;$last=$name;
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            $stat = AudioQuality::stat($path);
            if (!$stat) continue;
            $hash = hash_file('sha256', $path);
            if (!$hash) continue;
            $old = $tracks[$name] ?? [];
            $shard=AudioFeatures::shard($name);
            $priorFeature=$features?($features->entries($shard,true)[$name] ?? []):[];
            $force=isset($options['force']);
            $hasQuality=!$force && ($old['fingerprint'] ?? null)===$hash && ($old['version'] ?? null)===AudioQuality::VERSION;
            $hasFeatures=!$force && ($priorFeature['contentHash'] ?? null)===$hash && ($priorFeature['version'] ?? null)===AudioFeatures::VERSION;
            $entry=$hasQuality?$old:inspectAudio($path,$ffmpeg,$ffprobe);
            $wave=isset($options['waveform']) && ($entry['status']??'')==='analyzed'
                && (!$hasQuality || ($entry['wave']['version']??0)!==1);
            if ($wave) {
                [$code,$pcm]=analysisCommand([$ffmpeg,'-v','error','-nostdin','-xerror','-protocol_whitelist','file',
                    '-i',$path,'-map','0:a:0','-ac','1','-ar','16000','-f','s16le','-'],120,64000001);
                if ($code!==0 || strlen($pcm)>64000000) throw new RuntimeException('Waveform decode failed or too long.');
                $entry['wave']=AudioQuality::peaks($pcm);
                unset($pcm);
            }
            $featureEntry=$features?($hasFeatures?$priorFeature:inspectFeatures($path,$ffmpeg,$entry)):null;
            if ($wave || !$hasQuality || ($features && !$hasFeatures)) {
                if ($stat!==AudioQuality::stat($path) || $hash!==hash_file('sha256',$path)) continue;
            }
            $counts[$hasQuality?'unchanged':$entry['status']]++;
            $writeQuality=$wave || !$hasQuality || ($old['stat'] ?? null)!==$stat;
            $writeFeatures=$features && (!$hasFeatures || ($priorFeature['stat'] ?? null)!==$stat);
            if ($writeQuality) {
                $tracks[$name]=array_replace($entry,['fingerprint'=>$hash,'stat'=>$stat,'version'=>AudioQuality::VERSION,
                    'measuredAt'=>$hasQuality?($old['measuredAt'] ?? gmdate('c')):gmdate('c')]);
                $qualityDirty=true;
            }
            if ($features) $featureCounts[$hasFeatures?'unchanged':$featureEntry['status']]++;
            if ($writeFeatures) {
                $featureUpdates[$shard] ??= $features->entries($shard);
                $featureUpdates[$shard][$name]=array_replace($featureEntry,['contentHash'=>$hash,'stat'=>$stat,
                    'version'=>AudioFeatures::VERSION,'measuredAt'=>$hasFeatures?($priorFeature['measuredAt'] ?? gmdate('c')):gmdate('c')]);
            }
            if ($writeQuality || $writeFeatures) $processed++;
        }
        if ($qualityDirty) publishManifest($manifest,$tracks,AudioQuality::VERSION);
        foreach ($featureUpdates as $shard=>$rows) {
            $target=$featureDir.DIRECTORY_SEPARATOR.$shard.'.json';
            if (is_link($target)) throw new RuntimeException('Cannot publish a linked feature manifest.');
            publishManifest($target,$rows,AudioFeatures::VERSION);
        }
        if ($features) $counts+=['features'=>$featureCounts,'peakMemoryMiB'=>round(memory_get_peak_usage(true)/1048576,2)];
        if ($next!==null && $features) $counts['continueAfter']=$next;
        echo json_encode($counts, JSON_THROW_ON_ERROR) . PHP_EOL;
        return $counts['failed'] || $featureCounts['failed'] ? 1 : 0;
    } finally {
        fclose($lock);
    }
}

try { exit(runAnalyzer()); }
catch (Throwable $error) { fwrite(STDERR, $error->getMessage() . PHP_EOL); exit(2); }
