<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'artists'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content artist-detail-page">
        <?php
        $artistHash = crc32($artistName);
        $artistHue = abs($artistHash) % 360;
        $artistInitials = strtoupper(mb_substr($artistName, 0, 2, 'UTF-8'));
        ?>
        <a class="artist-back-link" href="<?= BASE_URL ?>/artists" data-no-pjax>
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg><span>All artists</span>
        </a>
        <section class="artist-detail-hero">
            <span class="artist-detail-art" style="background:hsl(<?= $artistHue ?>,55%,40%)"><?= htmlspecialchars($artistInitials) ?></span>
            <div class="artist-detail-copy">
                <span class="artist-detail-kicker">Artist</span>
                <h1><?= htmlspecialchars($artistName) ?></h1>
                <div class="artist-detail-meta">
                    <span><?= count($songs) ?> <?= count($songs) === 1 ? 'song' : 'songs' ?></span>
                    <?php if ($albumCount > 0): ?><span><?= $albumCount ?> <?= $albumCount === 1 ? 'album' : 'albums' ?></span><?php endif; ?>
                    <?php if ($totalPlays > 0): ?><span><?= number_format($totalPlays) ?> plays</span><?php endif; ?>
                </div>
                <div class="artist-detail-actions">
                    <button type="button" class="btn btn-primary" onclick="playAllVisible()"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg><span>Play</span></button>
                    <button type="button" class="btn-outline-primary" onclick="shuffleAllVisible()"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></svg><span>Shuffle</span></button>
                </div>
            </div>
        </section>
        <?php if ($relatedArtists): ?>
            <section class="discover-band" aria-labelledby="artist-related-heading">
                <h2 id="artist-related-heading">Related Artists</h2>
                <ul class="discover-entities">
                    <?php foreach ($relatedArtists as $related): ?>
                        <li><a href="<?= BASE_URL ?>/artists/view?name=<?= rawurlencode($related['artist']) ?>"><?= htmlspecialchars($related['artist']) ?></a>
                            <small><?= (int)$related['albums'] > 0 ? 'Shared album in Vibebox' : 'Shared genre: ' . htmlspecialchars($related['shared_genre']) ?></small></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <section class="artist-songs-section" aria-labelledby="artist-popular-heading">
            <div class="artist-section-heading">
                <div><span>Top tracks</span><h2 id="artist-popular-heading">Popular with listeners</h2></div>
                <?php if ($totalDuration > 0): ?><span><?= Validator::duration($totalDuration) ?> total duration</span><?php endif; ?>
            </div>
            <div class="song-list album-song-list artist-song-list">
                <div class="song-list-header"><span class="s-col-num">#</span><span class="s-col-art"></span><span class="s-col-title">title</span><span class="s-col-dur">duration</span><span class="s-col-fav"></span><span class="s-col-play"></span><span class="s-col-q"></span></div>
                <?php foreach ($songs as $index => $song):
                    $hash = crc32($song['title'] . $song['artist']);
                    $hue = abs($hash) % 360;
                    $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                    $hasCover = !empty($song['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                    $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : 'background:hsl(' . $hue . ',55%,40%)';
                    $isFavorite = isset($favorites[(int) $song['id']]);
                ?>
                    <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                        <span class="s-col-num"><?= $index + 1 ?></span><span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                        <div class="s-col-title"><span class="song-title"><?= htmlspecialchars($song['title']) ?></span><span class="song-artist"><?php if (!empty($song['album_name'])): ?><?= htmlspecialchars($song['album_name']) ?> <span aria-hidden="true">&middot;</span> <?php endif; ?><?= number_format((int) ($song['play_count'] ?? 0)) ?> plays</span></div>
                        <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                        <span class="s-col-fav"><form method="POST" action="<?= BASE_URL ?>/favorites/toggle" data-soft-submit><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>"><button type="submit" class="fav-btn <?= $isFavorite ? 'active' : '' ?>" title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>"><svg class="ui-icon<?= $isFavorite ? ' ui-icon-fill' : '' ?>" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg></button></form></span>
                        <span class="s-col-play"><button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" data-artist="<?= htmlspecialchars($song['artist'] ?? '') ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button></span>
                        <span class="s-col-q"><button class="queue-add-btn" data-queue-add title="Add to queue">+</button></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<script>
function addToQueue(id, src, cover, title, artist, initials, row) {
    if (window.VibeboxPlayer) window.VibeboxPlayer.addToQueue({ id: id, src: src, cover: cover || '', title: title, artist: artist, initials: initials, rowEl: row });
}
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
