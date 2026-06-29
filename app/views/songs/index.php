<?php
/** @var string $currentMood */
/** @var string $keyword */
/** @var string $currentSort */
/** @var int $page */
require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">Vibebox</div>

        <nav class="sidebar-nav">
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/songs" class="sidebar-link active">Songs</a>
            <a href="<?= BASE_URL ?>/favorites" class="sidebar-link">♡ Favorites</a>
            <a href="<?= BASE_URL ?>/playlists" class="sidebar-link">Playlists</a>
            <a href="<?= BASE_URL ?>/history" class="sidebar-link">History</a>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin" class="sidebar-link">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile" class="sidebar-link">👤 Profile</a>
            <button id="theme-toggle" class="theme-toggle">Mode</button>
        </nav>

        <div class="sidebar-user">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($username ?? 'U')[0]) ?></a>
            <div class="sidebar-user-info">
                <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($username ?? '') ?>"><?= htmlspecialchars($username ?? '') ?></a>
                <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
                <a href="<?= BASE_URL ?>/logout" class="sidebar-logout">Log out</a>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <div id="toast-container">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="toast-msg toast-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
        </div>
        <div id="skeleton" class="skeleton">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <div class="skeleton-row"><div class="skeleton-shimmer skeleton-art"></div><div class="skeleton-shimmer skeleton-line"></div><div class="skeleton-shimmer skeleton-line short"></div></div>
            <?php endfor; ?>
        </div>
        <form method="GET" action="<?= BASE_URL ?>/songs" style="margin-bottom:0">
            <div class="search-wrapper">
                <span class="search-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </span>
                <input type="text" name="q" class="search-input" placeholder="Search songs..."
                       value="<?= htmlspecialchars($keyword ?? '') ?>">
                <?php if (!empty($currentMood)): ?>
                    <input type="hidden" name="mood" value="<?= htmlspecialchars($currentMood) ?>">
                <?php endif; ?>
                <input type="hidden" name="sort" value="<?= htmlspecialchars($currentSort ?? 'newest') ?>">
            </div>
        </form>

        <?php if (!empty($moods)): ?>
            <div class="mood-bar">
                <a href="<?= BASE_URL ?>/songs?sort=<?= urlencode($currentSort) ?>" class="mood-pill <?= empty($currentMood) ? 'active' : '' ?>">All</a>
                <?php foreach ($moods as $m): ?>
                    <a href="<?= BASE_URL ?>/songs?mood=<?= urlencode($m) ?>&sort=<?= urlencode($currentSort) ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                       class="mood-pill <?= $currentMood === $m ? 'active' : '' ?>"><?= htmlspecialchars($m) ?></a>
                <?php endforeach; ?>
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
                <h1><?= !empty($currentMood) ? htmlspecialchars($currentMood) : 'All Songs' ?></h1>
                <span class="song-count">(<?= count($songs) ?>)</span>
            </div>

            <div class="sort-bar">
                <span class="sort-label">Sort by</span>
                <a href="?sort=newest<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'newest') ? 'active' : '' ?>">Newest</a>
                <a href="?sort=most_played<?= !empty($currentMood) ? '&mood=' . urlencode($currentMood) : '' ?><?= !empty($keyword) ? '&q=' . urlencode($keyword) : '' ?>"
                   class="sort-option <?= ($currentSort === 'most_played') ? 'active' : '' ?>">Most Played</a>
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
                    <span class="s-col-fav"></span>
                    <span class="s-col-play"></span>
                </div>

                <?php
                $index = ($offset ?? 0) + 1;
                $artColors = [];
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
                    ?>
                    <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                        <span class="s-col-num"><?= $index++ ?></span>
                        <span class="s-col-art">
                            <span class="song-art" style="background:<?= $artBg ?>"><?= htmlspecialchars($initials) ?></span>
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
                        <span class="s-col-fav">
                            <form method="POST" action="<?= BASE_URL ?>/favorites/toggle">
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                <button type="submit"
                                        class="fav-btn <?= $isFavorite ? 'active' : '' ?>"
                                        title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>">
                                    <?= $isFavorite ? '♥' : '♡' ?>
                                </button>
                            </form>
                        </span>
                        <span class="s-col-play">
                            <audio controls preload="none">
                                <source src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" type="audio/mpeg">
                            </audio>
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
                <nav>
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
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<script>
document.querySelectorAll('.song-row audio').forEach(function(audio) {
    audio.addEventListener('play', function() {
        document.querySelectorAll('.song-row').forEach(function(row) {
            row.classList.remove('playing');
        });
        this.closest('.song-row').classList.add('playing');
    });
    audio.addEventListener('ended', function() {
        this.closest('.song-row').classList.remove('playing');
    });
});
</script>
</body>
</html>
