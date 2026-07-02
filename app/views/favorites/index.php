<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'favorites'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div id="skeleton" class="skeleton">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <div class="skeleton-row"><div class="skeleton-shimmer skeleton-art"></div><div class="skeleton-shimmer skeleton-line"></div><div class="skeleton-shimmer skeleton-line short"></div></div>
            <?php endfor; ?>
        </div>
        <?php if (empty($songs)): ?>
            <div class="empty-state">
                <div class="empty-icon">💔</div>
                <div class="empty-title">No favorites yet</div>
                <div class="empty-sub">Heart a song to add it here!</div>
            </div>
        <?php else: ?>
            <div class="content-heading">
                <h1>My Favorites ❤️</h1>
                <span class="song-count">(<?= count($songs) ?>)</span>
            </div>

            <div class="song-list">
                    <div class="song-list-header">
                        <span class="s-col-num">#</span>
                        <span class="s-col-art"></span>
                        <span class="s-col-title">title</span>
                        <span class="s-col-dur">duration</span>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play"></span>
                    </div>

                <?php $index = 1; ?>
                <?php foreach ($songs as $song): ?>
                    <?php
                    $hash = crc32($song['title'] . $song['artist']);
                    $hue = abs($hash) % 360;
                    $sat = 55 + (abs($hash + 13) % 25);
                    $lit = 35 + (abs($hash + 7) % 20);
                    $artBg = "hsl({$hue}, {$sat}%, {$lit}%)";
                    $initials = strtoupper(
                        mb_substr($song['title'], 0, 1, 'UTF-8')
                        . mb_substr($song['artist'], 0, 1, 'UTF-8')
                    );
                    $hasCover = !empty($song['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                    $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:{$artBg}";
                    ?>
                    <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                        <span class="s-col-num"><?= $index++ ?></span>
                        <span class="s-col-art">
                            <span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                        </span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                            <span class="song-artist"><?= htmlspecialchars($song['artist']) ?></span>
                            <?php if (!empty($song['mood']) || !empty($song['genre'])): ?>
                                <span class="song-tags">
                                    <?php if (!empty($song['mood'])): ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($song['mood']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($song['genre'])): ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($song['genre']) ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="s-col-dur"><?= !empty($song['duration']) ? gmdate('i:s', (int) $song['duration']) : '--:--' ?></span>
                        <span class="s-col-fav">
                            <form method="POST" action="<?= BASE_URL ?>/favorites/toggle">
                                <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                <button type="submit" class="fav-btn active" title="Remove from favorites">♥</button>
                            </form>
                        </span>
                        <span class="s-col-play">
                            <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>">▶</button>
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
