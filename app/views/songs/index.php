<?php
/** @var string $currentMood */
/** @var string $keyword */
/** @var string $currentSort */
/** @var int $page */
require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'songs'; require __DIR__ . '/../partials/sidebar.php'; ?>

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
        <form method="GET" action="<?= BASE_URL ?>/songs" class="autocomplete-wrap" style="margin-bottom:0" autocomplete="off">
            <div class="search-wrapper <?= !empty($keyword) ? 'has-clear' : '' ?>">
                <span class="search-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </span>
                <input type="text" name="q" class="search-input" placeholder="Search songs..."
                       value="<?= htmlspecialchars($keyword ?? '') ?>"
                       data-autocomplete>
                <?php if (!empty($keyword)): ?>
                    <a href="<?= BASE_URL ?>/songs?sort=<?= urlencode($currentSort ?? 'newest') ?><?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?>"
                       class="mobile-search-clear d-md-none" aria-label="Clear search">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>
                    </a>
                <?php endif; ?>
                <?php if (!empty($currentMood)): ?>
                    <input type="hidden" name="mood" value="<?= htmlspecialchars($currentMood) ?>">
                <?php endif; ?>
                <input type="hidden" name="sort" value="<?= htmlspecialchars($currentSort ?? 'newest') ?>">
            </div>
            <div class="autocomplete-dropdown" id="autocomplete-dropdown"></div>
        </form>

        <?php if (!empty($moods)): ?>
            <div class="mood-bar">
                <a href="<?= BASE_URL ?>/songs?sort=<?= urlencode($currentSort) ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>" class="mood-pill <?= empty($currentMood) ? 'active' : '' ?>">All</a>
                <?php foreach ($moods as $m): ?>
                    <a href="<?= BASE_URL ?>/songs?mood=<?= urlencode($m) ?>&sort=<?= urlencode($currentSort) ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                       class="mood-pill <?= $currentMood === $m ? 'active' : '' ?>"><?= htmlspecialchars($m) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($featuredAlbums) && empty($keyword) && empty($currentMood)): ?>
        <div class="hero-carousel">
            <div class="hero-track" id="hero-track">
                <?php foreach ($featuredAlbums as $fa):
                    $hash = crc32($fa['title'] . $fa['artist']);
                    $hue = abs($hash) % 360;
                    $initials = strtoupper(mb_substr($fa['title'], 0, 1, 'UTF-8'));
                    $hasCover = !empty($fa['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($fa['cover_path']) : '';
                ?>
                <a href="<?= BASE_URL ?>/albums?id=<?= (int) $fa['id'] ?>" class="hero-slide" style="<?= $hasCover ? 'background-image:url(' . $coverUrl . ')' : "background:hsl({$hue},50%,30%)" ?>">
                    <div class="hero-overlay"></div>
                    <div class="hero-info">
                        <span class="hero-label">Album</span>
                        <span class="hero-title"><?= htmlspecialchars($fa['title']) ?></span>
                        <span class="hero-artist"><?= htmlspecialchars($fa['artist']) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="hero-dots" id="hero-dots">
                <?php foreach ($featuredAlbums as $i => $fa): ?>
                    <span class="hero-dot <?= $i === 0 ? 'active' : '' ?>" data-idx="<?= $i ?>"></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($songs)): ?>
            <div class="empty-state">
                <div class="empty-icon">🎵</div>
                <?php if (!empty($keyword)): ?>
                    <div class="empty-title">No results</div>
                    <div class="empty-sub">No songs match "<?= htmlspecialchars($keyword) ?>".</div>
                <?php elseif (!empty($currentMood)): ?>
                    <div class="empty-title">No songs found</div>
                    <div class="empty-sub">No songs with mood "<?= htmlspecialchars($currentMood) ?>".</div>
                <?php else: ?>
                    <div class="empty-title">No songs yet</div>
                    <div class="empty-sub">Upload the first song to get started.</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="content-heading">
                <h1 id="song-results-heading"><?= !empty($currentMood) ? htmlspecialchars($currentMood) : 'All Songs' ?></h1>
                <span class="song-count">(<?= (int) ($total ?? count($songs)) ?>)</span>
            </div>

            <?php if (empty($keyword) && empty($currentMood) && ($page ?? 1) === 1 && !empty($recentSongs)): ?>
            <div class="recent-section mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span style="font-size:0.9375rem;font-weight:600;color:var(--text)">Recently Added</span>
                    <a href="?sort=newest" style="font-size:0.8125rem;color:var(--accent);text-decoration:none">View all</a>
                </div>
                <div class="recent-horizontal">
                    <?php foreach ($recentSongs as $rs): ?>
                        <?php
                        $hash = crc32($rs['title'] . $rs['artist']);
                        $hue = abs($hash) % 360;
                        $initials = strtoupper(mb_substr($rs['title'], 0, 1, 'UTF-8') . mb_substr($rs['artist'], 0, 1, 'UTF-8'));
                        $hasCover = !empty($rs['cover_path']);
                        $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($rs['cover_path']) : '';
                        $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:hsl({$hue},55%,40%)";
                        ?>
                        <div class="recent-card" data-song-id="<?= (int) $rs['id'] ?>" data-recent-play data-src="<?= htmlspecialchars(UPLOAD_URL . $rs['file_path']) ?>" data-cover="<?= $coverUrl ?>" data-title="<?= htmlspecialchars($rs['title']) ?>" data-artist="<?= htmlspecialchars($rs['artist']) ?>" data-initials="<?= htmlspecialchars($initials) ?>">
                            <span class="recent-card-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                            <span class="recent-card-title"><?= htmlspecialchars($rs['title']) ?></span>
                            <span class="recent-card-artist"><?= htmlspecialchars($rs['artist']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mb-3">
                <?php if (!empty($songs)): ?>
                    <button type="button" class="btn btn-sm btn-primary btn-icon-label" onclick="playAllVisible()"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Play All</button>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-icon-label" onclick="shuffleAllVisible()"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/></svg>Shuffle All</button>
                <?php endif; ?>
            </div>

            <div id="song-listing" role="region" aria-labelledby="song-results-heading" tabindex="-1"
                 data-total-songs="<?= (int) ($total ?? count($songs)) ?>" data-current-page="<?= (int) ($page ?? 1) ?>">
            <?php
            $sortLabels = [
                'newest' => 'Newest',
                'most_played' => 'Most Played',
                'duration_asc' => 'Shortest',
                'title_asc' => 'Title A-Z',
                'title_desc' => 'Title Z-A',
                'artist_asc' => 'Artist A-Z',
            ];
            $activeSortLabel = $sortLabels[$currentSort] ?? $sortLabels['newest'];
            ?>
            <div class="mobile-results-toolbar d-md-none">
                <span class="mobile-results-meta" data-results-count aria-live="polite">
                    Showing <?= count($songs) ?> of <?= (int) ($total ?? count($songs)) ?> songs
                </span>
                <button type="button" class="mobile-sort-trigger" data-mobile-sort-open aria-controls="song-sort-options" aria-expanded="false">
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M7 12h10"/><path d="M10 17h4"/></svg>
                    <?= htmlspecialchars($activeSortLabel) ?>
                </button>
            </div>
            <div class="sort-sheet-backdrop" data-mobile-sort-backdrop hidden></div>
            <div class="sort-bar" id="song-sort-options" aria-hidden="true">
                <span class="sort-label">Sort by</span>
                <button type="button" class="mobile-sort-close d-md-none" data-mobile-sort-close aria-label="Close sort options">
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>
                </button>
                <a href="?sort=newest<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'newest') ? 'active' : '' ?>">Newest</a>
                <a href="?sort=most_played<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'most_played') ? 'active' : '' ?>">Most Played</a>
                <a href="?sort=duration_asc<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'duration_asc') ? 'active' : '' ?>">Shortest</a>
                <a href="?sort=title_asc<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'title_asc') ? 'active' : '' ?>">Title A–Z</a>
                <a href="?sort=title_desc<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'title_desc') ? 'active' : '' ?>">Title Z–A</a>
                <a href="?sort=artist_asc<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'artist_asc') ? 'active' : '' ?>">Artist A–Z</a>
            </div>

            <div class="song-list">
                    <div class="song-list-header">
                        <span class="s-col-num">#</span>
                        <span class="s-col-art"></span>
                        <span class="s-col-title">title</span>
                        <span class="s-col-dur">duration</span>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play"></span>
                        <span class="s-col-q"></span>
                        <span class="s-col-del"></span>
                        <span class="s-col-dl"></span>
                        <span class="s-col-sh"></span>
                    </div>

                <?php
                $index = ($offset ?? 0) + 1;
                $artColors = [];
                $now = new DateTime();
                ?>
                <?php foreach ($songs as $song): ?>
                    <?php
                    $isFavorite = isset($favorites[(int) $song['id']]);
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
                    $isNew = false;
                    if (!empty($song['created_at'])) {
                        $created = new DateTime($song['created_at']);
                        $diff = $now->diff($created);
                        $isNew = $diff->days < 7 && $diff->invert === 0;
                    }
                    ?>
                    <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                        <span class="s-col-num"><?= $index++ ?></span>
                        <span class="s-col-art">
                            <span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                        </span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($song['title']) ?>
                                <?php if ($isNew): ?><span class="badge bg-success ms-1" style="font-weight:600">New</span><?php endif; ?></span>
                            <span class="song-artist">
                                <a href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($song['artist']) ?>" class="artist-link"><?= htmlspecialchars($song['artist']) ?></a>
                                <span class="play-count" title="Plays"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg> <?= (int) ($song['play_count'] ?? 0) ?></span>
                            </span>
                            <?php if (!empty($song['mood']) || !empty($song['genre']) || !empty($song['album_name'])): ?>
                                <span class="song-tags">
                                    <?php if (!empty($song['album_name'])): ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($song['album_name']) ?></span>
                                    <?php endif; ?>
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
                            <form method="POST" action="<?= BASE_URL ?>/favorites/toggle" class="fav-form" data-soft-submit>
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                <button type="submit"
                                        class="fav-btn <?= $isFavorite ? 'active' : '' ?>"
                                        data-bs-toggle="tooltip"
                                        title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>">
                                    <?php if ($isFavorite): ?>
                                        <svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg>
                                    <?php else: ?>
                                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg>
                                    <?php endif; ?>
                                </button>
                            </form>
                        </span>
                        <span class="s-col-play">
                            <button class="play-btn" data-artist="<?= htmlspecialchars($song['artist'] ?? '', ENT_QUOTES, 'UTF-8') ?>" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                        </span>
                        <span class="s-col-q">
                            <button type="button" class="queue-add-btn" data-queue-add title="Add to queue">+</button>
                        </span>
                        <span class="s-col-del">
                            <?php if (($_SESSION['role'] ?? '') === 'admin' || (isset($song['uploaded_by']) && (int) $song['uploaded_by'] === (int) ($_SESSION['user_id'] ?? 0))): ?>
                                <button type="button" class="song-del-btn" data-bs-toggle="tooltip" title="Delete song"
                                        onclick="deleteSong(<?= (int) $song['id'] ?>, event)"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg></button>
                            <?php endif; ?>
                        </span>
                        <span class="s-col-dl">
                            <a href="<?= BASE_URL ?>/songs/download?id=<?= (int) $song['id'] ?>" class="song-dl-btn" title="Download"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg></a>
                        </span>
                        <span class="s-col-sh">
                            <button class="song-share-btn" title="Copy share link" onclick="copyShareLink(<?= (int) $song['id'] ?>, event)"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1.1l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1-.1l-2 2a5 5 0 0 0 7.1 7.1l1.1-1.1"/></svg></button>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <?php $pageUrl = function($p) use ($keyword, $currentMood, $currentSort) {
                    $params = [];
                    if ($keyword !== '') $params['q'] = $keyword;
                    if (!empty($currentMood)) $params['mood'] = $currentMood;
                    $params['sort'] = $currentSort ?? 'newest';
                    $params['page'] = $p;
                    return '?' . http_build_query($params);
                }; ?>
                <nav class="songs-pagination d-none d-md-block" aria-label="Song pages">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a href="<?= $pageUrl($page - 1) ?>" class="page-link">Prev</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a href="<?= $pageUrl($i) ?>" class="page-link"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a href="<?= $pageUrl($page + 1) ?>" class="page-link">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <div class="mobile-load-more d-md-none" data-mobile-load-more>
                    <button type="button" class="mobile-load-more-button" data-load-more-songs
                            data-next-url="<?= $page < $totalPages ? htmlspecialchars($pageUrl($page + 1)) : '' ?>"
                            <?= $page >= $totalPages ? 'disabled' : '' ?>>
                        <span data-load-more-label><?= $page < $totalPages ? 'Load more' : 'All songs loaded' ?></span>
                    </button>
                    <div class="mobile-load-more-skeleton" data-load-more-skeleton hidden aria-hidden="true">
                        <span></span><span></span><span></span>
                    </div>
                    <span class="mobile-load-more-feedback" data-load-more-feedback aria-live="polite"></span>
                </div>
            <?php endif; ?>
            </div> <?php /* end #song-listing */ ?>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/../partials/player_bar.php'; ?>
<script>
(function() {
    var input = document.querySelector('[data-autocomplete]');
    if (!input) return;
    var dropdown = document.getElementById('autocomplete-dropdown');
    var form = input.closest('form');
    var baseUrl = '<?= BASE_URL ?>';

    var debounceTimer = null;
    var highlightIdx = -1;
    var results = [];

    input.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        var q = input.value.trim();
        if (q.length < 2) { dropdown.classList.remove('show'); dropdown.innerHTML = ''; return; }
        debounceTimer = setTimeout(function() { fetchResults(q); }, 250);
    });

    input.addEventListener('keydown', function(e) {
        if (!dropdown.classList.contains('show')) return;
        var items = dropdown.querySelectorAll('.autocomplete-item');
        if (e.code === 'ArrowDown') {
            e.preventDefault();
            highlightIdx = Math.min(highlightIdx + 1, items.length - 1);
            updateHighlight(items);
        } else if (e.code === 'ArrowUp') {
            e.preventDefault();
            highlightIdx = Math.max(highlightIdx - 1, -1);
            updateHighlight(items);
        } else if (e.code === 'Enter' && highlightIdx >= 0 && results[highlightIdx]) {
            e.preventDefault();
            playResult(results[highlightIdx]);
        }
    });

    input.addEventListener('blur', function() {
        setTimeout(function() { dropdown.classList.remove('show'); }, 200);
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var url = window.location.pathname + '?' + new URLSearchParams(new FormData(form)).toString();
        fetchSongListing(url, { scrollToResults: true }).then(function(loaded) {
            if (loaded) history.pushState(null, '', url);
        });
    });

    input.addEventListener('focus', function() {
        if (results.length > 0) dropdown.classList.add('show');
    });

    function fetchResults(q) {
        fetch(baseUrl + '/songs/search-json?q=' + encodeURIComponent(q))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                results = data.results || [];
                renderDropdown(results);
            })
            .catch(function() {});
    }

    function renderDropdown(items) {
        dropdown.innerHTML = '';
        highlightIdx = -1;
        if (items.length === 0) {
            dropdown.innerHTML = '<div class="autocomplete-empty">No results found</div>';
            dropdown.classList.add('show');
            return;
        }
        items.forEach(function(s, i) {
            var el = document.createElement('a');
            el.className = 'autocomplete-item';
            el.innerHTML =
                '<div><div class="autocomplete-item-title">' + escapeHtml(s.title) + '</div>' +
                '<div class="autocomplete-item-artist">' + escapeHtml(s.artist) + '</div></div>' +
                (s.album_name ? '<span class="autocomplete-item-album">' + escapeHtml(s.album_name) + '</span>' : '');
            el.addEventListener('mousedown', function(e) {
                e.preventDefault();
                playResult(s);
            });
            el.addEventListener('mouseenter', function() {
                highlightIdx = i;
                updateHighlight(dropdown.querySelectorAll('.autocomplete-item'));
            });
            dropdown.appendChild(el);
        });
        dropdown.classList.add('show');
    }

    function updateHighlight(items) {
        items.forEach(function(el, i) { el.classList.toggle('highlighted', i === highlightIdx); });
    }

    function playResult(song) {
        dropdown.classList.remove('show');
        input.value = song.title;
        if (window.VibeboxPlayer) {
            var all = document.querySelectorAll('.song-row[data-song-id]');
            var row = null;
            for (var i = 0; i < all.length; i++) {
                if (all[i].getAttribute('data-song-id') === String(song.id)) { row = all[i]; break; }
            }
            window.VibeboxPlayer.play({
                id: song.id,
                src: song.src,
                cover: song.cover || '',
                title: song.title,
                artist: song.artist,
                initials: song.title ? song.title.charAt(0).toUpperCase() : '?',
                rowEl: row,
            });
        }
    }

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }
})();

