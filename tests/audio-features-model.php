<?php

require_once __DIR__.'/../core/AudioFeatures.php';
require_once __DIR__.'/../core/VibeRanking.php';
$tmp=realpath($argv[1] ?? '');
if (!$tmp || !str_starts_with(basename($tmp),'vibebox-audio-fixtures-') || !is_dir($tmp)) throw new RuntimeException('Disposable audio fixtures required');
$store=$tmp.'/fixture-manifest.json';
$repo=new AudioFeatures($store);
function ensure(bool $ok,string $why): void { if (!$ok) throw new RuntimeException($why); }
$get=static fn (string $name)=>(new AudioFeatures($store))->lookup($name.'.wav',$tmp);
$errors=[];
foreach ([52,90,123,186] as $expected) {
    $data=$get('click'.$expected);
    $errors[$expected]=isset($data['bpm'])?round(abs($expected-$data['bpm']),1):null;
    ensure($errors[$expected]!==null && $errors[$expected]<=2.5,'Click estimate '.$expected.' '.json_encode($data));
}
$accent=$get('accent');
ensure(!isset($accent['bpm']) || abs(($accent['bpm']>90?120:60)-$accent['bpm'])<=2,'Ambiguous accent is near either valid pulse level');
$keys=[];
foreach (['cmajor'=>'C major','aminor'=>'A minor','dmajor'=>'D major','dminor'=>'D minor'] as $name=>$key) $keys[$name]=$get($name)['key'] ?? null;
ensure(count(array_filter($keys))>=2 && !array_diff_assoc(array_filter($keys),['cmajor'=>'C major','aminor'=>'A minor','dmajor'=>'D major','dminor'=>'D minor']),
    'Reported chord fixture estimates should be correct '.json_encode($keys));
foreach (['silence','noise','bad'] as $file) {
    $data=$get($file);
    ensure(!isset($data['key']) && !isset($data['bpm']),'No false tonal or rhythmic labels for '.$file);
}
ensure($get('silence')['status']==='unknown','Silence');
ensure($get('bad')['status']==='failed','Corrupt audio');
ensure(!isset($get('bass')['key']),'Single sine is not a key');
ensure(!isset($get('tempochange')['bpm']) && !isset($get('keychange')['key']),'Avoid averaging distinct tempos or keys');
$bass=$get('bass');$close=$get('bassclose');$treble=$get('treble');
ensure(abs($bass['centroidHz']-180)<10 && abs($treble['centroidHz']-3600)<30,'Spectral accuracy');
ensure($bass['low']>.98 && $treble['high']>.98 && $bass['rmsDbfs']<-10,'Energy bands and dBFS');
$near=AudioFeatures::compare($bass,$close);$far=AudioFeatures::compare($bass,$treble);
ensure($near>.9 && $far<.55 && AudioFeatures::compare($bass,['status'=>'analyzed'])===null,'Acoustic grouping and missing features');
$ranked=[['score'=>.75,'file_path'=>'treble.wav','why'=>'Genre'],['score'=>.73,'file_path'=>'bassclose.wav','why'=>'Genre'],
    ['score'=>.60,'file_path'=>'absent.wav','why'=>'Artist']];
$base=$ranked;
ensure(VibeRanking::blendAudio($ranked,'silence.wav',$repo,$tmp)===0 && $base===$ranked,'No-feature fallback');
ensure(VibeRanking::blendAudio($ranked,'bass.wav',$repo,$tmp)===2 && $ranked[1]['score']>$ranked[0]['score'] && $ranked[2]===$base[2],'Audio ranks only measured candidates');
ensure($repo->lookup('bass.wav',$tmp,str_repeat('e',64))['status']==='stale','Content hash mismatch');
$file=AudioFeatures::directory($store).'/'.AudioFeatures::shard('click123.wav').'.json';
$original=file_get_contents($file);
$invalid=json_decode($original,true,12,JSON_THROW_ON_ERROR);
$invalid['tracks']['click123.wav']['tempoStrength']=1.5;
$invalid['tracks']['click123.wav']['key']='A major';
$invalid['tracks']['click123.wav']['keyStrength']=.14;
try {
    file_put_contents($file,json_encode($invalid,JSON_THROW_ON_ERROR));
    $data=$get('click123');
    ensure(!isset($data['bpm']) && !isset($data['key']),'Reject invalid confidence');
    $invalid['tracks']['click123.wav']['version']=0;
    file_put_contents($file,json_encode($invalid,JSON_THROW_ON_ERROR));
    ensure($get('click123')['status']==='stale','Reject stale algorithm version');
    file_put_contents($file,'{broken');
    ensure($get('click123')['status']==='pending','Damaged shard falls back');
} finally { file_put_contents($file,$original); }
touch($tmp.'/bass.wav',time()+20);
ensure($get('bass')['status']==='stale','Changed file stat');
echo 'AUDIO_SIGNAL '.json_encode(['tempoAbsoluteError'=>$errors,'accentBpm'=>$accent['bpm'] ?? null,'keys'=>$keys,
    'spectralHz'=>[$bass['centroidHz'],$treble['centroidHz']],'near'=>$near,'far'=>$far],JSON_THROW_ON_ERROR).PHP_EOL;
