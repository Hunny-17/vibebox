<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'songs'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-manager-page">
        <div id="toast-container" aria-live="polite">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <header class="admin-page-header">
            <div><h1 class="admin-page-title">Songs</h1><p>Review catalog metadata and manage published audio.</p></div>
            <a href="<?= BASE_URL ?>/songs/upload" class="btn btn-primary">Upload songs</a>
        </header>

        <?php
        $songsUrl = static function (array $overrides = []) use ($filters): string {
            $query = array_merge($filters, $overrides);
            $query = array_filter($query, static fn ($value, $key) => $value !== '' && $value !== 0 && !($key === 'sort' && $value === 'newest') && !($key === 'view' && $value === 'table'), ARRAY_FILTER_USE_BOTH);
            return BASE_URL . '/admin/songs' . ($query ? '?' . http_build_query($query) : '');
        };
        ?>

        <form method="GET" action="<?= BASE_URL ?>/admin/songs" class="admin-song-filters" aria-label="Filter songs">
            <div class="admin-filter-search">
                <label for="admin-song-search">Search catalog</label>
                <input id="admin-song-search" type="search" name="q" class="form-control" value="<?= htmlspecialchars($filters['q']) ?>" placeholder="Title or artist">
            </div>
            <label>Mood<select name="mood" class="form-select"><option value="">All moods</option><?php foreach ($moods as $mood): ?><option value="<?= htmlspecialchars($mood) ?>" <?= $filters['mood'] === $mood ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($mood)) ?></option><?php endforeach; ?></select></label>
            <label>Genre<select name="genre" class="form-select"><option value="">All genres</option><?php foreach ($genres as $genre): ?><option value="<?= htmlspecialchars($genre) ?>" <?= $filters['genre'] === $genre ? 'selected' : '' ?>><?= htmlspecialchars($genre) ?></option><?php endforeach; ?></select></label>
            <label>Album<select name="album" class="form-select"><option value="">All albums</option><?php foreach ($albums as $album): ?><option value="<?= (int) $album['id'] ?>" <?= $filters['album'] === (int) $album['id'] ? 'selected' : '' ?>><?= htmlspecialchars($album['title']) ?></option><?php endforeach; ?></select></label>
            <label>Status<select name="status" class="form-select"><option value="">Any status</option><option value="missing_info" <?= $filters['status'] === 'missing_info' ? 'selected' : '' ?>>Missing info</option><option value="missing_cover" <?= $filters['status'] === 'missing_cover' ? 'selected' : '' ?>>Missing cover</option><option value="unassigned_album" <?= $filters['status'] === 'unassigned_album' ? 'selected' : '' ?>>No album</option><option value="complete" <?= $filters['status'] === 'complete' ? 'selected' : '' ?>>Complete</option></select></label>
            <label>Sort<select name="sort" class="form-select"><option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option><option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title</option><option value="plays" <?= $filters['sort'] === 'plays' ? 'selected' : '' ?>>Most played</option></select></label>
            <input type="hidden" name="view" value="<?= htmlspecialchars($filters['view']) ?>">
            <div class="admin-filter-actions"><button type="submit" class="btn btn-primary">Apply filters</button><?php if ($activeFilterCount > 0): ?><a href="<?= BASE_URL ?>/admin/songs" class="btn btn-outline-secondary">Clear <?= (int) $activeFilterCount ?></a><?php endif; ?></div>
        </form>

        <div class="admin-catalog-summary">
            <span><strong><?= number_format((int) $totalSongs) ?></strong> <?= $totalSongs === 1 ? 'song' : 'songs' ?> found<?= $activeFilterCount ? ' with ' . (int) $activeFilterCount . ' active ' . ($activeFilterCount === 1 ? 'filter' : 'filters') : '' ?></span>
            <div class="admin-view-switch" role="group" aria-label="Catalog view">
                <a href="<?= htmlspecialchars($songsUrl(['view' => 'table'])) ?>" class="<?= $filters['view'] === 'table' ? 'active' : '' ?>" aria-current="<?= $filters['view'] === 'table' ? 'true' : 'false' ?>">Table</a>
                <a href="<?= htmlspecialchars($songsUrl(['view' => 'compact'])) ?>" class="<?= $filters['view'] === 'compact' ? 'active' : '' ?>" aria-current="<?= $filters['view'] === 'compact' ? 'true' : 'false' ?>">Compact</a>
            </div>
        </div>

        <?php if (empty($songs)): ?>
            <div class="admin-empty-state admin-catalog-empty"><strong><?= $activeFilterCount ? 'No songs match these filters.' : 'Your catalog is ready for its first song.' ?></strong><span><?= $activeFilterCount ? 'Adjust the filters or clear them to return to the full catalog.' : 'Upload audio and complete its metadata before publishing.' ?></span><a href="<?= $activeFilterCount ? BASE_URL . '/admin/songs' : BASE_URL . '/songs/upload' ?>" class="btn btn-primary"><?= $activeFilterCount ? 'Clear filters' : 'Upload songs' ?></a></div>
        <?php else: ?>
            <div class="admin-manager-toolbar" id="admin-selection-toolbar">
                <span id="admin-selection-status" aria-live="polite"><?= count($songs) ?> shown on this page</span>
                <div class="admin-toolbar-actions">
                    <button type="button" id="select-all-btn" class="btn btn-outline-primary btn-sm">Select all</button>
                    <button type="button" id="batch-edit-btn" class="btn btn-warning btn-sm" disabled>Batch edit</button>
                    <button type="button" id="batch-delete-btn" class="btn btn-danger btn-sm" disabled>Delete selected</button>
                </div>
            </div>
            <form id="batch-delete-form" method="POST" action="<?= BASE_URL ?>/admin/songs/batch-delete">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <input type="hidden" name="ids" id="batch-ids" value="">
            </form>

            <div class="table-responsive admin-table-shell admin-song-results <?= $filters['view'] === 'compact' ? 'is-compact' : 'is-table' ?>">
                <table class="table table-dark table-hover align-middle mb-0 admin-data-table admin-songs-table">
                    <thead><tr><th><input type="checkbox" id="check-all" aria-label="Select all songs"></th><th>ID</th><th>Cover</th><th>Title</th><th>Artist</th><th>Album</th><th>Mood</th><th>Genre</th><th>Plays</th><th>Uploaded by</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($songs as $song): ?>
                        <?php
                        $hash = crc32($song['title'] . $song['artist']);
                        $hue = abs($hash) % 360;
                        $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                        $hasCover = !empty($song['cover_path']);
                        $coverStyle = $hasCover ? 'background-image:url(' . COVER_URL . htmlspecialchars($song['cover_path']) . ');background-size:cover;background-position:center' : "background:hsl({$hue},60%,40%)";
                        ?>
                        <tr>
                            <td data-label="Select"><input type="checkbox" class="song-check" value="<?= (int) $song['id'] ?>" aria-label="Select <?= htmlspecialchars($song['title']) ?>"></td>
                            <td data-label="ID"><?= (int) $song['id'] ?></td>
                            <td data-label="Cover"><span class="admin-song-art" style="<?= $coverStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></td>
                            <td data-label="Title"><strong class="admin-primary-cell"><?= htmlspecialchars($song['title']) ?></strong></td>
                            <td data-label="Artist"><?= htmlspecialchars($song['artist']) ?></td>
                            <td data-label="Album"><?= !empty($song['album_name']) ? htmlspecialchars($song['album_name']) : '<span class="admin-status warning">No album</span>' ?></td>
                            <td data-label="Mood"><?= !empty($song['mood']) ? '<span class="admin-status neutral">' . htmlspecialchars($song['mood']) . '</span>' : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td data-label="Genre"><?= !empty($song['genre']) ? '<span class="admin-status neutral">' . htmlspecialchars($song['genre']) . '</span>' : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td data-label="Plays"><?= number_format((int) ($song['play_count'] ?? 0)) ?></td>
                            <td data-label="Uploaded by"><?= htmlspecialchars($song['uploader'] ?? 'N/A') ?></td>
                            <td data-label="Actions">
                                <div class="admin-row-actions">
                                    <a href="<?= BASE_URL ?>/admin/songs/edit?id=<?= (int) $song['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/songs/delete" onsubmit="return confirm('Delete this song permanently?')">
                                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                        <input type="hidden" name="id" value="<?= (int) $song['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <nav class="admin-pagination" aria-label="Song pages"><ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?><li class="page-item"><a href="<?= htmlspecialchars($songsUrl(['page' => $page - 1])) ?>" class="page-link">Prev</a></li><?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a href="<?= htmlspecialchars($songsUrl(['page' => $i])) ?>" class="page-link"><?= $i ?></a></li><?php endfor; ?>
                    <?php if ($page < $totalPages): ?><li class="page-item"><a href="<?= htmlspecialchars($songsUrl(['page' => $page + 1])) ?>" class="page-link">Next</a></li><?php endif; ?>
                </ul></nav>
            <?php endif; ?>
        <?php endif; ?>

        <div id="batch-edit-modal" class="admin-batch-modal" hidden>
            <div class="admin-batch-dialog" role="dialog" aria-modal="true" aria-labelledby="batch-edit-title" aria-describedby="batch-edit-description" tabindex="-1">
                <h2 id="batch-edit-title">Batch edit songs</h2>
                <p id="batch-edit-description">Only completed fields will be applied to the selected songs.</p>
                <form id="batch-edit-inner" method="POST" action="<?= BASE_URL ?>/admin/songs/batch-edit">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="ids" id="batch-edit-ids-inner" value="">
                    <label class="form-label" for="batch-mood">Mood</label>
                    <select id="batch-mood" name="mood" class="form-select mb-3"><option value="">Keep as is</option><?php foreach (['happy', 'sad', 'chill', 'energetic', 'focus'] as $m): ?><option value="<?= $m ?>"><?= ucfirst($m) ?></option><?php endforeach; ?></select>
                    <label class="form-label" for="batch-genre">Genre</label>
                    <input id="batch-genre" type="text" name="genre" class="form-control mb-3" placeholder="Keep as is">
                    <label class="form-label" for="batch-album">Album</label>
                    <select id="batch-album" name="album_id" class="form-select mb-3"><option value="">Keep as is</option><?php foreach ($albums as $album): ?><option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> - <?= htmlspecialchars($album['artist']) ?></option><?php endforeach; ?></select>
                    <div class="admin-dialog-actions"><button type="button" class="btn btn-outline-secondary" id="batch-cancel-btn">Cancel</button><button type="submit" class="btn btn-primary">Apply changes</button></div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