function scrollToSongResults() {
    var listing = document.getElementById('song-listing');
    if (!listing) return;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var top = listing.getBoundingClientRect().top + window.scrollY - 16;
    listing.focus({ preventScroll: true });
    window.scrollTo({ top: Math.max(0, top), behavior: reduceMotion ? 'auto' : 'smooth' });
}

function fetchSongListing(url, options) {
    options = options || {};
    var oldListing = document.getElementById('song-listing');
    if (!oldListing) return Promise.resolve(false);
    if (oldListing.vibeboxRequest) oldListing.vibeboxRequest.abort();
    var request = new AbortController();
    oldListing.vibeboxRequest = request;
    var timeout = window.setTimeout(function () { request.abort(); }, 12000);
    oldListing.classList.add('is-loading');
    oldListing.setAttribute('aria-busy', 'true');

    return fetch(url, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: request.signal
    })
        .then(function(r) {
            if (!r.ok) throw new Error('Song listing request failed');
            return r.text();
        })
        .then(function(html) {
            if (!oldListing.isConnected || oldListing.vibeboxRequest !== request) return false;
            var tmp = document.createElement('div');
            tmp.innerHTML = html;
            var newListing = tmp.querySelector('#song-listing');
            if (!newListing) throw new Error('Song listing was missing');
            oldListing.outerHTML = newListing.outerHTML;
            var params = new URL(url, window.location.origin).searchParams;
            var sortInput = document.querySelector('input[name="sort"]');
            if (sortInput) sortInput.value = params.get('sort') || 'newest';
            window.dispatchEvent(new CustomEvent('vibebox:navigated'));
            if (options.scrollToResults) {
                window.requestAnimationFrame(scrollToSongResults);
            }
            return true;
        })
        .catch(function() {
            if (oldListing.isConnected && oldListing.vibeboxRequest === request) {
                oldListing.classList.remove('is-loading');
                oldListing.removeAttribute('aria-busy');
            }
            return false;
        }).finally(function () { window.clearTimeout(timeout); });
}

