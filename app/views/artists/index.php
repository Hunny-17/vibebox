<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'artists'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="content-heading">
            <h1>Artists</h1>
            <span class="song-count">(<?= count($artists) ?>)</span>
        </div>

        <?php if (empty($artists)): ?>
            <div class="empty-state">
                <div class="empty-icon"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><path d="M12 19v3"/></svg></div>
                <div class="empty-title">No artists yet</div>
                <div class="empty-sub">Upload some songs to see artists here.</div>
            </div>
        <?php else: ?>
            <div class="artist-grid">
                <?php foreach ($artists as $artist): ?>
                    <?php
                    $hash = crc32($artist['artist']);
                    $hue = abs($hash) % 360;
                    $initials = strtoupper(mb_substr($artist['artist'], 0, 2, 'UTF-8'));
                    ?>
                    <a href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($artist['artist']) ?>" class="artist-card" data-no-pjax>
                        <span class="artist-card-art" style="background:hsl(<?= $hue ?>,55%,40%)"><?= htmlspecialchars($initials) ?></span>
                        <span class="artist-card-name"><?= htmlspecialchars($artist['artist']) ?></span>
                        <span class="artist-card-meta">
                            <?= (int) $artist['song_count'] ?> song<?= (int) $artist['song_count'] !== 1 ? 's' : '' ?>
                            <?php if ((int) $artist['total_plays'] > 0): ?>
                                · <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg> <?= (int) $artist['total_plays'] ?>
                            <?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
