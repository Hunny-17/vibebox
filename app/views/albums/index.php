<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'albums'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <h1>Albums</h1>

        <div class="album-layout">
            <div class="album-grid">
                <?php if (empty($albums)): ?>
                    <p class="empty">No albums yet.</p>
                <?php else: ?>
                    <?php foreach ($albums as $album):
                        $hash = crc32($album['title'] . $album['artist']);
                        $hue = abs($hash) % 360;
                        $coverStyle = !empty($album['cover_path'])
                            ? 'background-image:url(' . BASE_URL . '/uploads/covers/' . htmlspecialchars($album['cover_path']) . ')'
                            : 'background:hsl(' . $hue . ',55%,40%)';
                        $initials = strtoupper(mb_substr($album['title'], 0, 1, 'UTF-8') . mb_substr($album['artist'], 0, 1, 'UTF-8'));
                    ?>
                        <a href="<?= BASE_URL ?>/albums?id=<?= (int) $album['id'] ?>"
                           class="album-card <?= ($selected && (int) $selected['id'] === (int) $album['id']) ? 'active' : '' ?>">
                            <span class="album-cover" style="<?= $coverStyle ?>;background-size:cover;background-position:center">
                                <?php if (empty($album['cover_path'])): ?><?= htmlspecialchars($initials) ?><?php endif; ?>
                            </span>
                            <span class="album-title"><?= htmlspecialchars($album['title']) ?></span>
                            <span class="album-artist"><?= htmlspecialchars($album['artist']) ?></span>
                            <span class="album-count"><?= (int) $album['song_count'] ?> songs</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="album-detail-col">
                <?php if ($selected): ?>
                    <div class="album-detail-header">
                        <?php
                        $hash = crc32($selected['title'] . $selected['artist']);
                        $hue = abs($hash) % 360;
                        $coverStyle = !empty($selected['cover_path'])
                            ? 'background-image:url(' . BASE_URL . '/uploads/covers/' . htmlspecialchars($selected['cover_path']) . ')'
                            : 'background:hsl(' . $hue . ',55%,40%)';
                        $initials = strtoupper(mb_substr($selected['title'], 0, 1, 'UTF-8') . mb_substr($selected['artist'], 0, 1, 'UTF-8'));
                        ?>
                        <span class="album-detail-cover" style="<?= $coverStyle ?>;background-size:cover;background-position:center">
                            <?php if (empty($selected['cover_path'])): ?><?= htmlspecialchars($initials) ?><?php endif; ?>
                        </span>
                        <div>
                            <h2><?= htmlspecialchars($selected['title']) ?></h2>
                            <p class="album-detail-artist"><?= htmlspecialchars($selected['artist']) ?></p>
                            <?php if (!empty($selected['year'])): ?>
                                <p class="album-detail-year"><?= (int) $selected['year'] ?></p>
                            <?php endif; ?>
                            <?php if (!empty($selected['genre'])): ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($selected['genre']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (empty($songs)): ?>
                        <p class="empty">This album has no songs.</p>
                    <?php else: ?>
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
                            <?php foreach ($songs as $song):
                                $isFav = isset($favorites[(int) $song['id']]);
                                $artBg = 'hsl(' . (abs(crc32($song['title'] . $song['artist'])) % 360) . ',55%,40%)';
                                $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                                $hasCover = !empty($song['cover_path']);
                                $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                                $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:{$artBg}";
                            ?>
                                <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                                    <span class="s-col-num"><?= $index++ ?></span>
                                    <span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                                    <div class="s-col-title">
                                        <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                                        <span class="song-artist"><?= htmlspecialchars($song['artist']) ?></span>
                                    </div>
                                    <span class="s-col-dur"><?= !empty($song['duration']) ? gmdate('i:s', (int) $song['duration']) : '--:--' ?></span>
                                    <span class="s-col-fav">
                                        <form method="POST" action="<?= BASE_URL ?>/favorites/toggle">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                            <button type="submit" class="fav-btn <?= $isFav ? 'active' : '' ?>" title="<?= $isFav ? 'Remove' : 'Add' ?>"><?= $isFav ? '♥' : '♡' ?></button>
                                        </form>
                                    </span>
                                    <span class="s-col-play">
                                        <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>">▶</button>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="empty">Select an album to view its songs.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