function loadMoreSongs(button) {
    if (!button || button.disabled) return;
    var listing = button.closest('#song-listing');
    var nextUrl = button.getAttribute('data-next-url');
    var label = button.querySelector('[data-load-more-label]');
    var feedback = listing ? listing.querySelector('[data-load-more-feedback]') : null;
    var skeleton = listing ? listing.querySelector('[data-load-more-skeleton]') : null;
    if (!listing || !nextUrl) return;

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    if (label) label.textContent = 'Loading...';
    if (feedback) feedback.textContent = '';
    if (skeleton) skeleton.hidden = false;

    fetch(nextUrl, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(function(response) {
            if (!response.ok) throw new Error('Load more request failed');
            return response.text();
        })
        .then(function(html) {
            var tmp = document.createElement('div');
            tmp.innerHTML = html;
            var incomingListing = tmp.querySelector('#song-listing');
            var incomingList = incomingListing && incomingListing.querySelector('.song-list');
            var currentList = listing.querySelector('.song-list');
            if (!incomingListing || !incomingList || !currentList) throw new Error('More songs were missing');

            var rows = Array.prototype.slice.call(incomingList.querySelectorAll('.song-row'));
            rows.forEach(function(row) {
                row.classList.add('song-row-enter');
                currentList.appendChild(row);
            });

            listing.setAttribute('data-current-page', incomingListing.getAttribute('data-current-page') || '1');
            listing.setAttribute('data-total-songs', incomingListing.getAttribute('data-total-songs') || String(rows.length));

            var loadedCount = currentList.querySelectorAll('.song-row').length;
            var totalCount = parseInt(listing.getAttribute('data-total-songs') || String(loadedCount), 10);
            var countLabel = listing.querySelector('[data-results-count]');
            if (countLabel) countLabel.textContent = 'Showing ' + loadedCount + ' of ' + totalCount + ' songs';

            var incomingButton = incomingListing.querySelector('[data-load-more-songs]');
            var incomingNextUrl = incomingButton ? incomingButton.getAttribute('data-next-url') : '';
            if (incomingNextUrl) {
                button.setAttribute('data-next-url', incomingNextUrl);
                button.disabled = false;
                if (label) label.textContent = 'Load more';
            } else {
                button.removeAttribute('data-next-url');
                button.classList.add('is-complete');
                if (label) label.textContent = 'All songs loaded';
            }

            button.removeAttribute('aria-busy');
            if (skeleton) skeleton.hidden = true;
            window.dispatchEvent(new CustomEvent('vibebox:navigated'));
        })
        .catch(function() {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (label) label.textContent = 'Try again';
            if (skeleton) skeleton.hidden = true;
            if (feedback) feedback.textContent = 'Could not load more songs.';
        });
}

(function () {
var page = new AbortController();
window.addEventListener('vibebox:dispose-page', function () {
    var listing = document.getElementById('song-listing');
    if (listing && listing.vibeboxRequest) listing.vibeboxRequest.abort();
    page.abort();
}, { once: true, signal: page.signal });
document.addEventListener('click', function(e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    var loadMoreButton = e.target.closest('[data-load-more-songs]');
    if (loadMoreButton) {
        e.preventDefault();
        loadMoreSongs(loadMoreButton);
        return;
    }

    var link = e.target.closest('#song-listing a[href]:not(.song-dl-btn), .mood-bar a[href]');
    if (!link) return;
    var href = link.getAttribute('href');
    if (href.indexOf('?') !== 0 && href.indexOf(BASE_URL + '/songs') !== 0) return;
    if (href.indexOf('/songs/download') !== -1) return;
    e.preventDefault();
    var url = href.indexOf('?') === 0 ? window.location.pathname + href : href;
    fetchSongListing(url, { scrollToResults: true }).then(function(loaded) {
        if (loaded) history.pushState(null, '', url);
    });
}, { signal: page.signal });
})();
</script>
<?php if (!empty($sharedSongId)): ?>
<script>
(function focusSharedSong() {
    var row = document.querySelector('.song-row[data-song-id="<?= (int) $sharedSongId ?>"]');
    if (!row) return;
    row.classList.add('share-target');
    row.setAttribute('tabindex', '-1');
    requestAnimationFrame(function () {
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        row.focus({ preventScroll: true });
    });
})();
</script>
<?php endif; ?>

<script>
(function () {
var keyboard = new AbortController();
window.addEventListener('vibebox:dispose-page', function () { keyboard.abort(); }, { once: true });
document.addEventListener('keydown', function(e) {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) {
        e.preventDefault();
        var input = document.querySelector('.search-input');
        if (input) input.focus();
    }
}, { signal: keyboard.signal });
})();

