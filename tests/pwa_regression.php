<?php

$root = dirname(__DIR__);
$head = file_get_contents($root . '/app/views/partials/head.php');
$rootWorker = file_get_contents($root . '/sw.js');
$publicWorker = file_get_contents($root . '/public/sw.js');
$offlineClient = file_get_contents($root . '/public/assets/js/offline.js');
$manifest = json_decode(file_get_contents($root . '/public/manifest.json'), true);
$manifestIcons = is_array($manifest['icons'] ?? null) ? $manifest['icons'] : [];
$iconPurposes = array_column($manifestIcons, 'purpose');

$checks = [
    'manifest sends hosting challenge credentials' => str_contains(
        $head,
        'crossorigin="use-credentials"'
    ),
    'service worker update bypasses HTTP cache' => str_contains(
        $head,
        "updateViaCache: 'none'"
    ),
    'service worker registration handles rejection' => str_contains(
        $head,
        '.catch(function() {})'
    ),
    'root worker serves cached audio ranges' => str_contains(
        $rootWorker,
        'rangeFromCachedResponse'
    ) && str_contains($rootWorker, 'status: 206'),
    'public worker serves cached audio ranges' => str_contains(
        $publicWorker,
        'rangeFromCachedResponse'
    ) && str_contains($publicWorker, 'status: 206'),
    'workers preserve the offline audio cache' => substr_count(
        $rootWorker . $publicWorker,
        "key !== AUDIO_CACHE"
    ) === 2,
    'offline client checks quota and supports removal' => str_contains(
        $offlineClient,
        'navigator.storage.estimate'
    ) && str_contains($offlineClient, 'cache.delete'),
    'offline client loads before the context menu' => strpos(
        $head,
        '/assets/js/offline.js'
    ) < strpos($head, '/assets/js/context-menu.js'),
    'manifest has standard and maskable icons' => in_array(
        'maskable',
        $iconPurposes,
        true
    ) && count($manifestIcons) >= 3,
    'manifest icon files exist' => file_exists(
        $root . '/public/assets/icons/icon-192.png'
    ) && file_exists(
        $root . '/public/assets/icons/icon-512.png'
    ) && file_exists(
        $root . '/public/assets/icons/maskable-512.png'
    ),
    'workers cache only complete responses' => substr_count(
        $rootWorker . $publicWorker,
        'response.status !== 200'
    ) === 2,
    'workers do not synthesize 503 responses' => !str_contains(
        $rootWorker . $publicWorker,
        'status: 503'
    ),
];

$failed = [];
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$passed) {
        $failed[] = $label;
    }
}

if ($failed) {
    exit(1);
}

echo 'PWA regression checks passed.' . PHP_EOL;
