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
                <div class="empty-icon">&hearts;</div>
                <div class="empty-title">No favorites yet</div>
                <div class="empty-sub">Heart a song to add it here!</div>
            </div>
        <?php else: ?>
            <div class="content-heading">
                <h1 class="signature-heading"><?= signatureIcon('favorites') ?>My Favorites</h1>
                <span class="song-count">(<?= count($songs) ?>)</span>
            </div>

            <div class="song-list favorites-song-list">
                    <div class="song-list-header">
                        <span class="s-col-num">#</span>
                        <span class="s-col-art"></span>
                        <span class="s-col-title">title</span>
                        <span class="s-col-dur">duration</span>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play"></span>
                        <span class="s-col-q"></span>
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
                        <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                        <span class="s-col-fav">
                            <form method="POST" action="<?= BASE_URL ?>/favorites/toggle" data-soft-submit>
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                <button type="submit" class="fav-btn active" title="Remove from favorites"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg></button>
                            </form>
                        </span>
                        <span class="s-col-play">
                            <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                        </span>
                        <span class="s-col-q">
                            <button type="button" class="queue-add-btn" data-queue-add title="Add to queue">+</button>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a href="?page=<?= $page - 1 ?>" class="page-link">Prev</a></li>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a href="?page=<?= $i ?>" class="page-link"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item"><a href="?page=<?= $page + 1 ?>" class="page-link">Next</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<script>
function addToQueue(id, src, cover, title, artist, initials, row) {
    if (window.VibeboxPlayer) {
        window.VibeboxPlayer.addToQueue({
            id: id, src: src, cover: cover || '', title: title,
            artist: artist, initials: initials, rowEl: row
        });
    }
}
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