(function() {
    var checkAll = document.getElementById('check-all');
    var checks = Array.from(document.querySelectorAll('.song-check'));
    var selectAllBtn = document.getElementById('select-all-btn');
    var deleteBtn = document.getElementById('batch-delete-btn');
    var editBtn = document.getElementById('batch-edit-btn');
    var modal = document.getElementById('batch-edit-modal');
    var dialog = modal ? modal.querySelector('.admin-batch-dialog') : null;
    var toolbar = document.getElementById('admin-selection-toolbar');
    var selectionStatus = document.getElementById('admin-selection-status');
    var defaultStatus = selectionStatus ? selectionStatus.textContent : '';
    var lastModalTrigger = null;
    function selected() { return checks.filter(function(check) { return check.checked; }); }
    function updateButtons() {
        var count = selected().length;
        if (!deleteBtn || !editBtn) return;
        deleteBtn.disabled = count === 0;
        editBtn.disabled = count === 0;
        deleteBtn.textContent = count ? 'Delete (' + count + ')' : 'Delete selected';
        editBtn.textContent = count ? 'Batch edit (' + count + ')' : 'Batch edit';
        if (toolbar) toolbar.classList.toggle('has-selection', count > 0);
        if (selectionStatus) selectionStatus.textContent = count ? count + (count === 1 ? ' song selected' : ' songs selected') : defaultStatus;
        checks.forEach(function(check) {
            var row = check.closest('tr');
            if (row) row.classList.toggle('is-selected', check.checked);
        });
        if (checkAll) { checkAll.checked = count === checks.length && count > 0; checkAll.indeterminate = count > 0 && count < checks.length; }
    }
    if (checkAll) checkAll.addEventListener('change', function() { checks.forEach(function(check) { check.checked = checkAll.checked; }); updateButtons(); });
    checks.forEach(function(check) { check.addEventListener('change', updateButtons); });
    if (selectAllBtn) selectAllBtn.addEventListener('click', function() { var shouldSelect = selected().length !== checks.length; checks.forEach(function(check) { check.checked = shouldSelect; }); updateButtons(); });
    if (deleteBtn) deleteBtn.addEventListener('click', function() { var items = selected(); if (!items.length || !confirm('Delete ' + items.length + ' songs permanently?')) return; document.getElementById('batch-ids').value = items.map(function(check) { return check.value; }).join(','); document.getElementById('batch-delete-form').submit(); });
    function closeModal() {
        if (!modal || modal.hidden) return;
        modal.hidden = true;
        document.body.classList.remove('admin-modal-open');
        if (lastModalTrigger) lastModalTrigger.focus();
    }
    if (editBtn) editBtn.addEventListener('click', function() {
        var items = selected();
        if (!items.length || !modal) return;
        lastModalTrigger = editBtn;
        document.getElementById('batch-edit-ids-inner').value = items.map(function(check) { return check.value; }).join(',');
        modal.hidden = false;
        document.body.classList.add('admin-modal-open');
        document.getElementById('batch-mood').focus();
    });
    var cancelBtn = document.getElementById('batch-cancel-btn');
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', function(event) { if (event.target === modal) closeModal(); });
    var pageLifetime = new AbortController();
    window.addEventListener('vibebox:dispose-page', function() { closeModal(); pageLifetime.abort(); }, { once: true });
    document.addEventListener('keydown', function(event) {
        if (!modal || modal.hidden) return;
        if (event.key === 'Escape') { event.preventDefault(); closeModal(); return; }
        if (event.key !== 'Tab' || !dialog) return;
        var focusable = Array.from(dialog.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), a[href]'));
        if (!focusable.length) { event.preventDefault(); dialog.focus(); return; }
        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }, { signal: pageLifetime.signal });
    var batchEditForm = document.getElementById('batch-edit-inner');
    if (batchEditForm) batchEditForm.addEventListener('submit', function() {
        batchEditForm.setAttribute('aria-busy', 'true');
        var submit = batchEditForm.querySelector('[type="submit"]');
        if (submit) { submit.disabled = true; submit.textContent = 'Applying...'; }
    });
    updateButtons();
})();
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
