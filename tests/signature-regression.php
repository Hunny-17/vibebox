<?php
require __DIR__.'/../app/views/partials/signature_icons.php';
$path=__DIR__.'/../Vibebox_Bright_Signature_SVG_Reference.html';
$reference=file_get_contents($path);
preg_match_all('~<figure data-icon="([a-z-]+)">(<svg.*?</svg>)<figcaption>(.*?)<small>~s',$reference,$matches,PREG_SET_ORDER);
if (count($matches)!==12 || count(signatureIcons())!==12) throw new RuntimeException('Expected 12 approved SVGs');
foreach ($matches as [,$id,$svg,$label]) {
    if ((signatureIcons()[$id] ?? null)!==[$label,$svg]) throw new RuntimeException('SVG differs: '.$id);
    if (!str_contains($svg,'stroke-width="2"') || !str_contains($svg,'aria-hidden="true"')) throw new RuntimeException('Missing approved defaults');
}
echo "PASS 12/12 source SVGs exactly match approved HTML\n";
