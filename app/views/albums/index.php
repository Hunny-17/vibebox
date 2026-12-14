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
        <div class="albums-page-header">
            <div>
                <h1>Albums</h1>
                <span class="albums-page-count"><?= count($albums) ?> <?= count($albums) === 1 ? 'album' : 'albums' ?></span>
            </div>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/albums/create" class="btn btn-primary albums-create-link">
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>New album</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="album-layout">
            <aside class="album-library" aria-label="Album library">
                <label class="album-filter" for="album-filter-input">
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="album-filter-input" type="search" placeholder="Find an album" autocomplete="off">
                </label>
                <div class="album-grid" id="album-grid">
                <?php if (empty($albums)): ?>
                    <div class="album-empty-library">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/></svg>
                        <p>No albums yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($albums as $album):
                        $hash = crc32($album['title'] . $album['artist']);
                        $hue = abs($hash) % 360;
                        $coverStyle = !empty($album['cover_path'])
                            ? 'background-image:url(' . COVER_URL . htmlspecialchars($album['cover_path']) . ')'
                            : 'background:hsl(' . $hue . ',55%,40%)';
                        $initials = strtoupper(mb_substr($album['title'], 0, 1, 'UTF-8') . mb_substr($album['artist'], 0, 1, 'UTF-8'));
                    ?>
                        <a href="<?= BASE_URL ?>/albums?id=<?= (int) $album['id'] ?>"
                           class="album-card <?= ($selected && (int) $selected['id'] === (int) $album['id']) ? 'active' : '' ?>"
                           data-album-search="<?= htmlspecialchars(mb_strtolower($album['title'] . ' ' . $album['artist'], 'UTF-8')) ?>">
                            <span class="album-cover" style="<?= $coverStyle ?>;background-size:cover;background-position:center">
                                <?php if (empty($album['cover_path'])): ?><?= htmlspecialchars($initials) ?><?php endif; ?>
                            </span>
                            <span class="album-card-copy">
                                <span class="album-title"><?= htmlspecialchars($album['title']) ?></span>
                                <span class="album-artist"><?= htmlspecialchars($album['artist']) ?></span>
                            </span>
                            <span class="album-count"><?= (int) $album['song_count'] ?></span>
                        </a>
                    <?php endforeach; ?>
                    <p class="album-filter-empty" id="album-filter-empty" hidden>No matching albums</p>
                <?php endif; ?>
                </div>
            </aside>

            <div class="album-detail-col">
                <?php if ($selected): ?>
                    <div class="album-detail-header">
                        <?php
                        $hash = crc32($selected['title'] . $selected['artist']);
                        $hue = abs($hash) % 360;
                        $coverStyle = !empty($selected['cover_path'])
                            ? 'background-image:url(' . COVER_URL . htmlspecialchars($selected['cover_path']) . ')'
                            : 'background:hsl(' . $hue . ',55%,40%)';
                        $initials = strtoupper(mb_substr($selected['title'], 0, 1, 'UTF-8') . mb_substr($selected['artist'], 0, 1, 'UTF-8'));
                        ?>
                        <span class="album-detail-cover" style="<?= $coverStyle ?>;background-size:cover;background-position:center">
                            <?php if (empty($selected['cover_path'])): ?><?= htmlspecialchars($initials) ?><?php endif; ?>
                        </span>
                        <div class="album-detail-copy">
                            <span class="album-detail-type">Album</span>
                            <h2><?= htmlspecialchars($selected['title']) ?></h2>
                            <p class="album-detail-artist"><?= htmlspecialchars($selected['artist']) ?></p>
                            <div class="album-detail-meta">
                                <span><?= count($songs) ?> <?= count($songs) === 1 ? 'song' : 'songs' ?></span>
                                <?php if (!empty($selected['year'])): ?><span><?= (int) $selected['year'] ?></span><?php endif; ?>
                                <?php if (!empty($selected['genre'])): ?><span><?= htmlspecialchars($selected['genre']) ?></span><?php endif; ?>
                            </div>
                            <?php if (!empty($songs)): ?>
                                <div class="album-detail-actions">
                                    <button type="button" class="btn btn-primary" onclick="playAllVisible()">
                                        <svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                        <span>Play</span>
                                    </button>
                                    <button type="button" class="btn-outline-primary" onclick="shuffleAllVisible()">
                                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></svg>
                                        <span>Shuffle</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (empty($songs)): ?>
                        <p class="empty">This album has no songs.</p>
                    <?php else: ?>
                        <div class="song-list album-song-list<?= ($_SESSION['role'] ?? '') === 'admin' ? ' album-song-list-admin' : '' ?>">
                            <div class="song-list-header">
                                <span class="s-col-num">#</span>
                                <span class="s-col-art"></span>
                                <span class="s-col-title">title</span>
                                <span class="s-col-dur">duration</span>
                                <span class="s-col-fav"></span>
                                <span class="s-col-play"></span>
                                <span class="s-col-q"></span>
                                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><span class="s-col-del"></span><?php endif; ?>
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
                                        <span class="song-artist"><a class="artist-link" href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($song['artist']) ?>"><?= htmlspecialchars($song['artist']) ?></a></span>
                                    </div>
                                    <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                                    <span class="s-col-fav">
                                        <form method="POST" action="<?= BASE_URL ?>/favorites/toggle" data-soft-submit>
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                            <button type="submit" class="fav-btn <?= $isFav ? 'active' : '' ?>" title="<?= $isFav ? 'Remove' : 'Add' ?>">
                                                <?php if ($isFav): ?>
                                                    <svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg>
                                                <?php else: ?>
                                                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    </span>
                                    <span class="s-col-play">
                                        <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                                    </span>
                                    <span class="s-col-q">
                                        <button type="button" class="queue-add-btn" data-queue-add title="Add to queue">+</button>
                                    </span>
                                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                    <span class="s-col-del">
                                        <form method="POST" action="<?= BASE_URL ?>/admin/albums/remove-song" data-soft-submit
                                              onsubmit="if(!this.dataset.confirmed){event.preventDefault();var form=this;confirmModal('Remove from album?',function(){form.dataset.confirmed='1';form.requestSubmit();})}">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                            <input type="hidden" name="album_id" value="<?= (int) $selected['id'] ?>">
                                            <button type="submit" class="song-del-btn" title="Remove from album"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg></button>
                                        </form>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="album-detail-empty">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 3v7"/></svg>
                        <h2>Select an album</h2>
                        <p>Choose one from your library to see its songs.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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

(function setupAlbumFilter() {
    var input = document.getElementById('album-filter-input');
    var empty = document.getElementById('album-filter-empty');
    if (!input) return;
    input.addEventListener('input', function () {
        var query = input.value.trim().toLocaleLowerCase();
        var visible = 0;
        document.querySelectorAll('#album-grid .album-card').forEach(function (card) {
            var matches = !query || (card.dataset.albumSearch || '').indexOf(query) !== -1;
            card.hidden = !matches;
            if (matches) visible++;
        });
        if (empty) empty.hidden = visible !== 0;
    });
})();
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
