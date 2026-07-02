<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'songs'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <h1 class="mb-4">Manage Songs</h1>

        <?php if (empty($songs)): ?>
            <div class="alert alert-danger">No songs found.</div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span style="font-size:0.875rem;color:var(--text-muted)"><?= count($songs) ?> song(s) on this page</span>
                <div>
                    <button id="select-all-btn" class="btn btn-outline-primary btn-sm">Select All</button>
                    <button id="batch-edit-btn" class="btn btn-warning btn-sm" disabled onclick="openBatchEdit()">Batch Edit</button>
                    <button id="batch-delete-btn" class="btn btn-danger btn-sm" disabled onclick="batchDelete()">Delete Selected</button>
                </div>
            </div>
            <form id="batch-edit-form" method="POST" action="<?= BASE_URL ?>/admin/songs/batch-edit">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <input type="hidden" name="ids" id="batch-edit-ids" value="">
            </form>
            <form id="batch-delete-form" method="POST" action="<?= BASE_URL ?>/admin/songs/batch-delete">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <input type="hidden" name="ids" id="batch-ids" value="">
            </form>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="check-all"></th>
                            <th>ID</th>
                            <th></th>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Mood</th>
                            <th>Genre</th>
                            <th>Uploaded by</th>
                            <th>Action</th>
                        </tr>
                    </thead>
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
                                <td><input type="checkbox" class="song-check" value="<?= (int) $song['id'] ?>"></td>
                                <td><?= (int) $song['id'] ?></td>
                                <td><span class="admin-song-art" style="<?= $coverStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></td>
                                <td><?= htmlspecialchars($song['title']) ?></td>
                                <td><?= htmlspecialchars($song['artist']) ?></td>
                                <td><?= !empty($song['mood']) ? '<span class="badge bg-secondary">' . htmlspecialchars($song['mood']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($song['genre']) ? '<span class="badge bg-secondary">' . htmlspecialchars($song['genre']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= htmlspecialchars($song['uploader'] ?? 'N/A') ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="<?= BASE_URL ?>/admin/songs/edit?id=<?= (int) $song['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/songs/delete"
                                              onsubmit="return confirm('Bạn chắc chắn muốn xóa không?')">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="id" value="<?= (int) $song['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <nav class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a href="?page=<?= $page - 1 ?>" class="page-link">Prev</a>
                            </li>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a href="?page=<?= $i ?>" class="page-link"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a href="?page=<?= $page + 1 ?>" class="page-link">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Batch Edit Modal -->
        <div id="batch-edit-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.7);align-items:center;justify-content:center">
            <div style="background:var(--bg-card);padding:2rem;border-radius:12px;max-width:400px;width:90%">
                <h3 class="mb-3">Batch Edit Songs</h3>
                <form id="batch-edit-inner" method="POST" action="<?= BASE_URL ?>/admin/songs/batch-edit">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="ids" id="batch-edit-ids-inner" value="">

                    <label class="form-label">Mood</label>
                    <select name="mood" class="form-control mb-3">
                        <option value="">— Keep as is —</option>
                        <?php foreach (['happy', 'sad', 'chill', 'energetic', 'focus'] as $m): ?>
                            <option value="<?= $m ?>"><?= ucfirst($m) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="form-label">Genre</label>
                    <input type="text" name="genre" class="form-control mb-3" placeholder="Leave empty to keep as is">

                    <label class="form-label">Album</label>
                    <select name="album_id" class="form-control mb-3">
                        <option value="">— Keep as is —</option>
                        <?php foreach ($albums as $album): ?>
                            <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> — <?= htmlspecialchars($album['artist']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">Apply</button>
                        <button type="button" class="btn btn-secondary" style="background:#2d1f4e;border-color:#2d1f4e;color:var(--text)" onclick="closeBatchEdit()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
(function() {
    var checkAll = document.getElementById('check-all');
    var checks = document.querySelectorAll('.song-check');
    var selectAllBtn = document.getElementById('select-all-btn');
    var deleteBtn = document.getElementById('batch-delete-btn');
    var editBtn = document.getElementById('batch-edit-btn');

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checks.forEach(function(c) { c.checked = checkAll.checked; });
            updateButtons();
        });
    }

    checks.forEach(function(c) {
        c.addEventListener('change', updateButtons);
    });

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            var allChecked = Array.from(checks).every(function(c) { return c.checked; });
            checks.forEach(function(c) { c.checked = !allChecked; });
            if (checkAll) checkAll.checked = !allChecked;
            updateButtons();
        });
    }

    function updateButtons() {
        var checked = Array.from(checks).filter(function(c) { return c.checked; });
        deleteBtn.disabled = checked.length === 0;
        editBtn.disabled = checked.length === 0;
        deleteBtn.textContent = checked.length > 0 ? 'Delete (' + checked.length + ')' : 'Delete Selected';
        editBtn.textContent = checked.length > 0 ? 'Batch Edit (' + checked.length + ')' : 'Batch Edit';
    }

    window.batchDelete = function() {
        var checked = Array.from(checks).filter(function(c) { return c.checked; });
        if (checked.length === 0) return;
        if (!confirm('Delete ' + checked.length + ' song(s)? This cannot be undone.')) return;
        var ids = checked.map(function(c) { return c.value; }).join(',');
        document.getElementById('batch-ids').value = ids;
        document.getElementById('batch-delete-form').submit();
    };

    window.openBatchEdit = function() {
        var checked = Array.from(checks).filter(function(c) { return c.checked; });
        if (checked.length === 0) return;
        var ids = checked.map(function(c) { return c.value; }).join(',');
        document.getElementById('batch-edit-ids').value = ids;
        document.getElementById('batch-edit-ids-inner').value = ids;
        document.getElementById('batch-edit-modal').style.display = 'flex';
    };

    window.closeBatchEdit = function() {
        document.getElementById('batch-edit-modal').style.display = 'none';
    };
})();
</script>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
