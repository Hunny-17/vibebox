<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'playlists'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="playlist-layout">
            <div class="playlist-sidebar-col">
                <div class="playlist-sidebar-card">
                    <div class="playlist-sidebar-header">
                        <h2 class="playlist-sidebar-title">Your Playlists</h2>
                        <span class="playlist-sidebar-count"><?= count($playlists) ?></span>
                    </div>

                    <a href="<?= BASE_URL ?>/library/smart" class="d-inline-block mb-2">Smart Playlists</a>
                    <form method="POST" action="<?= BASE_URL ?>/playlists/create" class="playlist-create-form" data-soft-submit>
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <div class="playlist-create-row">
                            <input type="text" name="name" class="form-control" placeholder="New playlist name..." required>
                            <button type="submit" class="btn btn-primary playlist-create-btn">+</button>
                        </div>
                    </form>

                    <?php if (empty($playlists)): ?>
                        <div class="playlist-empty-sidebar">
                            <div class="playlist-empty-icon">🎵</div>
                            <p>No playlists yet</p>
                        </div>
                    <?php else: ?>
                        <div class="playlist-list">
                            <?php foreach ($playlists as $playlist): ?>
                                <?php
                                $isActive = $selected && (int) $selected['id'] === (int) $playlist['id'];
                                $pHash = crc32($playlist['name']);
                                $pHue = abs($pHash) % 360;
                                ?>
                                <a href="<?= BASE_URL ?>/playlists?id=<?= (int) $playlist['id'] ?>"
                                   class="playlist-item <?= $isActive ? 'active' : '' ?>">
                                    <span class="playlist-item-art" style="background:<?= !empty($playlist['cover_path']) ? 'url(' . COVER_URL . htmlspecialchars($playlist['cover_path']) . ') center/cover' : 'hsl(' . $pHue . ',55%,35%)' ?>">
                                        <?= empty($playlist['cover_path']) ? strtoupper(mb_substr($playlist['name'], 0, 2, 'UTF-8')) : '' ?>
                                    </span>
                                    <div class="playlist-item-info">
                                        <span class="playlist-item-name"><?= htmlspecialchars($playlist['name']) ?></span>
                                        <span class="playlist-item-count"><?= (int) $playlist['song_count'] ?> songs</span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="playlist-detail-col">
                <?php if ($selected): ?>
                    <div class="playlist-detail-header">
                        <?php
                        $sHash = crc32($selected['name']);
                        $sHue = abs($sHash) % 360;
                        ?>
                        <div class="playlist-detail-cover" style="background:<?= !empty($selected['cover_path']) ? 'url(' . COVER_URL . htmlspecialchars($selected['cover_path']) . ') center/cover' : 'hsl(' . $sHue . ',55%,35%)' ?>">
                            <?= empty($selected['cover_path']) ? strtoupper(mb_substr($selected['name'], 0, 2, 'UTF-8')) : '' ?>
                        </div>
                        <div class="playlist-detail-info">
                            <div class="playlist-detail-name-row">
                                <h2 class="playlist-detail-name"><?= htmlspecialchars($selected['name']) ?></h2>
                                <button type="button" class="playlist-rename-btn" onclick="showRenameForm()" title="Rename">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                            </div>
                            <span class="playlist-detail-meta"><?= count($songs) ?> songs</span>

                            <div id="rename-form" style="display:none" class="playlist-rename-form">
                                <form method="POST" action="<?= BASE_URL ?>/playlists/rename" class="d-flex gap-2" data-soft-submit>
                                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                    <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                                    <input type="text" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($selected['name']) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="hideRenameForm()">Cancel</button>
                                </form>
                            </div>

                            <div class="playlist-detail-actions">
                                <form method="POST" action="<?= BASE_URL ?>/playlists/visibility" data-soft-submit style="display:inline">
                                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                    <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                                    <input type="hidden" name="is_public" value="<?= empty($selected['is_public']) ? '1' : '0' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><?= empty($selected['is_public']) ? 'Private' : 'Public' ?></button>
                                </form>
                                <?php if (!empty($songs)): ?>
                                    <button type="button" class="btn btn-sm btn-primary btn-icon-label" onclick="playAll(<?= (int) $selected['id'] ?>)"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Play All</button>
                                    <a href="<?= BASE_URL ?>/playlists/export?id=<?= (int) $selected['id'] ?>" class="btn btn-sm btn-outline-primary">↗ Export</a>
                                    <?php if (!empty($selected['is_public'])): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-icon-label" onclick="copyShareLink(<?= (int) $selected['id'] ?>)" title="Copy share link"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1.1l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1-.1l-2 2a5 5 0 0 0 7.1 7.1l1.1-1.1"/></svg>Share</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <form method="POST" action="<?= BASE_URL ?>/playlists/delete" data-soft-submit
                                      onsubmit="if(!this.dataset.confirmed){event.preventDefault();var form=this;confirmModal('Delete playlist \'<?= htmlspecialchars($selected['name'], ENT_QUOTES) ?>\' with <?= count($songs) ?> song(s)?',function(){form.dataset.confirmed='1';form.requestSubmit();})}" style="display:inline">
                                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                    <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>

                            <form method="POST" action="<?= BASE_URL ?>/playlists/cover" enctype="multipart/form-data" class="playlist-cover-form" data-soft-submit>
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                                <div class="d-flex gap-2 align-items-center">
                                    <label class="playlist-cover-label" for="cover-upload">
                                        <?= !empty($selected['cover_path']) ? 'Change cover' : 'Add cover' ?>
                                    </label>
                                    <input type="file" id="cover-upload" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" onchange="this.form.requestSubmit()" style="display:none">
                                    <?php if (!empty($selected['cover_path'])): ?>
                                        <button type="button" class="playlist-cover-remove" onclick="removeCover(<?= (int) $selected['id'] ?>)">Remove</button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/playlists/add-song" class="playlist-add-form" data-soft-submit>
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <input type="hidden" name="playlist_id" value="<?= (int) $selected['id'] ?>">
                        <div class="playlist-add-row">
                            <select name="song_id" class="form-select" required>
                                <option value="">+ Add a song...</option>
                                <?php $playlistSongIds = array_flip(array_map('intval', array_column($songs, 'id'))); ?>
                                <?php foreach ($allSongs as $song): ?>
                                    <?php if (isset($playlistSongIds[(int) $song['id']])) continue; ?>
                                    <option value="<?= (int) $song['id'] ?>">
                                        <?= htmlspecialchars($song['title']) ?> — <?= htmlspecialchars($song['artist']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary playlist-add-btn">Add</button>
                        </div>
                    </form>

                    <?php if (empty($songs)): ?>
                        <div class="playlist-detail-empty">
                            <div class="playlist-empty-icon">🎶</div>
                            <p>This playlist is empty. Add songs above.</p>
                        </div>
                    <?php else: ?>
                        <div class="playlist-song-list" id="playlist-song-list"
                             data-playlist-id="<?= (int) $selected['id'] ?>">
                            <?php foreach ($songs as $index => $song): ?>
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
                                     draggable="true">
                                    <span class="song-row-num"><?= $index + 1 ?></span>
                                    <span class="drag-handle" title="Drag to reorder">⠿</span>
                                    <span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                                    <div class="s-col-title">
                                        <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                                        <span class="song-artist"><?= htmlspecialchars($song['artist']) ?></span>
                                    </div>
                                    <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                                    <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                                    <button type="button" class="queue-add-btn" data-queue-add title="Add to queue">+</button>
                                    <form method="POST" action="<?= BASE_URL ?>/playlists/remove-song" data-soft-submit
                                          onsubmit="if(!this.dataset.confirmed){event.preventDefault();var form=this;confirmModal('Remove this song?',function(){form.dataset.confirmed='1';form.requestSubmit();})}" style="display:inline">
                                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                        <input type="hidden" name="playlist_id" value="<?= (int) $selected['id'] ?>">
                                        <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
                                        <button type="submit" class="playlist-remove-btn" title="Remove"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg></button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="playlist-detail-empty-state">
                        <div class="playlist-empty-icon">📋</div>
                        <h3>Select a playlist</h3>
                        <p>Choose a playlist from the sidebar or create a new one.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
function showRenameForm() { document.getElementById('rename-form').style.display = 'block'; }
function hideRenameForm() { document.getElementById('rename-form').style.display = 'none'; }

function playAll() {
    if (window.VibeboxPlayer) window.VibeboxPlayer.playList(document.querySelectorAll('#playlist-song-list .song-row'), false);
}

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
        fetch('<?= BASE_URL ?>/playlists/reorder', { method: 'POST', body: fd })
            .then(function(response) {
                if (!response.ok) throw new Error('Reorder failed');
                list.querySelectorAll('.song-row-num').forEach(function(number, index) {
                    number.textContent = index + 1;
                });
            })
            .catch(function() {
                window.location.reload();
            });
    });
})();
</script>

<script>
function copyShareLink(id) {
    var url = BASE_URL + '/share/playlist?id=' + id;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).catch(function() {});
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
function removeCover(id) {
    confirmModal('Remove cover image?', function() {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= BASE_URL ?>/playlists/remove-cover';
        form.setAttribute('data-soft-submit', '');
        form.innerHTML = '<input type="hidden" name="_token" value="<?= $_csrf_token ?>">' +
            '<input type="hidden" name="id" value="' + Number(id) + '">';
        document.body.appendChild(form);
        form.requestSubmit();
    });
}
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
