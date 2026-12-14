<?php

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/AdminController.php');
$sidebar = file_get_contents($root . '/app/views/partials/admin_sidebar.php');
$drawer = file_get_contents($root . '/app/views/partials/mobile_drawer.php');
$dashboard = file_get_contents($root . '/app/views/admin/dashboard.php');
$songs = file_get_contents($root . '/app/views/admin/songs.php');
$albums = file_get_contents($root . '/app/views/admin/albums.php');
$users = file_get_contents($root . '/app/views/admin/users.php');
$uploads = file_get_contents($root . '/app/views/admin/uploads.php');
$health = file_get_contents($root . '/app/views/admin/health.php');
$logs = file_get_contents($root . '/app/views/admin/logs.php');
$editSong = file_get_contents($root . '/app/views/admin/edit_song.php');
$editAlbum = file_get_contents($root . '/app/views/admin/edit_album.php');
$editUser = file_get_contents($root . '/app/views/admin/edit_user.php');
$userDetail = file_get_contents($root . '/app/views/admin/user_detail.php');
$uploadSong = file_get_contents($root . '/app/views/songs/upload.php');
$desktop = file_get_contents($root . '/public/assets/css/desktop.css');
$mobile = file_get_contents($root . '/public/assets/css/mobile.css');

$checks = [
    'sidebar groups the admin information architecture' => str_contains($sidebar, 'Overview') && str_contains($sidebar, 'Catalog') && str_contains($sidebar, 'People') && str_contains($sidebar, 'Operations'),
    'desktop and mobile admin navigation expose song upload' => str_contains($sidebar, '/songs/upload') && str_contains($drawer, '/songs/upload'),
    'dashboard exposes attention metrics and activity sections' => str_contains($dashboard, 'admin-attention-list') && str_contains($dashboard, 'admin-dashboard-grid') && str_contains($controller, 'songsNeedAttention'),
    'dashboard uses real listening pulse and trending song data' => str_contains($dashboard, 'admin-listening-pulse') && str_contains($controller, 'dailyListenRows') && str_contains($controller, 'trendingSong'),
    'catalog managers keep their existing batch endpoints' => str_contains($songs, '/admin/songs/batch-delete') && str_contains($songs, '/admin/songs/batch-edit') && str_contains($albums, '/admin/albums/batch-delete'),
    'catalog tables include mobile data labels' => substr_count($songs, 'data-label=') >= 8 && substr_count($albums, 'data-label=') >= 6,
    'empty songs state cannot dereference missing batch controls' => str_contains($songs, 'if (!deleteBtn || !editBtn) return;') && str_contains($songs, 'if (selectAllBtn) selectAllBtn.addEventListener'),
    'song manager filters are URL-backed and keep alternate views' => str_contains($songs, 'admin-song-filters') && str_contains($songs, 'admin-view-switch') && str_contains($controller, 'allowedStatuses') && str_contains($controller, 'query_title'),
    'song selection exposes an accessible mobile action state' => str_contains($songs, 'admin-selection-status') && str_contains($songs, "classList.toggle('has-selection'") && str_contains($songs, "classList.toggle('is-selected'") && str_contains($mobile, '.admin-manager-toolbar.has-selection'),
    'batch edit modal traps focus and restores its trigger' => str_contains($songs, "event.key !== 'Tab'") && str_contains($songs, 'lastModalTrigger.focus()') && str_contains($songs, 'aria-describedby="batch-edit-description"'),
    'upload workspace can recover or cancel unfinished work' => str_contains($uploadSong, 'retry-failed-btn') && str_contains($uploadSong, 'cancel-batch-btn') && str_contains($uploadSong, 'single-cancel-btn') && str_contains($uploadSong, "window.addEventListener('beforeunload'") && str_contains($uploadSong, 'batchRequests'),
    'user manager preserves search and role operations' => str_contains($users, 'name="q"') && str_contains($users, '/admin/users/toggle-role') && str_contains($users, '/admin/users/ban'),
    'operations pages retain destructive action protection' => str_contains($uploads, 'name="_token"') && str_contains($health, 'confirm(') && str_contains($logs, 'confirm('),
    'admin edit pages use the shared form surface' => str_contains($editSong, 'admin-form-panel') && str_contains($editAlbum, 'admin-form-panel') && str_contains($editUser, 'admin-form-panel'),
    'user detail uses a responsive identity header' => str_contains($userDetail, 'admin-user-hero') && str_contains($desktop, '.admin-user-hero') && str_contains($mobile, '.admin-user-hero'),
    'desktop admin tables remain dense' => str_contains($desktop, '.admin-data-table') && str_contains($desktop, 'min-width: 860px'),
    'mobile admin tables become labeled cards' => str_contains($mobile, '.admin-data-table thead { display: none; }') && str_contains($mobile, 'content: attr(data-label)'),
    'admin modal has a safe stacking fallback' => str_contains($desktop, 'var(--z-modal, 1050)') && str_contains($mobile, 'var(--z-modal, 1050)'),
];

$failed = array_keys(array_filter($checks, static fn ($passed) => !$passed));
if ($failed) {
    fwrite(STDERR, "Admin UI regression failed:\n- " . implode("\n- ", $failed) . "\n");
    exit(1);
}

echo "Admin UI regression checks passed.\n";
