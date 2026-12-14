<?php

$root = dirname(__DIR__);
$head = file_get_contents($root . '/app/views/partials/head.php');
$sidebar = file_get_contents($root . '/app/views/partials/sidebar.php');
$history = file_get_contents($root . '/app/views/history/index.php');
$favorites = file_get_contents($root . '/app/views/favorites/index.php');
$songs = file_get_contents($root . '/app/views/songs/index.php');
$artists = file_get_contents($root . '/app/views/artists/index.php');
$artistDetail = file_get_contents($root . '/app/views/artists/view.php');
$albums = file_get_contents($root . '/app/views/albums/index.php');
$profile = file_get_contents($root . '/app/views/profile/index.php');
$upload = file_get_contents($root . '/app/views/songs/upload.php');
$sharedPlaylist = file_get_contents($root . '/app/views/playlists/share.php');
$home = file_get_contents($root . '/app/views/home/index.php');
$homeController = file_get_contents($root . '/app/controllers/HomeController.php');
$desktop = file_get_contents($root . '/public/assets/css/desktop.css');
$mobile = file_get_contents($root . '/public/assets/css/mobile.css');
$navigation = file_get_contents($root . '/public/assets/js/navigation.js');

$checks = [
    'desktop stylesheet is loaded only from 768px' => str_contains($head, 'desktop.css?v=20260719-6" media="(min-width: 768px)"'),
    'mobile stylesheet remains separately scoped' => str_contains($head, 'mobile.css?v=25') && str_contains($head, 'media="(max-width: 767.98px)"'),
    'sidebar brand uses the project icon' => str_contains($sidebar, '/assets/icons/icon.svg'),
    'desktop player reserves a 92px workspace' => str_contains($desktop, '--desktop-player-h: 92px'),
    'desktop song rows use stable grid columns' => str_contains($desktop, 'grid-template-columns: 32px 52px minmax(220px, 1fr)'),
    'desktop stylesheet is breakpoint guarded' => str_contains($desktop, '@media (min-width: 768px)'),
    'reduced motion is supported' => str_contains($desktop, '@media (prefers-reduced-motion: reduce)'),
    'theme toggle has one soft-navigation-aware handler' => substr_count($head, 'navigation.js?v=') === 1 && substr_count($head, "getElementById('theme-toggle')") === 0,
    'home keeps general shelves, lazy recommendations and actual resume' => str_contains($home, 'data-vibe-home') &&
        str_contains($home, 'data-home-play') && str_contains($home, 'data-resume-play') &&
        str_contains($homeController, '$playback->resume($uid)') && str_contains($home, 'trending-now') &&
        !str_contains($homeController, 'preferredMood'),
    'desktop and mobile navigation expose Home without removing Songs access' => str_contains($sidebar, '/home') && str_contains($mobile, '.home-shelf') && str_contains($head, 'player.js?v='),
    'theme toggle preserves its icon' => str_contains($navigation, "btn.querySelector('span')") && !str_contains($navigation, 'btn.textContent ='),
    'history declares its smaller table variant' => str_contains($history, 'song-list history-song-list') && str_contains($desktop, '.history-song-list > .song-row'),
    'history header and rows expose the same columns' => substr_count($history, 'class="s-col-q"') >= 2,
    'favorites declares its seven-column variant' => str_contains($favorites, 'song-list favorites-song-list') && str_contains($desktop, '.favorites-song-list > .song-row'),
    'favorite toggles use soft submit on primary listening views' => str_contains($songs, 'class="fav-form" data-soft-submit') && str_contains($favorites, '/favorites/toggle" data-soft-submit') && str_contains($home, 'class="home-card-favorite" data-soft-submit'),
    'song pagination separates desktop pages from mobile load more' => str_contains($songs, 'songs-pagination d-none d-md-block') && str_contains($songs, 'data-load-more-songs') && str_contains($songs, 'loadMoreSongs(button)'),
    'desktop pagination anchors to results after loading' => str_contains($songs, 'scrollToSongResults') && str_contains($songs, 'scrollToResults: true'),
    'mobile load more appends rows and announces the count' => str_contains($songs, "currentList.appendChild(row)") && str_contains($songs, 'data-results-count aria-live="polite"') && str_contains($mobile, '.mobile-load-more-button'),
    'mobile loading motion respects reduced motion' => str_contains($mobile, '.mobile-load-more-skeleton span, .song-row-enter { animation: none; }'),
    'soft submit restores scroll position after updating content' => str_contains($navigation, 'var scrollPosition = { x: window.scrollX, y: window.scrollY }') && str_contains($navigation, 'window.scrollTo(scrollPosition.x, scrollPosition.y)'),
    'soft navigation has a bounded fallback' => str_contains($navigation, 'requestController.abort()') && str_contains($navigation, 'signal: requestController.signal'),
    'artist detail links use reliable full navigation' => str_contains($artists, 'class="artist-card" data-no-pjax') && str_contains($artistDetail, 'class="artist-back-link" href="<?= BASE_URL ?>/artists" data-no-pjax'),
    'album detail declares a role-aware table variant' => str_contains($albums, 'album-song-list') && str_contains($desktop, '.album-song-list-admin > .song-row'),
    'profile uploads declare their compact table variant' => str_contains($profile, 'profile-upload-song-list') && str_contains($desktop, '.profile-upload-song-list > .song-row'),
    'profile has a distinct identity and security workspace' => str_contains($profile, 'profile-identity-panel') && str_contains($profile, 'profile-settings-layout') && str_contains($profile, 'profile-danger-panel'),
    'profile keeps dedicated desktop and mobile compositions' => str_contains($desktop, '.profile-identity-panel') && str_contains($mobile, '.profile-identity-panel') && str_contains($mobile, 'calc(var(--mobile-topbar-h) + 18px)'),
    'admin upload exposes separate batch and single modes' => str_contains($upload, 'data-upload-mode="batch"') && str_contains($upload, 'data-upload-mode="single"'),
    'batch queue supports retry remove and real upload progress' => str_contains($upload, 'data-queue-action="retry"') && str_contains($upload, 'data-queue-action="remove"') && str_contains($upload, 'request.upload.addEventListener'),
    'upload queue has dedicated desktop and mobile compositions' => str_contains($desktop, '.upload-file-columns') && str_contains($mobile, '.upload-file-item') && str_contains($mobile, 'grid-column: 1 / -1'),
    'single upload does not use simulated progress' => !str_contains($upload, 'Math.random()') && str_contains($upload, 'upload-progress-indeterminate'),
    'single upload has live catalog preview and real result state' => str_contains($upload, 'upload-live-preview') && str_contains($upload, 'single-result') && str_contains($upload, '/songs/upload-ajax'),
    'batch upload returns edit-ready results' => str_contains($upload, 'item.result = data') && str_contains($upload, 'batch-result-copy'),
    'shared playlists keep their compact public table' => str_contains($sharedPlaylist, 'shared-playlist-song-list') && str_contains($desktop, '.shared-playlist-song-list > .song-row'),
];

$failed = array_keys(array_filter($checks, static fn ($passed) => !$passed));
if ($failed) {
    fwrite(STDERR, "Desktop UI regression failed:\n- " . implode("\n- ", $failed) . "\n");
    exit(1);
}

echo "Desktop UI regression checks passed.\n";
