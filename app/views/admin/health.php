<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'health'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-health-page">
        <div id="toast-container" aria-live="polite"><?php foreach ($flashMessages as $msg): ?><div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
        <header class="admin-page-header"><div><h1 class="admin-page-title">System health</h1><p>Runtime, storage, and maintenance controls.</p></div><span class="admin-system-state <?= $fileUploads ? 'is-healthy' : 'is-danger' ?>"><span aria-hidden="true"></span><?= $fileUploads ? 'Uploads enabled' : 'Uploads disabled' ?></span></header>

        <section class="admin-operation-summary admin-health-summary" aria-label="System summary"><div><strong><?= htmlspecialchars($phpVersion) ?></strong><span>PHP version</span></div><div><strong><?= $dbSize ?> MB</strong><span>Database</span></div><div><strong><?= $songSize ?> MB</strong><span>Audio files</span></div><div><strong><?= $coverSize ?> MB</strong><span>Cover art</span></div></section>

        <div class="admin-operations-grid">
            <section class="admin-operation-panel"><div class="admin-section-heading"><div><h2>Runtime</h2><p>Server limits used by uploads and PHP.</p></div></div><dl class="admin-definition-list"><div><dt>Server</dt><dd><?= htmlspecialchars($server) ?></dd></div><div><dt>PHP</dt><dd><?= htmlspecialchars($phpVersion) ?></dd></div><div><dt>Upload maximum</dt><dd><?= htmlspecialchars($uploadMax) ?></dd></div><div><dt>POST maximum</dt><dd><?= htmlspecialchars($postMax) ?></dd></div><div><dt>Memory limit</dt><dd><?= htmlspecialchars($memoryLimit) ?></dd></div><div><dt>File uploads</dt><dd><span class="admin-status <?= $fileUploads ? 'success' : 'danger' ?>"><?= $fileUploads ? 'Enabled' : 'Disabled' ?></span></dd></div></dl></section>
            <section class="admin-operation-panel"><div class="admin-section-heading"><div><h2>Storage</h2><p>Current application storage footprint.</p></div></div><dl class="admin-definition-list"><div><dt>Database</dt><dd><?= $dbSize ?> MB</dd></div><div><dt>Song files</dt><dd><?= $songSize ?> MB</dd></div><div><dt>Cover art</dt><dd><?= $coverSize ?> MB</dd></div><div><dt>Error logs</dt><dd><?= $logSize ?> MB</dd></div><div><dt>Log files</dt><dd><?= (int) $logCount ?></dd></div></dl><a href="<?= BASE_URL ?>/admin/uploads" class="admin-inline-link">Inspect upload storage &rarr;</a></section>
        </div>

        <section class="admin-maintenance-panel <?= $maintenance ? 'is-active' : '' ?>"><div><span class="admin-status <?= $maintenance ? 'warning' : 'success' ?>"><?= $maintenance ? 'Active' : 'Off' ?></span><h2>Maintenance mode</h2><p><?= $maintenance ? 'Non-admin users currently see the maintenance page.' : 'The application is currently available to members.' ?></p></div><form method="POST" action="<?= BASE_URL ?>/admin/toggle-maintenance" onsubmit="return confirm('<?= $maintenance ? 'Disable maintenance mode and reopen the site?' : 'Enable maintenance mode for all non-admin users?' ?>')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><button type="submit" class="btn <?= $maintenance ? 'btn-success' : 'btn-warning' ?>"><?= $maintenance ? 'Disable maintenance' : 'Enable maintenance' ?></button></form></section>

        <section class="admin-operation-panel admin-recent-logs"><div class="admin-section-heading"><div><h2>Recent log files</h2><p>Newest application log files on disk.</p></div><a href="<?= BASE_URL ?>/admin/logs">View logs</a></div><?php if (empty($recentLogs)): ?><div class="admin-empty-state">No log files found.</div><?php else: ?><div class="admin-activity-list"><?php foreach ($recentLogs as $log): ?><div class="admin-activity-item"><span class="admin-activity-mark">L</span><span><strong><?= htmlspecialchars($log['name']) ?></strong><small><?= htmlspecialchars($log['modified']) ?></small></span><span><?= $log['size'] >= 1024 ? round($log['size'] / 1024, 1) . ' KB' : $log['size'] . ' B' ?></span></div><?php endforeach; ?></div><?php endif; ?></section>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
