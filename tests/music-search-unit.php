<?php
require __DIR__.'/../core/MusicSearch.php';
function checkSearch(bool $ok,string $why): void { if (!$ok) throw new RuntimeException($why); }
checkSearch(MusicSearch::rank('Sơn Tùng','Sơn Tùng')===100,'Exact Vietnamese');
checkSearch(MusicSearch::rank('son tung','Sơn Tùng')===90,'Accent folding');
checkSearch(MusicSearch::rank('  da   lat ','Đà Lạt')===90,'Whitespace and D folding');
checkSearch(MusicSearch::rank("So\u{031B}n Tu\u{0300}ng",'Sơn Tùng')>=90,'Canonical Unicode');
checkSearch(MusicSearch::rank('東京','東京事変')===80,'Multilingual prefix');
checkSearch(MusicSearch::rank('aurorra','Aurora')===60,'Bounded typo');
checkSearch(MusicSearch::rank('unrelated','Aurora')===0,'No unrelated fallback');
$p=MusicSearch::parse('Electronic 120–140 BPM B♭ thứ',[]);
checkSearch($p['term']==='Electronic' && $p['filters']===['min'=>120,'max'=>140,'key'=>'A# minor'],'Range, alias and retained text');
foreach ([['120 BPM',['min'=>'90']],['44 BPM',['mode'=>'invalid']],['120–90 BPM',[]],['A minor',['mode'=>'major']]] as [$q,$f]) {
    try { MusicSearch::parse($q,$f); throw new RuntimeException('Invalid filter accepted'); }
    catch (InvalidArgumentException) {}
}
echo "PASS Music Search normalization, ranking and parsed filters\n";
