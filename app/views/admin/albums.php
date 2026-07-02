<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'albums'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Albums</h1>
            <a href="<?= BASE_URL ?>/admin/albums/create" class="btn btn-primary">+ New Album</a>
        </div>

        <?php if (empty($albums)): ?>
            <div class="alert alert-danger">No albums found.</div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span style="font-size:0.875rem;color:var(--text-muted)"><?= count($albums) ?> album(s)</span>
                <div>
                    <button id="select-all-btn" class="btn btn-outline-primary btn-sm">Select All</button>
                    <button id="batch-delete-btn" class="btn btn-danger btn-sm" disabled onclick="batchDelete()">Delete Selected</button>
                </div>
            </div>
            <form id="batch-delete-form" method="POST" action="<?= BASE_URL ?>/admin/albums/batch-delete">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <input type="hidden" name="ids" id="batch-ids" value="">
            </form>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="check-all"></th>
                            <th>ID</th>
                            <th>Cover</th>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Year</th>
                            <th>Genre</th>
                            <th>Songs</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($albums as $album):
                            $hash = crc32($album['title'] . $album['artist']);
                            $hue = abs($hash) % 360;
                            $initials = strtoupper(mb_substr($album['title'], 0, 1, 'UTF-8') . mb_substr($album['artist'], 0, 1, 'UTF-8'));
                            $coverStyle = !empty($album['cover_path'])
                                ? 'background-image:url(' . BASE_URL . '/uploads/covers/' . htmlspecialchars($album['cover_path']) . ');background-size:cover;background-position:center'
                                : 'background:hsl(' . $hue . ',60%,40%)';
                        ?>
                            <tr>
                                <td><input type="checkbox" class="album-check" value="<?= (int) $album['id'] ?>"></td>
                                <td><?= (int) $album['id'] ?></td>
                                <td><span class="admin-song-art" style="<?= $coverStyle ?>"><?= empty($album['cover_path']) ? htmlspecialchars($initials) : '' ?></span></td>
                                <td><?= htmlspecialchars($album['title']) ?></td>
                                <td><?= htmlspecialchars($album['artist']) ?></td>
                                <td><?= !empty($album['year']) ? (int) $album['year'] : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($album['genre']) ? '<span class="badge bg-secondary">' . htmlspecialchars($album['genre']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= (int) $album['song_count'] ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="<?= BASE_URL ?>/admin/albums/edit?id=<?= (int) $album['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/albums/delete"
                                              onsubmit="return confirm('Delete this album? Songs will not be deleted.')">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="id" value="<?= (int) $album['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <script>
            (function() {
                var checkAll = document.getElementById('check-all');
                var checks = document.querySelectorAll('.album-check');
                var selectAllBtn = document.getElementById('select-all-btn');
                var deleteBtn = document.getElementById('batch-delete-btn');

                if (checkAll) {
                    checkAll.addEventListener('change', function() {
                        checks.forEach(function(c) { c.checked = checkAll.checked; });
                        updateDeleteBtn();
                    });
                }
                checks.forEach(function(c) { c.addEventListener('change', updateDeleteBtn); });
                if (selectAllBtn) {
                    selectAllBtn.addEventListener('click', function() {
                        var allChecked = Array.from(checks).every(function(c) { return c.checked; });
                        checks.forEach(function(c) { c.checked = !allChecked; });
                        if (checkAll) checkAll.checked = !allChecked;
                        updateDeleteBtn();
                    });
                }
                function updateDeleteBtn() {
                    var checked = Array.from(checks).filter(function(c) { return c.checked; });
                    deleteBtn.disabled = checked.length === 0;
                    deleteBtn.textContent = checked.length > 0 ? 'Delete (' + checked.length + ')' : 'Delete Selected';
                }
                window.batchDelete = function() {
                    var checked = Array.from(checks).filter(function(c) { return c.checked; });
                    if (checked.length === 0) return;
                    if (!confirm('Delete ' + checked.length + ' album(s)?')) return;
                    document.getElementById('batch-ids').value = checked.map(function(c) { return c.value; }).join(',');
                    document.getElementById('batch-delete-form').submit();
                };
            })();
            </script>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
