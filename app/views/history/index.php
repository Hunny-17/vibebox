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
            <a href="<?= BASE_URL ?>/favorites" class="sidebar-link">♡ Favorites</a>
            <a href="<?= BASE_URL ?>/playlists" class="sidebar-link">Playlists</a>
            <a href="<?= BASE_URL ?>/history" class="sidebar-link active">History</a>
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
        <div class="content-heading">
            <h1>Listening History</h1>
        </div>
        <?php if (empty($history)): ?>
            <div class="empty-state">
                <div class="empty-icon">🕐</div>
                <div class="empty-title">No history yet</div>
                <div class="empty-sub">Play some songs to build your history.</div>
            </div>
        <?php else: ?>
            <div class="song-list">
                <div class="song-list-header">
                    <span class="s-col-art"></span>
                    <span class="s-col-title">title</span>
                    <span class="s-col-fav"></span>
                    <span class="s-col-play"></span>
                </div>
                <?php foreach ($history as $entry):
                    $hash = crc32($entry['title'] . $entry['artist']);
                    $hue = abs($hash) % 360;
                    $sat = 55 + (abs($hash + 13) % 25);
                    $lit = 35 + (abs($hash + 7) % 20);
                    $artBg = "hsl({$hue}, {$sat}%, {$lit}%)";
                    $initials = strtoupper(mb_substr($entry['title'], 0, 1, 'UTF-8') . mb_substr($entry['artist'], 0, 1, 'UTF-8'));
                ?>
                    <div class="song-row" data-song-id="<?= (int) $entry['song_id'] ?>">
                        <span class="s-col-art"><span class="song-art" style="background:<?= $artBg ?>"><?= htmlspecialchars($initials) ?></span></span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($entry['title']) ?></span>
                            <span class="song-artist"><?= htmlspecialchars($entry['artist']) ?> · <?= htmlspecialchars($entry['listened_at']) ?></span>
                        </div>
                        <span class="s-col-fav"></span>
                        <span class="s-col-play">
                            <audio controls preload="none">
                                <source src="<?= UPLOAD_URL . htmlspecialchars($entry['file_path']) ?>" type="audio/mpeg">
                            </audio>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            <script>
            document.querySelectorAll('.song-row audio').forEach(function(a){
                a.addEventListener('play',function(){
                    document.querySelectorAll('.song-row').forEach(function(r){r.classList.remove('playing');});
                    this.closest('.song-row').classList.add('playing');
                });
                a.addEventListener('ended',function(){this.closest('.song-row').classList.remove('playing');});
            });
            </script>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
