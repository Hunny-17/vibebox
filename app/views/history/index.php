<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'history'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="toast-msg toast-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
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
                ?>
                    <div class="song-row" data-song-id="<?= (int) $entry['song_id'] ?>">
                        <span class="s-col-art"><span class="song-art" style="background:<?= $artBg ?>"><?= htmlspecialchars($initials) ?></span></span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($entry['title']) ?></span>
                            <span class="song-artist"><?= htmlspecialchars($entry['artist']) ?> · <?= htmlspecialchars($entry['listened_at']) ?></span>
                        </div>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play">
                            <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($entry['file_path']) ?>" title="Play">▶</button>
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
