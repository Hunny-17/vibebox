<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
<div class="card card-auth" style="max-width:600px">
    <div class="card-body">
        <div style="text-align:center;margin-bottom:1.5rem">
            <h1 style="font-size:1.25rem;margin-bottom:0.25rem"><?= htmlspecialchars($playlist['name']) ?></h1>
            <p style="color:var(--text-muted);font-size:0.875rem;margin:0">By <?= htmlspecialchars($owner ?? 'Unknown') ?> · <?= count($songs) ?> songs</p>
        </div>

        <?php if (empty($songs)): ?>
            <p class="empty">This playlist is empty.</p>
        <?php else: ?>
            <div class="song-list shared-playlist-song-list">
                <?php $index = 1; foreach ($songs as $song):
                    $hash = crc32($song['title'] . $song['artist']);
                    $hue = abs($hash) % 360;
                    $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                    $hasCover = !empty($song['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                    $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:hsl({$hue},55%,40%)";
                ?>
                    <div class="song-row">
                        <span class="s-col-num"><?= $index++ ?></span>
                        <span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                            <span class="song-artist"><?= htmlspecialchars($song['artist']) ?></span>
                        </div>
                        <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:2rem">
            <p style="color:var(--text-muted);font-size:0.8rem">
                Shared via <a href="<?= BASE_URL ?>" style="color:var(--primary)">Vibebox</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
