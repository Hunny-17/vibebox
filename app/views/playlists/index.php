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
            <a href="<?= BASE_URL ?>/playlists" class="sidebar-link active">Playlists</a>
            <a href="<?= BASE_URL ?>/history" class="sidebar-link">History</a>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin" class="sidebar-link">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile" class="sidebar-link">👤 Profile</a>
            <button id="theme-toggle" class="theme-toggle">Mode</button>
        </nav>

        <div class="sidebar-user">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($_SESSION['username'] ?? 'U')[0]) ?></a>
            <div class="sidebar-user-info">
                <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>"><?= htmlspecialchars($_SESSION['username'] ?? '') ?></a>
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
            <?php if (!empty($error)): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </div>
        <h1>My Playlists</h1>

        <div class="playlist-grid">
            <div class="playlist-sidebar-col">
                <form method="POST" action="<?= BASE_URL ?>/playlists/create" class="playlist-create-form">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <label for="name" class="form-label">Create Playlist</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="name" name="name" class="form-control" required>
                        <button type="submit" class="btn btn-primary flex-shrink-0">Create</button>
                    </div>
                </form>

                <?php if (empty($playlists)): ?>
                    <p class="empty">No playlists yet.</p>
                <?php else: ?>
                    <div class="playlist-list">
                        <?php foreach ($playlists as $playlist): ?>
                            <a href="<?= BASE_URL ?>/playlists?id=<?= (int) $playlist['id'] ?>"
                               class="playlist-item <?= ($selected && (int) $selected['id'] === (int) $playlist['id']) ? 'active' : '' ?>">
                                <?= htmlspecialchars($playlist['name']) ?>
                                <br><small><?= (int) $playlist['song_count'] ?> songs</small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="playlist-detail-col">
                <?php if ($selected): ?>
                    <div class="playlist-detail-header">
                        <h2><?= htmlspecialchars($selected['name']) ?></h2>
                        <div class="playlist-detail-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="showRenameForm()">Rename</button>
                            <form method="POST" action="<?= BASE_URL ?>/playlists/delete"
                                  onsubmit="return confirm('Delete this playlist?')" style="display:inline">
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>

                    <div id="rename-form" style="display:none" class="mb-3">
                        <form method="POST" action="<?= BASE_URL ?>/playlists/rename" class="d-flex gap-2">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($selected['name']) ?>" required>
                            <button type="submit" class="btn btn-primary flex-shrink-0">Save</button>
                            <button type="button" class="btn btn-secondary flex-shrink-0" onclick="hideRenameForm()">Cancel</button>
                        </form>
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/playlists/add-song" class="mb-4 add-song-form">
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <input type="hidden" name="playlist_id" value="<?= (int) $selected['id'] ?>">
                        <label for="song_id" class="form-label">Add a song</label>
                        <div class="d-flex gap-2">
                            <select id="song_id" name="song_id" class="form-select" required>
                                <option value="">-- Select song --</option>
                                <?php foreach ($allSongs as $song): ?>
                                    <option value="<?= (int) $song['id'] ?>">
                                        <?= htmlspecialchars($song['title']) ?> — <?= htmlspecialchars($song['artist']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary flex-shrink-0">Add</button>
                        </div>
                    </form>

                    <?php if (empty($songs)): ?>
                        <p class="empty">This playlist is empty.</p>
                    <?php else: ?>
                        <div class="playlist-song-list">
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
                                <div class="song-row">
                                    <span class="song-art" style="background:<?= $artBg ?>"><?= htmlspecialchars($initials) ?></span>
                                    <div>
                                        <strong><?= htmlspecialchars($song['title']) ?></strong>
                                        <br><small><?= htmlspecialchars($song['artist']) ?></small>
                                    </div>
                                    <audio controls preload="none">
                                        <source src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" type="audio/mpeg">
                                    </audio>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="empty">Select a playlist to view its songs.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
function showRenameForm() {
    document.getElementById('rename-form').style.display = 'block';
}
function hideRenameForm() {
    document.getElementById('rename-form').style.display = 'none';
}
</script>
</body>
</html>
