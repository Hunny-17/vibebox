<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'playlists'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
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
                        <div>
                            <h2><?= htmlspecialchars($selected['name']) ?></h2>
                            <span style="color:var(--text-muted);font-size:0.875rem"><?= count($songs) ?> songs</span>
                        </div>
                        <div class="playlist-detail-actions">
                            <?php if (!empty($songs)): ?>
                                <button type="button" class="btn btn-sm btn-primary play-all-btn"
                                        onclick="playAll(<?= (int) $selected['id'] ?>)">Play All</button>
                                <a href="<?= BASE_URL ?>/playlists/export?id=<?= (int) $selected['id'] ?>" class="btn btn-sm btn-outline-primary">Export</a>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyShareLink(<?= (int) $selected['id'] ?>)" title="Copy share link">🔗 Share</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="showRenameForm()">Rename</button>
                            <form method="POST" action="<?= BASE_URL ?>/playlists/delete"
                                  onsubmit="event.preventDefault();confirmModal('Delete this playlist?',function(){this.submit()}.bind(this))" style="display:inline">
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

                    <div class="playlist-cover-section mb-3">
                        <?php if (!empty($selected['cover_path'])): ?>
                            <img src="<?= COVER_URL . htmlspecialchars($selected['cover_path']) ?>" alt="Cover" class="playlist-cover-img">
                        <?php endif; ?>
                        <form method="POST" action="<?= BASE_URL ?>/playlists/cover" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                            <input type="file" name="cover" class="form-control form-control-sm" style="max-width:200px" accept="image/jpeg,image/png,image/webp,image/gif">
                            <button type="submit" class="btn btn-sm btn-outline-primary"><?= !empty($selected['cover_path']) ? 'Change' : 'Add' ?> Cover</button>
                            <?php if (!empty($selected['cover_path'])): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCover(<?= (int) $selected['id'] ?>)">Remove</button>
                            <?php endif; ?>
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
                        <div class="playlist-song-list" id="playlist-song-list"
                             data-playlist-id="<?= (int) $selected['id'] ?>">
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
                                $hasCover = !empty($song['cover_path']);
                                $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                                $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:{$artBg}";
                                ?>
                                <div class="song-row" data-song-id="<?= (int) $song['id'] ?>"
                                     draggable="true" data-playlist-song-id="<?= (int) $song['id'] ?>">
                                    <span class="drag-handle" title="Drag to reorder">⠿</span>
                                    <span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                                    <div class="s-col-title">
                                        <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                                    <span class="song-artist"><?= htmlspecialchars($song['artist']) ?></span>
                                </div>
                                <span class="s-col-dur"><?= !empty($song['duration']) ? gmdate('i:s', (int) $song['duration']) : '--:--' ?></span>
                                <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>">▶</button>
                                    <form method="POST" action="<?= BASE_URL ?>/playlists/remove-song"
                                          onsubmit="event.preventDefault();confirmModal('Remove this song from playlist?',function(){this.submit()}.bind(this))" style="display:inline">
                                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                        <input type="hidden" name="playlist_id" value="<?= (int) $selected['id'] ?>">
                                        <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                        <button type="submit" class="playlist-remove-btn" title="Remove">✕</button>
                                    </form>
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

function playAll(playlistId) {
    var rows = document.querySelectorAll('#playlist-song-list .song-row[data-song-id]');
    if (rows.length === 0) return;
    var firstBtn = rows[0].querySelector('.play-btn');
    if (firstBtn) {
        firstBtn.click();
        for (var i = 1; i < rows.length; i++) {
            var btn = rows[i].querySelector('.play-btn');
            if (btn && window.VibeboxPlayer) {
                var row = rows[i];
                window.VibeboxPlayer.addToQueue({
                    id: row.getAttribute('data-song-id'),
                    src: btn.getAttribute('data-src'),
                    cover: btn.getAttribute('data-cover') || '',
                    title: (row.querySelector('.song-title') || {}).textContent || '',
                    artist: (row.querySelector('.song-artist') || {}).textContent || '',
                    initials: (row.querySelector('.song-art') || {}).textContent || '?',
                    rowEl: row,
                });
            }
        }
    }
}

// Drag-and-drop reorder
(function() {
    var list = document.getElementById('playlist-song-list');
    if (!list) return;

    var dragSrc = null;

    list.addEventListener('dragstart', function(e) {
        var row = e.target.closest('.song-row');
        if (!row) return;
        dragSrc = row;
        row.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });

    list.addEventListener('dragend', function(e) {
        var row = e.target.closest('.song-row');
        if (row) row.classList.remove('dragging');
    });

    list.addEventListener('dragover', function(e) {
        e.preventDefault();
        var row = e.target.closest('.song-row');
        if (!row || row === dragSrc) return;
        var rect = row.getBoundingClientRect();
        var mid = rect.top + rect.height / 2;
        if (e.clientY < mid) {
            list.insertBefore(dragSrc, row);
        } else {
            list.insertBefore(dragSrc, row.nextSibling);
        }
    });

    list.addEventListener('drop', function(e) {
        e.preventDefault();
        if (!dragSrc) return;
        var ids = [];
        list.querySelectorAll('.song-row[data-song-id]').forEach(function(r) {
            ids.push(r.getAttribute('data-song-id'));
        });
        var fd = new FormData();
        fd.append('_token', '<?= $_csrf_token ?>');
        fd.append('playlist_id', list.getAttribute('data-playlist-id'));
        fd.append('song_ids', ids.join(','));
        fetch('<?= BASE_URL ?>/playlists/reorder', { method: 'POST', body: fd });
    });
})();
</script>

<script>
function copyShareLink(id) {
    var url = BASE_URL + '/playlists?id=' + id;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).catch(function() {});
    }
}

function removeCover(id) {
    confirmModal('Remove this cover image?', function() {
        var fd = new FormData();
        fd.append('_token', '<?= $_csrf_token ?>');
        fd.append('id', id);
        fetch('<?= BASE_URL ?>/playlists/remove-cover', { method: 'POST', body: fd }).then(function() {
            location.reload();
        });
    });
}
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