function copyShareLink(id, e) {
    if (e) e.stopPropagation();
    var url = BASE_URL + '/songs?id=' + id;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).catch(function() {});
    }
    var btn = e && e.target;
    if (btn) {
        var orig = btn.textContent;
        btn.textContent = '✓';
        btn.style.color = '#22c55e';
        setTimeout(function() { btn.textContent = orig; btn.style.color = ''; }, 1500);
    }
}

function addToQueue(id, src, cover, title, artist, initials, row) {
    if (window.VibeboxPlayer) {
        window.VibeboxPlayer.addToQueue({
            id: id, src: src, cover: cover || '', title: title,
            artist: artist, initials: initials, rowEl: row
        });
    }
}

function deleteSong(id, e) {
    if (e) e.stopPropagation();
    confirmModal('Delete this song?', function() {
        var fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('id', id);
        fetch(BASE_URL + '/songs/delete', { method: 'POST', body: fd }).then(function() {
            fetchSongListing(window.location.href);
        });
    });
}

// Hero carousel
(function() {
    var track = document.getElementById('hero-track');
    var dots = document.querySelectorAll('.hero-dot');
    if (!track || !dots.length) return;
    var idx = 0, total = dots.length, interval;

    function goTo(i) {
        if (i < 0) i = total - 1;
        if (i >= total) i = 0;
        idx = i;
        track.style.transform = 'translateX(-' + (idx * 100) + '%)';
        dots.forEach(function(d) { d.classList.remove('active'); });
        if (dots[idx]) dots[idx].classList.add('active');
    }

    function next() { goTo(idx + 1); }

    dots.forEach(function(d) {
        d.addEventListener('click', function() {
            goTo(parseInt(d.getAttribute('data-idx')));
            clearInterval(interval);
            interval = setInterval(next, 4500);
        });
    });

    interval = setInterval(next, 4500);
})();
</script>
</body>
</html>
