<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'health'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <h1 class="mb-4">System Health</h1>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.25rem">PHP Version</div>
                        <div class="fs-4 fw-bold" style="color:#8b5cf6"><?= htmlspecialchars($phpVersion) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.25rem">Database</div>
                        <div class="fs-4 fw-bold" style="color:#8b5cf6"><?= $dbSize ?> MB</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.25rem">Audio Files</div>
                        <div class="fs-4 fw-bold" style="color:#8b5cf6"><?= $songSize ?> MB</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.25rem">Cover Art</div>
                        <div class="fs-4 fw-bold" style="color:#8b5cf6"><?= $coverSize ?> MB</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2>Server Info</h2>
                        <table class="table" style="font-size:0.875rem">
                            <tr><td>Server</td><td><?= htmlspecialchars($server) ?></td></tr>
                            <tr><td>PHP Version</td><td><?= htmlspecialchars($phpVersion) ?></td></tr>
                            <tr><td>Upload Max</td><td><?= htmlspecialchars($uploadMax) ?></td></tr>
                            <tr><td>Post Max</td><td><?= htmlspecialchars($postMax) ?></td></tr>
                            <tr><td>Memory Limit</td><td><?= htmlspecialchars($memoryLimit) ?></td></tr>
                            <tr><td>File Uploads</td><td><?= $fileUploads ? '<span style="color:#22c55e">Enabled</span>' : '<span style="color:#ef4444">Disabled</span>' ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2>Storage</h2>
                        <table class="table" style="font-size:0.875rem">
                            <tr><td>Database</td><td><?= $dbSize ?> MB</td></tr>
                            <tr><td>Song Files</td><td><?= $songSize ?> MB</td></tr>
                            <tr><td>Cover Art</td><td><?= $coverSize ?> MB</td></tr>
                            <tr><td>Error Logs</td><td><?= $logSize ?> MB (<?= $logCount ?> files)</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-2">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2>Maintenance Mode</h2>
                        </div>
                        <p style="color:var(--text-muted);font-size:0.875rem">
                            <?php if ($maintenance): ?>
                                Maintenance mode is <span style="color:#f59e0b;font-weight:600">ON</span>. Non-admin users will see a maintenance page.
                            <?php else: ?>
                                Maintenance mode is <span style="color:#22c55e;font-weight:600">OFF</span>.
                            <?php endif; ?>
                        </p>
                        <form method="POST" action="<?= BASE_URL ?>/admin/toggle-maintenance">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <button type="submit" class="btn <?= $maintenance ? 'btn-success' : 'btn-warning' ?>">
                                <?= $maintenance ? 'Disable' : 'Enable' ?> Maintenance
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h2>Recent Logs</h2>
                        <?php if (empty($recentLogs)): ?>
                            <p style="color:var(--text-muted);font-size:0.875rem">No log files found.</p>
                        <?php else: ?>
                            <table class="table" style="font-size:0.875rem">
                                <thead><tr><th>File</th><th>Size</th><th>Modified</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($log['name']) ?></td>
                                        <td><?= $log['size'] > 1024 ? round($log['size'] / 1024, 1) . ' KB' : $log['size'] . ' B' ?></td>
                                        <td><?= htmlspecialchars($log['modified']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <a href="<?= BASE_URL ?>/admin/logs" class="btn btn-primary btn-sm mt-2">View All Logs</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
