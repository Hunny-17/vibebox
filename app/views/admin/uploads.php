<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'uploads'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Uploads</h1>
            <span style="color:var(--text-muted);font-size:0.875rem">
                Total: <?= count($files) ?> files · <?= $totalSize > 1048576 ? round($totalSize / 1048576, 2) . ' GB' : ($totalSize > 1024 ? round($totalSize / 1024, 1) . ' KB' : $totalSize . ' B') ?>
            </span>
        </div>

        <?php if (empty($files)): ?>
            <div class="alert alert-danger">No uploaded files found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Filename</th>
                            <th>Size</th>
                            <th>Modified</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($files as $f):
                            $size = $f['size'] > 1048576 ? round($f['size'] / 1048576, 2) . ' MB' : ($f['size'] > 1024 ? round($f['size'] / 1024, 1) . ' KB' : $f['size'] . ' B');
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($f['name']) ?></td>
                                <td><?= $size ?></td>
                                <td><?= htmlspecialchars($f['modified']) ?></td>
                                <td>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/uploads/delete"
                                          onsubmit="return confirm('Delete <?= htmlspecialchars($f['name']) ?>? This will also remove the song from the database.')">
                                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                        <input type="hidden" name="file" value="<?= htmlspecialchars($f['name']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
