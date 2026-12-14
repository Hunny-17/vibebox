<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'logs'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-logs-page">
        <div id="toast-container" aria-live="polite"><?php foreach ($flashMessages as $msg): ?><div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
        <header class="admin-page-header"><div><h1 class="admin-page-title">System logs</h1><p>Filter application events by date and source.</p></div></header>
        <div class="admin-log-toolbar">
            <form method="GET" action="<?= BASE_URL ?>/admin/logs" class="admin-log-filter"><label><span>Date</span><input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>"></label><label><span>Source</span><select name="level" class="form-select"><option value="">All sources</option><?php foreach (['ERROR','EXCEPTION','FATAL','AUTH','DATABASE','ROUTER','SONG','PASSWORD'] as $option): ?><option value="<?= $option ?>" <?= $level === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></label><button type="submit" class="btn btn-primary">Apply filter</button></form>
            <form method="POST" action="<?= BASE_URL ?>/admin/logs/clear" onsubmit="return confirm('Clear all log files permanently?')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><button type="submit" class="btn btn-outline-danger">Clear all logs</button></form>
        </div>
        <?php if (empty($entries)): ?>
            <div class="admin-empty-state admin-empty-success">No log entries match these filters.</div>
        <?php else: ?>
            <div class="admin-log-list" role="list">
            <?php foreach ($entries as $entry): ?>
                <?php $levelClass = in_array($entry['level'], ['ERROR','FATAL','EXCEPTION'], true) ? 'danger' : (in_array($entry['level'], ['AUTH','PASSWORD'], true) ? 'warning' : 'info'); ?>
                <article class="admin-log-entry" role="listitem"><div><span class="admin-status <?= $levelClass ?>"><?= htmlspecialchars($entry['level']) ?></span><time><?= htmlspecialchars($entry['timestamp']) ?></time></div><p><?= htmlspecialchars($entry['message']) ?></p></article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
