<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'history'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="content-heading">
            <h1>Listening History</h1>
        </div>
        <?php if (empty($history)): ?>
            <div class="empty-state">
                <div class="empty-icon">🕐</div>
                <div class="empty-title">No history yet</div>
                <div class="empty-sub">Play some songs to build your history.</div>
            </div>
        <?php else: ?>
            <div class="song-list">
                <div class="song-list-header">
                    <span class="s-col-art"></span>
                    <span class="s-col-title">title</span>
                    <span class="s-col-dur">duration</span>
                    <span class="s-col-fav"></span>
                    <span class="s-col-play"></span>
                </div>
                <?php foreach ($history as $entry):
                    $hash = crc32($entry['title'] . $entry['artist']);
                    $hue = abs($hash) % 360;
                    $sat = 55 + (abs($hash + 13) % 25);
                    $lit = 35 + (abs($hash + 7) % 20);
                    $artBg = "hsl({$hue}, {$sat}%, {$lit}%)";
                    $initials = strtoupper(mb_substr($entry['title'], 0, 1, 'UTF-8') . mb_substr($entry['artist'], 0, 1, 'UTF-8'));
                    $hasCover = !empty($entry['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($entry['cover_path']) : '';
                    $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:{$artBg}";
                ?>
                    <div class="song-row" data-song-id="<?= (int) $entry['song_id'] ?>">
                        <span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($entry['title']) ?></span>
                            <span class="song-artist"><?= htmlspecialchars($entry['artist']) ?> · <?= htmlspecialchars($entry['listened_at']) ?></span>
                        </div>
                        <span class="s-col-dur"><?= !empty($entry['duration']) ? gmdate('i:s', (int) $entry['duration']) : '--:--' ?></span>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play">
                            <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($entry['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>">▶</button>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
