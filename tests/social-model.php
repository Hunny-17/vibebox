<?php
// Only a disposable loopback sandbox with the baseline schema and migrations.
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/models/Social.php';
require __DIR__.'/../core/AudioQuality.php';
function checkSocial(bool $pass): void {
    if (!$pass) throw new RuntimeException('Social invariant failed at '.debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,1)[0]['line']);
}
function denied(callable $fn): void {
    try { $fn(); } catch (DomainException $e) { return; }
    throw new RuntimeException('Expected refusal');
}
$wave=AudioQuality::peaks(str_repeat("\0",440).pack('v',32768).str_repeat("\0",438));
checkSocial($wave['wide'][110]===32768 && $wave['narrow'][55]===32768 && array_sum($wave['wide'])===32768);
$port=(int)($argv[1]??0);
if ($port<10240 || $port>65535) exit("Supply disposable port >10239\n");
$db=new PDO("mysql:host=127.0.0.1;port=$port;dbname=vb40_test;charset=utf8mb4",'root','',
    [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
checkSocial((int)$db->query('SELECT @@port')->fetchColumn()===$port && $db->query('SELECT DATABASE()')->fetchColumn()==='vb40_test');
checkSocial((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===0);
define('UPLOAD_URL','/songs/');
define('COVER_URL','/covers/');
define('BASE_URL','');
$db->exec("INSERT INTO users(username,email,password) VALUES('A','a@example.invalid','!'),('B','b@example.invalid','!'),('C','c@example.invalid','!')");
$db->exec("INSERT INTO songs(title,artist,duration,file_path) VALUES ('One','Đông',18,'a.wav'),('Two','Two',25,'b.wav')");
$db->exec("INSERT INTO playlists(user_id,name,is_public) VALUES(1,'List',1)");
$db->exec('INSERT INTO playlist_songs(playlist_id,song_id) VALUES(1,1)');
$a=new Social($db,1);$b=new Social($db,2);$c=new Social($db,3);
$read=fn($model,$view='feed')=>$model->read(['view'=>$view],false);
checkSocial($a->ready() && count($read($a)['people'])===1);
$publish=['action'=>'privacy','public'=>'1','alerts'=>'1','taste'=>'1','compare_ok'=>'1'];
foreach ([$a,$b,$c] as $model) $model->write($publish);
$follow=['action'=>'follow','id'=>'1','on'=>'1'];
$b->write($follow);
$share=['action'=>'post','item'=>'song:1','nonce'=>str_repeat('a',32),'audience'=>'followers'];
$a->write($share);$a->write($share);
checkSocial(count($read($b)['posts'])===1 && !$read($c)['posts']);
denied(fn()=>$c->write(['action'=>'like','id'=>'1','on'=>'1']));
denied(fn()=>$b->write(['action'=>'comment','id'=>'1','song'=>'2','ms'=>'10','body'=>'!','nonce'=>str_repeat('b',32)]));
denied(fn()=>$b->write(['action'=>'comment','id'=>'1','song'=>'1','ms'=>'18000','body'=>'!','nonce'=>str_repeat('b',32)]));
$pins=['action'=>'pins','revision'=>'0','items'=>'song:1,song:2,playlist:1'];
$a->write($pins);
denied(fn()=>$a->write($pins));
denied(fn()=>$a->write(['revision'=>'1','items'=>'song:1,song:2,playlist:1,album:1']+$pins));
checkSocial(count($read($a)['pins'])===3);
$a->write(['item'=>'playlist:1','nonce'=>str_repeat('c',32),'audience'=>'public']+$share);
$id=$read($b)['posts'][0]['id'];
$b->write(['action'=>'save','id'=>$id,'on'=>'1']);
$b->write(['action'=>'repost','id'=>$id,'nonce'=>str_repeat('d',32),'audience'=>'public','song'=>'1','ms'=>'3000']);
checkSocial(count($read($c)['posts'])===2 && count($read($a,'notifications')['notices'])===2);
$db->exec('UPDATE playlists SET is_public=0');
checkSocial(!$read($c)['posts'] && !$read($b,'saved')['posts'] && count($read($a)['pins'])===2);
$a->write(['action'=>'block','id'=>'2','on'=>'1']);
checkSocial(!$read($b)['posts'] && !isset($read($a)['people'][2]));
denied(fn()=>$b->write($follow));
$a->write(['action'=>'block','id'=>'2','on'=>'0']);
checkSocial(!$read($b)['posts']);
$b->write($follow);
$a->write(['action'=>'privacy']);
$a->write(['action'=>'privacy','public'=>'1']);
$b->write($follow);
checkSocial(!$read($b)['posts'] && !$read($b)['people'][1]['match']);
echo "PASS privacy, block, follows, idempotence, comments, pins, repost, notices, revocation and peaks\n";
