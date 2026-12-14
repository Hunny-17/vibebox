<?php require __DIR__.'/../partials/head.php'; ?>
<body>
<?php
$h=static fn ($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$url=static fn (array $p=[])=>BASE_URL.'/discover'.($p?'?'.http_build_query($p):'');
$options=array_filter(['view'=>$kind,'genre'=>$genre,'tab'=>$tab,'days'=>$days,'artist'=>$artist,'song'=>$song,'album'=>$album]);
?>
<div class="app-layout<?= !$uid?' discover-guest':'' ?>">
    <?php if ($uid): ?>
        <?php $active='discover'; require __DIR__.'/../partials/sidebar.php'; ?>
    <?php else: ?>
        <header class="discover-guest-nav"><a href="<?= BASE_URL ?>/"><img src="<?= ASSET_URL ?>/assets/icons/icon.svg" width="30" height="30" alt=""> Vibebox</a>
            <a href="<?= BASE_URL ?>/login">Sign in</a></header>
    <?php endif; ?>
    <main class="main-content discover-page" data-discover-page data-discover-signed="<?= $uid?'1':'0' ?>">
        <header class="discover-heading">
            <?php if ($kind!=='hub'): ?><a href="<?= $url() ?>">Discover</a><?php endif; ?>
            <h1 class="signature-heading"><?= signatureIcon($kind==='gems'?'hidden-gems':'discovery') ?><?= $h($heading) ?></h1>
            <?php if ($seed): ?><p><?= $h($seed['title']) ?> · <?= $h($seed['artist']) ?></p><?php endif; ?>
            <?php if ($albumInfo): ?><p><?= $h($albumInfo['artist']) ?></p><?php endif; ?>
            <?php if ($kind==='artists' && $artist!==''): ?><p><?= $h($artist) ?></p><?php endif; ?>
        </header>
        <?php if ($kind==='genre'): ?>
            <nav class="discover-tabs" aria-label="Genre views">
                <?php foreach (['popular'=>'Popular tracks','recent'=>'Recently added','artists'=>'Artists','albums'=>'Albums'] as $key=>$label): ?>
                    <a href="<?= $h($url(['view'=>'genre','genre'=>$genre,'tab'=>$key])) ?>"<?= $key===$tab?' aria-current="page"':'' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        <?php elseif ($kind==='new'): ?>
            <nav class="discover-tabs" aria-label="Catalog added date">
                <?php foreach (DiscoveryCatalog::DAYS as $window): ?>
                    <a href="<?= $h($url(['view'=>'new','days'=>$window])) ?>"<?= $days===$window?' aria-current="page"':'' ?>>Last <?= $window ?> days</a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if ($genres): ?>
            <section class="discover-band">
                <?php if ($kind==='hub'): ?><div class="discover-band-heading"><h2>Explore by Genre</h2><a href="<?= $url(['view'=>'genres']) ?>">All genres</a></div><?php endif; ?>
                <ul class="discover-entities discover-genres">
                    <?php foreach ($genres as $entry): ?><li>
                        <a href="<?= $h($url(['view'=>'genre','genre'=>$entry['genre']])) ?>"><?= $h($entry['genre']) ?></a>
                    </li><?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php foreach ($sections as $section): ?>
            <section class="discover-band" data-discover-section
                data-discover-kind="<?= $h($section['kind']) ?>" data-discover-genre="<?= $h($genre) ?>"
                data-discover-days="<?= $days ?>" data-discover-song="<?= $song ?>" data-discover-album="<?= $album ?>">
                <div class="discover-band-heading">
                    <?php if ($section['label']!==$heading): ?><h2 class="signature-heading"><?= $section['kind']==='gems'?signatureIcon('hidden-gems'):'' ?><?= $h($section['label']) ?></h2><?php endif; ?>
                    <?php if ($section['more']): ?><a href="<?= $h($url(['view'=>$section['kind']])) ?>">See all</a><?php endif; ?>
                </div>
                <?php if ($section['kind']==='gems'): ?>
                    <p class="discover-muted">Album tracks with at most five recorded plays on Vibebox.</p>
                <?php endif; ?>
                <?php if ($section['tracks']): ?>
                    <?php if ($uid): ?>
                        <div class="discover-actions">
                            <button type="button" data-discover-action="play">Play</button>
                            <button type="button" data-discover-action="shuffle">Shuffle</button>
                            <button type="button" data-discover-action="queue">Add to Queue</button>
                            <?php if ($seed): ?><button type="button" data-discover-action="radio">Song Radio</button><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <ul class="discover-tracks">
                        <?php foreach ($section['tracks'] as $track): ?>
                            <li data-discover-id="<?= (int)$track['id'] ?>">
                                <div class="discover-track-copy">
                                    <strong><?= $h($track['title']) ?></strong>
                                    <span><?= $h($track['artist']) ?></span>
                                    <?php if (!empty($track['why'])): ?><small><?= $h($track['why']) ?></small><?php endif; ?>
                                    <?php if ($section['kind']==='new' || $section['kind']==='recent'): ?>
                                        <small>Added <time datetime="<?= $h(substr($track['created_at'],0,10)) ?>"><?= $h(substr($track['created_at'],0,10)) ?></time></small>
                                    <?php endif; ?>
                                </div>
                                <?php if ($uid): ?>
                                    <button type="button" data-discover-action="track" aria-label="Play <?= $h($track['title']) ?>" title="Play">
                                        <svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="m8 5 12 7-12 7Z"/></svg>
                                    </button>
                                    <?php if ($feedback && in_array($section['kind'],['similar','gems'],true)): ?>
                                        <details><summary>Feedback</summary><div class="discover-actions">
                                            <?php foreach (['more'=>'More like this','less'=>'Less like this','hide'=>'Hide'] as $action=>$label): ?>
                                                <button type="button" data-discover-feedback="<?= $action ?>"><?= $label ?></button>
                                            <?php endforeach; ?>
                                        </div></details>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/login">Sign in to play</a>
                                <?php endif; ?>
                                <?php if ($kind==='hub'): ?><a class="discover-similar-link" href="<?= $h($url(['view'=>'similar','song'=>(int)$track['id']])) ?>">Similar tracks</a><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?><p><?= $kind==='similar' ? 'No related playable tracks found.' : 'No tracks match this view.' ?></p><?php endif; ?>
            </section>
        <?php endforeach; ?>
        <?php if ($artists): ?>
            <section class="discover-band">
                <?php if ($heading!=='Related Artists'): ?><h2>Artists</h2><?php endif; ?>
                <ul class="discover-entities"><?php foreach ($artists as $entry): ?><li>
                    <a href="<?= $h($uid?BASE_URL.'/artists/view?name='.rawurlencode($entry['artist']):$url(['view'=>'artists','artist'=>$entry['artist']])) ?>"><?= $h($entry['artist']) ?></a>
                    <?php if (isset($entry['shared_genre'])): ?><small>Shared genre: <?= $h($entry['shared_genre']) ?></small>
                    <?php elseif (!empty($entry['albums'])): ?><small>Shared album in Vibebox</small><?php endif; ?>
                </li><?php endforeach; ?></ul>
            </section>
        <?php endif; ?>
        <?php if ($albums): ?>
            <section class="discover-band">
                <?php if ($heading!=='Explore Albums'): ?>
                    <div class="discover-band-heading"><h2>Explore Albums</h2><?php if ($kind==='hub'): ?><a href="<?= $url(['view'=>'albums']) ?>">All albums</a><?php endif; ?></div>
                <?php endif; ?>
                <ul class="discover-entities discover-albums"><?php foreach ($albums as $record): ?><li>
                    <?php if ($record['cover_path']): ?><img width="56" height="56" loading="lazy" alt="" src="<?= $h(COVER_URL.rawurlencode($record['cover_path'])) ?>"><?php endif; ?>
                    <div><a href="<?= $h($uid?BASE_URL.'/albums?id='.(int)$record['id']:$url(['view'=>'album','album'=>(int)$record['id']])) ?>"><?= $h($record['title']) ?></a>
                    <small><?= $h($record['artist']) ?></small></div>
                </li><?php endforeach; ?></ul>
            </section>
        <?php endif; ?>
        <?php if (!$genres && !$artists && !$albums && !$sections): ?><p>Nothing to explore in this view yet.</p><?php endif; ?>
        <?php if ($beyond): ?><div data-discover-beyond></div><?php endif; ?>
        <p class="discover-muted" data-discover-status role="status" tabindex="-1"></p>
        <?php if ($page>1 || ($more && $page<500)): ?>
            <nav class="discover-tabs" aria-label="Pages">
                <?php if ($page>1): ?><a href="<?= $h($url($options+['page'=>$page-1])) ?>">Previous</a><?php endif; ?>
                <span>Page <?= $page ?></span>
                <?php if ($more && $page<500): ?><a href="<?= $h($url($options+['page'=>$page+1])) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
</div>
<?php if ($uid) require __DIR__.'/../partials/player_bar.php'; ?>
</body></html>
