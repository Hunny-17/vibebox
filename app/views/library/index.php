<?php require __DIR__ . '/../partials/head.php'; ?>
<body><div class="app-layout">
    <?php $active='library'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content smart-library" data-library>
        <?php $h = static fn ($value) => htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); ?>
        <header class="smart-heading"><h1 class="signature-heading"><?= signatureIcon('smart-library') ?>Smart Library</h1><a href="<?= BASE_URL ?>/library/smart">Smart Playlists</a></header>
        <nav class="smart-collections" aria-label="Collections">
            <a href="<?= BASE_URL ?>/library"<?= $filter['collection'] === '' ? ' aria-current="page"' : '' ?>>All tracks</a>
            <?php foreach ($collections as $key=>[$name,$description]): ?>
                <a href="<?= BASE_URL ?>/library?collection=<?= $key ?>&amp;view=<?= $mode ?>"<?= $key === $filter['collection'] ? ' aria-current="page"' : '' ?>><?= $name ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($filter['collection']): ?><h2 class="signature-heading"><?= signatureIcon(['repeat'=>'on-repeat','top'=>'top-tracks','deep'=>'hidden-gems'][$filter['collection']] ?? '') ?><?= $collections[$filter['collection']][0] ?></h2><p class="smart-muted"><?= $collections[$filter['collection']][1] ?></p><?php endif; ?>
        <form method="get" action="<?= BASE_URL ?>/library" class="smart-filters" data-library-filter>
            <input type="hidden" name="collection" value="<?= $h($filter['collection']) ?>">
            <label>Search <input name="q" type="search" maxlength="100" value="<?= $h($filter['q']) ?>"></label>
            <?php foreach (['artist'=>'Artist','album'=>'Album','genre'=>'Genre'] as $key=>$label): ?>
                <label><?= $label ?> <input name="<?= $key ?>" maxlength="100" value="<?= $h($filter[$key]) ?>"></label>
            <?php endforeach; ?>
            <label>Sort <select name="sort"<?= $filter['collection'] && !in_array($filter['collection'],['unplayed','favorite-artists'],true) ? ' disabled' : '' ?>>
                <?php foreach (['title'=>'Title','added'=>'Date added','plays'=>'Your qualified plays','last'=>'Last qualified play'] as $key=>$label): ?>
                    <option value="<?= $key ?>"<?= $key === $filter['sort'] ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>View <select name="view"><option value="list">List</option><option value="grid"<?= $mode==='grid'?' selected':'' ?>>Grid</option></select></label>
            <label class="smart-checkbox"><input type="checkbox" name="favorites" value="1"<?= $filter['favorites']?' checked':'' ?>> Favorites only</label>
            <button type="submit">Apply</button>
        </form>
        <?php if ($result['unavailable']): ?>
            <p>Continue Listening is unavailable. It requires Listening Foundation and <a href="<?= BASE_URL ?>/listening/privacy">resume consent</a>.</p>
        <?php elseif (!$result['rows']): ?>
            <p>No tracks match this view. <a href="<?= BASE_URL ?>/library">Browse all tracks</a></p>
        <?php else: ?>
            <?php if ($filter['collection'] !== 'resume'): ?>
                <div class="smart-toolbar" data-library-play>
                    <button type="button" data-snapshot="play">Play</button>
                    <button type="button" data-snapshot="shuffle">Shuffle</button>
                    <button type="button" data-snapshot="queue">Add to Queue</button>
                </div>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/library/bulk" data-library-bulk>
                <input type="hidden" name="_token" value="<?= $h($_csrf_token) ?>">
                <div class="smart-toolbar">
                    <label class="smart-checkbox"><input type="checkbox" data-select-page> Select page</label>
                    <button type="button" data-queue-selected>Add selected to Queue</button>
                    <select name="playlist" aria-label="Target playlist"><option value="">Choose playlist</option>
                        <?php foreach ($destinations as $target): ?><option value="<?= (int)$target['id'] ?>"><?= $h($target['name']) ?></option><?php endforeach; ?>
                    </select>
                    <button name="action" value="playlist">Add selected to Playlist</button>
                    <button name="action" value="unfavorite">Remove selected from Favorites</button>
                </div>
                <div class="smart-tracks smart-<?= $mode ?>">
                    <?php foreach ($result['rows'] as $track):
                        $src = UPLOAD_URL . rawurlencode($track['file_path']);
                        $cover = $track['cover_path'] ? COVER_URL . rawurlencode($track['cover_path']) : '';
                    ?>
                        <article class="smart-track" data-library-track data-id="<?= (int)$track['id'] ?>" data-title="<?= $h($track['title']) ?>"
                            data-artist="<?= $h($track['artist']) ?>" data-src="<?= $h($src) ?>" data-cover="<?= $h($cover) ?>">
                            <input type="checkbox" name="track[]" value="<?= (int)$track['id'] ?>" aria-label="Select <?= $h($track['title']) ?>">
                            <?php if ($cover): ?><img src="<?= $h($cover) ?>" alt="" width="56" height="56" loading="lazy">
                            <?php else: ?><span class="smart-art" aria-hidden="true"><?= $h(mb_substr($track['title'],0,1)) ?></span><?php endif; ?>
                            <div class="smart-track-meta"><strong><?= $h($track['title']) ?></strong>
                                <span><?= $h($track['artist']) ?></span>
                                <?php if ($track['album'] || $track['genre']): ?><small><?= $h(implode(' · ',array_filter([$track['album'],$track['genre']]))) ?></small><?php endif; ?>
                            </div>
                            <button type="button" <?= isset($track['position_ms']) ? 'data-resume-play' : 'data-library-track-play' ?>
                                <?php if (isset($track['position_ms'])): ?> data-song-id="<?= (int)$track['id'] ?>" data-title="<?= $h($track['title']) ?>"
                                data-artist="<?= $h($track['artist']) ?>" data-src="<?= $h($src) ?>" data-cover="<?= $h($cover) ?>"
                                data-position="<?= (int)$track['position_ms'] ?>" data-duration="<?= (int)$track['duration_ms'] ?>"<?php endif; ?>
                                aria-label="<?= isset($track['position_ms'])?'Resume':'Play' ?> <?= $h($track['title']) ?>">
                                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m8 5 12 7-12 7Z"/></svg>
                            </button>
                        </article>
                    <?php endforeach; ?>
                </div>
            </form>
        <?php endif; ?>
        <p class="smart-status" data-library-status role="status"></p>
        <?php $link = static fn ($p) => '?' . $h(http_build_query(array_filter($filter) + ['view'=>$mode,'page'=>$p])); ?>
        <?php if ($page>1 || $result['more']): ?><nav class="smart-pagination" aria-label="Library pages">
            <?php if ($page>1): ?><a href="<?= $link($page-1) ?>">Previous</a><?php endif; ?>
            <span>Page <?= $page ?></span>
            <?php if ($result['more'] && $page<500): ?><a href="<?= $link($page+1) ?>">Next</a><?php endif; ?>
        </nav><?php endif; ?>
    </main>
</div><?php require __DIR__ . '/../partials/player_bar.php'; ?></body></html>
