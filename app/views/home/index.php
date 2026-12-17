<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'home'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content home-page">
        <div id="toast-container" aria-live="polite">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <header class="home-header">
            <div>
                <p class="home-greeting">Welcome back<?= $username !== '' ? ', ' . htmlspecialchars($username) : '' ?></p>
                <h1>Find the next song for this moment.</h1>
            </div>
            <a class="btn btn-primary home-library-link" href="<?= BASE_URL ?>/songs">Browse library</a>
        </header>

        <?php
        $renderShelf = static function (array $songs, array $options = []) use ($favorites, $_csrf_token): void {
            $sectionId = $options['id'];
            $title = $options['title'];
            $emptyTitle = $options['emptyTitle'];
            $emptyText = $options['emptyText'];
            ?>
            <section class="home-section" aria-labelledby="<?= htmlspecialchars($sectionId) ?>">
                <div class="home-section-heading">
                    <h2 class="signature-heading" id="<?= htmlspecialchars($sectionId) ?>"><?= $sectionId==='trending-now'?signatureIcon('top-tracks'):'' ?><?= htmlspecialchars($title) ?></h2>
                    <?php if (!empty($options['moreUrl'])): ?><a href="<?= htmlspecialchars($options['moreUrl']) ?>">See all</a><?php endif; ?>
                </div>
                <?php if (empty($songs)): ?>
                    <div class="home-empty-state">
                        <strong><?= htmlspecialchars($emptyTitle) ?></strong>
                        <span><?= htmlspecialchars($emptyText) ?></span>
                    </div>
                <?php else: ?>
                    <div class="home-shelf" data-home-shelf>
                        <?php foreach ($songs as $song):
                            $hasCover = !empty($song['cover_path']);
                            $hash = crc32($song['title'] . $song['artist']);
                            $hue = abs($hash) % 360;
                            $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                            $isFavorite = isset($favorites[(int) $song['id']]);
                            $coverUrl = $hasCover ? COVER_URL . $song['cover_path'] : '';
                            ?>
                            <article class="home-song-card" data-song-id="<?= (int) $song['id'] ?>">
                                <div class="home-card-art" style="<?= $hasCover ? 'background-image:url(' . htmlspecialchars($coverUrl) . ');background-size:cover;background-position:center' : 'background:hsl(' . $hue . ',55%,38%)' ?>">
                                    <?php if (!$hasCover): ?><span><?= htmlspecialchars($initials) ?></span><?php endif; ?>
                                    <button type="button" class="home-card-play" <?= isset($song['position_ms']) ? 'data-resume-play' : 'data-home-play' ?>
                                        <?php if (isset($song['position_ms'])): ?>data-position="<?= (int)$song['position_ms'] ?>" data-duration="<?= (int)$song['duration_ms'] ?>"<?php endif; ?>
                                        data-song-id="<?= (int) $song['id'] ?>"
                                        data-src="<?= htmlspecialchars(UPLOAD_URL . rawurlencode($song['file_path'])) ?>"
                                        data-cover="<?= htmlspecialchars($coverUrl) ?>"
                                        data-title="<?= htmlspecialchars($song['title']) ?>"
                                        data-artist="<?= htmlspecialchars($song['artist']) ?>"
                                        data-initials="<?= htmlspecialchars($initials) ?>"
                                        aria-label="<?= isset($song['position_ms']) ? 'Resume' : 'Play' ?> <?= htmlspecialchars($song['title']) ?>">
                                        <svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    </button>
                                </div>
                                <div class="home-card-copy">
                                    <strong title="<?= htmlspecialchars($song['title']) ?>"><?= htmlspecialchars($song['title']) ?></strong>
                                    <span title="<?= htmlspecialchars($song['artist']) ?>"><?= htmlspecialchars($song['artist']) ?></span>
                                    <small><?= !empty($song['album_name']) ? htmlspecialchars($song['album_name']) : (!empty($song['mood']) ? htmlspecialchars(ucfirst($song['mood'])) : 'Vibebox') ?></small>
                                </div>
                                <form method="POST" action="<?= BASE_URL ?>/favorites/toggle" class="home-card-favorite" data-soft-submit>
                                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                    <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                    <button type="submit" class="fav-btn <?= $isFavorite ? 'active' : '' ?>" aria-label="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>" title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>">
                                        <svg class="ui-icon <?= $isFavorite ? 'ui-icon-fill' : '' ?>" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg>
                                    </button>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php
        };
        if ($resume) $renderShelf($resume, ['id'=>'continue-listening','title'=>'Continue Listening','emptyTitle'=>'','emptyText'=>'','moreUrl'=>BASE_URL.'/library?collection=resume']);
        ?>
        <section class="home-section vibe-panel" data-vibe-home aria-labelledby="vibe-home-heading">
            <div class="home-section-heading"><h2 id="vibe-home-heading" class="signature-heading"><?= signatureIcon('made-for-you') ?>Recommendations</h2><a href="<?= BASE_URL ?>/recommendations/settings">Preferences</a></div>
            <template data-signature-template="daily"><?= signatureIcon('daily-mix') ?></template>
            <template data-signature-template="made"><?= signatureIcon('made-for-you') ?></template>
            <template data-signature-template="discovery"><?= signatureIcon('discovery') ?></template>
            <p class="vibe-status" role="status" data-vibe-status>Loading recommendations...</p>
            <div data-vibe-shelves></div>
        </section>
        <?php
        $renderShelf($trendingSongs, ['id' => 'trending-now', 'title' => 'Trending now', 'emptyTitle' => 'Nothing is trending yet.', 'emptyText' => 'Listening activity will surface the songs people return to.', 'moreUrl' => BASE_URL . '/charts']);
        $renderShelf($newReleases, ['id' => 'new-releases', 'title' => 'New to Vibebox', 'emptyTitle' => 'No catalog additions yet.', 'emptyText' => 'New uploads will appear here.', 'moreUrl'=>BASE_URL.'/discover?view=new']);
        ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
