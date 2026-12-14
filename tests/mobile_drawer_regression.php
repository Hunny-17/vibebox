<?php

$drawerFile = dirname(__DIR__) . '/app/views/partials/mobile_drawer.php';
$drawer = file_get_contents($drawerFile);

function drawerExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

drawerExpect($drawer !== false, 'mobile drawer template could not be read');
drawerExpect(
    !preg_match('/<a\b[^>]*data-bs-dismiss=["\']offcanvas["\']/i', $drawer),
    'drawer links must not use Bootstrap dismiss because it cancels navigation'
);
$destinations = [
    '/songs/upload',
    '/home',
    '/songs',
    '/artists',
    '/charts',
    '/history',
    '/listening',
    '/library',
    '/admin',
    '/admin/songs',
    '/admin/albums',
    '/admin/users',
    '/admin/health',
    '/admin/logs',
    '/admin/uploads',
    '/profile',
];
drawerExpect(substr_count($drawer, 'data-no-pjax') === count($destinations),
    'existing drawer destinations must use full-page navigation');
drawerExpect(preg_match('~href="<\?= BASE_URL \?>/discover"[^\r\n]*data-discover-drawer~', $drawer) === 1,
    'Discover must request soft navigation after the drawer closes');

foreach ($destinations as $destination) {
    $href = 'href="<?= BASE_URL ?>' . $destination . '"';
    $isSafeDestination = false;
    foreach (preg_split('/\R/', $drawer) as $line) {
        if (str_contains($line, $href) && str_contains($line, 'data-no-pjax')) {
            $isSafeDestination = true;
            break;
        }
    }
    drawerExpect($isSafeDestination, "drawer destination {$destination} is not navigation-safe");
}

echo "Mobile drawer regression checks passed.\n";
