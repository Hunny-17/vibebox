<?php

$root = dirname(__DIR__);

function expectContains(string $file, string $needle, string $message): void
{
    $content = file_get_contents($file);
    if ($content === false || !str_contains($content, $needle)) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$schema = file_get_contents($root . '/vibebox.sql');
$playlistStart = strpos($schema, 'CREATE TABLE IF NOT EXISTS playlists');
$playlistEnd = strpos($schema, 'CREATE TABLE IF NOT EXISTS playlist_songs');
$playlistSchema = substr($schema, $playlistStart, $playlistEnd - $playlistStart);
if (!str_contains($playlistSchema, 'is_public TINYINT(1) NOT NULL DEFAULT 0')) {
    fwrite(STDERR, "FAIL: playlist privacy column is missing or has an unsafe default\n");
    exit(1);
}

expectContains($root . '/app/models/User.php', 'countActiveAdminsForUpdate', 'last-admin locking is missing');
expectContains($root . '/app/controllers/AdminController.php', 'The last active administrator cannot be demoted.', 'last-admin demotion guard is missing');
expectContains($root . '/app/models/User.php', 'The last active administrator cannot be deleted.', 'shared last-admin deletion guard is missing');
expectContains($root . '/app/controllers/ProfileController.php', '$userModel->deleteById($userId,', 'self-delete must use the guarded transaction');
expectContains($root . '/app/controllers/AdminController.php', 'The last active administrator cannot be suspended.', 'last-admin suspension guard is missing');
expectContains($root . '/public/index.php', "'/history/start'", 'listening-session route is missing');
expectContains($root . '/app/controllers/HistoryController.php', "['_listen_tickets']", 'server listening tickets are missing');
expectContains($root . '/app/controllers/PlaylistController.php', "empty(\$playlist['is_public'])", 'private playlist sharing guard is missing');
expectContains($root . '/app/models/Song.php', "['playlist_songs', 'favorites', 'listen_history']", 'song relation cleanup is missing');
expectContains($root . '/public/index.php', "['auth', 'requireAdmin']", 'admin-only route protection is missing');

echo "Business constraint regression checks passed.\n";
