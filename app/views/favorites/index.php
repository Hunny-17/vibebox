<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">Vibebox</div>

        <nav class="sidebar-nav">
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/songs" class="sidebar-link">Songs</a>
            <a href="<?= BASE_URL ?>/favorites" class="sidebar-link active">♡ Favorites</a>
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
        <?php if (empty($songs)): ?>
            <div class="empty-state">
                <div class="empty-icon">💔</div>
                <div class="empty-title">No favorites yet</div>
                <div class="empty-sub">Heart a song to add it here!</div>
            </div>
        <?php else: ?>
            <div class="content-heading">
                <h1>My Favorites ❤️</h1>
                <span class="song-count">(<?= count($songs) ?>)</span>
            </div>

            <div class="song-list">
                <div class="song-list-header">
                    <span class="s-col-num">#</span>
                    <span class="s-col-art"></span>
                    <span class="s-col-title">title</span>
                    <span class="s-col-fav"></span>
                    <span class="s-col-play"></span>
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
                                <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                <button type="submit" class="fav-btn active" title="Remove from favorites">♥</button>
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
        <?php endif; ?>
    </main>
</div>
</body>
</html>
