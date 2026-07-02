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
                <div class="empty-icon">🎤</div>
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
                    <a href="<?= BASE_URL ?>/songs?q=<?= urlencode($artist['artist']) ?>" class="artist-card">
                        <span class="artist-card-art" style="background:hsl(<?= $hue ?>,55%,40%)"><?= htmlspecialchars($initials) ?></span>
                        <span class="artist-card-name"><?= htmlspecialchars($artist['artist']) ?></span>
                        <span class="artist-card-meta">
                            <?= (int) $artist['song_count'] ?> song<?= (int) $artist['song_count'] !== 1 ? 's' : '' ?>
                            <?php if ((int) $artist['total_plays'] > 0): ?> · ♪ <?= (int) $artist['total_plays'] ?><?php endif; ?>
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
