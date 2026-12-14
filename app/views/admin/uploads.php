<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'uploads'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-manager-page">
        <div id="toast-container" aria-live="polite"><?php foreach ($flashMessages as $msg): ?><div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
        <?php $displaySize = $totalSize >= 1073741824 ? round($totalSize / 1073741824, 2) . ' GB' : ($totalSize >= 1048576 ? round($totalSize / 1048576, 1) . ' MB' : ($totalSize >= 1024 ? round($totalSize / 1024, 1) . ' KB' : $totalSize . ' B')); ?>
        <header class="admin-page-header"><div><h1 class="admin-page-title">Upload storage</h1><p>Inspect physical audio files and their storage footprint.</p></div><a href="<?= BASE_URL ?>/songs/upload" class="btn btn-primary">Upload songs</a></header>
        <section class="admin-operation-summary" aria-label="Upload storage summary"><div><strong><?= count($files) ?></strong><span>Audio files</span></div><div><strong><?= htmlspecialchars($displaySize) ?></strong><span>Storage used</span></div><div><strong>50 MB</strong><span>Maximum per file</span></div></section>
        <div class="admin-operation-note"><strong>Deletion removes both records.</strong><span>Deleting a file here also removes its song entry from the database.</span></div>
        <?php if (empty($files)): ?>
            <div class="admin-empty-state">No uploaded audio files were found.</div>
        <?php else: ?>
            <div class="table-responsive admin-table-shell"><table class="table table-dark table-hover align-middle mb-0 admin-data-table admin-uploads-table"><thead><tr><th>Filename</th><th>Size</th><th>Modified</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($files as $file): ?>
                <?php $size = $file['size'] >= 1048576 ? round($file['size'] / 1048576, 2) . ' MB' : ($file['size'] >= 1024 ? round($file['size'] / 1024, 1) . ' KB' : $file['size'] . ' B'); ?>
                <tr><td data-label="Filename"><strong class="admin-primary-cell admin-file-name"><?= htmlspecialchars($file['name']) ?></strong></td><td data-label="Size"><?= $size ?></td><td data-label="Modified"><?= htmlspecialchars($file['modified']) ?></td><td data-label="Actions"><form method="POST" action="<?= BASE_URL ?>/admin/uploads/delete" onsubmit="return confirm('Delete this audio file and its song record permanently?')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="file" value="<?= htmlspecialchars($file['name']) ?>"><button type="submit" class="btn btn-outline-danger btn-sm">Delete file</button></form></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
