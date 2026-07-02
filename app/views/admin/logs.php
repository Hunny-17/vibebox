<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'logs'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Error Logs</h1>
            <div class="d-flex gap-2">
                <form method="GET" action="<?= BASE_URL ?>/admin/logs" class="d-flex gap-2">
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>">
                    <select name="level" class="form-select" style="width:auto">
                        <option value="">All levels</option>
                        <option value="ERROR" <?= $level === 'ERROR' ? 'selected' : '' ?>>ERROR</option>
                        <option value="EXCEPTION" <?= $level === 'EXCEPTION' ? 'selected' : '' ?>>EXCEPTION</option>
                        <option value="FATAL" <?= $level === 'FATAL' ? 'selected' : '' ?>>FATAL</option>
                        <option value="AUTH" <?= $level === 'AUTH' ? 'selected' : '' ?>>AUTH</option>
                        <option value="DATABASE" <?= $level === 'DATABASE' ? 'selected' : '' ?>>DATABASE</option>
                        <option value="ROUTER" <?= $level === 'ROUTER' ? 'selected' : '' ?>>ROUTER</option>
                        <option value="SONG" <?= $level === 'SONG' ? 'selected' : '' ?>>SONG</option>
                        <option value="PASSWORD" <?= $level === 'PASSWORD' ? 'selected' : '' ?>>PASSWORD</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </form>
                <form method="POST" action="<?= BASE_URL ?>/admin/logs/clear" onsubmit="return confirm('Clear all logs?')">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <button type="submit" class="btn btn-danger">Clear All</button>
                </form>
            </div>
        </div>

        <?php if (empty($entries)): ?>
            <div class="alert alert-success">No log entries found for the selected filters.</div>
        <?php else: ?>
            <div class="card">
                <div class="card-body" style="padding:1rem">
                    <pre style="font-size:0.75rem;line-height:1.6;max-height:70vh;overflow-y:auto;margin:0;color:var(--text)">
<?php foreach ($entries as $entry):
    $levelColors = ['ERROR' => '#ef4444', 'EXCEPTION' => '#f59e0b', 'FATAL' => '#dc2626', 'DATABASE' => '#3b82f6', 'AUTH' => '#8b5cf6', 'ROUTER' => '#ec4899', 'SONG' => '#22c55e', 'PASSWORD' => '#f97316'];
    $color = $levelColors[$entry['level']] ?? '#94a3b8';
?>
[<span style="color:var(--text-muted)"><?= htmlspecialchars($entry['timestamp']) ?></span>] [<span style="color:<?= $color ?>;font-weight:600"><?= htmlspecialchars($entry['level']) ?></span>] <?= htmlspecialchars($entry['message']) ?><?= "\n" ?>
<?php endforeach; ?>
                    </pre>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
