<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'albums'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-manager-page">
        <div id="toast-container" aria-live="polite"><?php foreach ($flashMessages as $msg): ?><div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
        <header class="admin-page-header"><div><h1 class="admin-page-title">Albums</h1><p>Organize releases, artwork, and song assignments.</p></div><a href="<?= BASE_URL ?>/admin/albums/create" class="btn btn-primary">New album</a></header>

        <?php if (empty($albums)): ?>
            <div class="admin-empty-state">No albums found. Create an album to organize the catalog.</div>
        <?php else: ?>
            <div class="admin-manager-toolbar"><span><?= count($albums) ?> albums</span><div class="admin-toolbar-actions"><button type="button" id="select-all-btn" class="btn btn-outline-primary btn-sm">Select all</button><button type="button" id="batch-delete-btn" class="btn btn-danger btn-sm" disabled>Delete selected</button></div></div>
            <form id="batch-delete-form" method="POST" action="<?= BASE_URL ?>/admin/albums/batch-delete"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="ids" id="batch-ids" value=""></form>
            <div class="table-responsive admin-table-shell">
                <table class="table table-dark table-hover align-middle mb-0 admin-data-table admin-albums-table">
                    <thead><tr><th><input type="checkbox" id="check-all" aria-label="Select all albums"></th><th>ID</th><th>Cover</th><th>Title</th><th>Artist</th><th>Year</th><th>Genre</th><th>Songs</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($albums as $album): ?>
                        <?php
                        $hash = crc32($album['title'] . $album['artist']); $hue = abs($hash) % 360;
                        $initials = strtoupper(mb_substr($album['title'], 0, 1, 'UTF-8') . mb_substr($album['artist'], 0, 1, 'UTF-8'));
                        $coverStyle = !empty($album['cover_path']) ? 'background-image:url(' . BASE_URL . '/public/uploads/covers/' . htmlspecialchars($album['cover_path']) . ');background-size:cover;background-position:center' : 'background:hsl(' . $hue . ',60%,40%)';
                        ?>
                        <tr>
                            <td data-label="Select"><input type="checkbox" class="album-check" value="<?= (int) $album['id'] ?>" aria-label="Select <?= htmlspecialchars($album['title']) ?>"></td>
                            <td data-label="ID"><?= (int) $album['id'] ?></td>
                            <td data-label="Cover"><span class="admin-song-art" style="<?= $coverStyle ?>"><?= empty($album['cover_path']) ? htmlspecialchars($initials) : '' ?></span></td>
                            <td data-label="Title"><strong class="admin-primary-cell"><?= htmlspecialchars($album['title']) ?></strong></td>
                            <td data-label="Artist"><?= htmlspecialchars($album['artist']) ?></td>
                            <td data-label="Year"><?= !empty($album['year']) ? (int) $album['year'] : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td data-label="Genre"><?= !empty($album['genre']) ? '<span class="admin-status neutral">' . htmlspecialchars($album['genre']) . '</span>' : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td data-label="Songs"><?= (int) $album['song_count'] ?></td>
                            <td data-label="Actions"><div class="admin-row-actions"><a href="<?= BASE_URL ?>/admin/albums/edit?id=<?= (int) $album['id'] ?>" class="btn btn-primary btn-sm">Edit</a><button type="button" class="btn btn-outline-danger btn-sm album-delete-btn" data-id="<?= (int) $album['id'] ?>" data-title="<?= htmlspecialchars($album['title'], ENT_QUOTES) ?>" data-count="<?= (int) $album['song_count'] ?>">Delete</button></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>
<script>
(function() {
    var checks = Array.from(document.querySelectorAll('.album-check')); var checkAll = document.getElementById('check-all'); var selectAllBtn = document.getElementById('select-all-btn'); var deleteBtn = document.getElementById('batch-delete-btn');
    function selected() { return checks.filter(function(check) { return check.checked; }); }
    function update() { var count = selected().length; if (!deleteBtn) return; deleteBtn.disabled = count === 0; deleteBtn.textContent = count ? 'Delete (' + count + ')' : 'Delete selected'; if (checkAll) { checkAll.checked = count === checks.length && count > 0; checkAll.indeterminate = count > 0 && count < checks.length; } }
    if (checkAll) checkAll.addEventListener('change', function() { checks.forEach(function(check) { check.checked = checkAll.checked; }); update(); });
    checks.forEach(function(check) { check.addEventListener('change', update); });
    if (selectAllBtn) selectAllBtn.addEventListener('click', function() { var next = selected().length !== checks.length; checks.forEach(function(check) { check.checked = next; }); update(); });
    if (deleteBtn) deleteBtn.addEventListener('click', function() { var items = selected(); if (!items.length || !confirm('Delete ' + items.length + ' albums? Songs will keep their audio files.')) return; document.getElementById('batch-ids').value = items.map(function(check) { return check.value; }).join(','); document.getElementById('batch-delete-form').submit(); });
    document.querySelectorAll('.album-delete-btn').forEach(function(button) { button.addEventListener('click', function() { var title = button.getAttribute('data-title'); var count = button.getAttribute('data-count'); confirmModal('Delete album "' + title + '"? ' + count + ' songs will lose their album reference.', function() { var form = document.createElement('form'); form.method = 'POST'; form.action = BASE_URL + '/admin/albums/delete'; form.innerHTML = '<input type="hidden" name="_token" value="' + CSRF_TOKEN + '"><input type="hidden" name="id" value="' + button.getAttribute('data-id') + '">'; document.body.appendChild(form); form.submit(); }); }); });
})();
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
