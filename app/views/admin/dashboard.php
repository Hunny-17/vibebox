<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php if (!empty($flash)): ?>
                <div class="toast-msg toast-success"><?= htmlspecialchars($flash) ?></div>
            <?php endif; ?>
        </div>
        <h1 class="mb-4">Admin Dashboard</h1>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="fs-1 mb-1">👥</div>
                        <div class="fs-3 fw-bold" style="color:#8b5cf6"><?= $totalUsers ?></div>
                        <div style="font-size:0.9rem;color:var(--text)">Total Users</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="fs-1 mb-1">🎵</div>
                        <div class="fs-3 fw-bold" style="color:#8b5cf6"><?= $totalSongs ?></div>
                        <div style="font-size:0.9rem;color:var(--text)">Total Songs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="fs-1 mb-1">📋</div>
                        <div class="fs-3 fw-bold" style="color:#8b5cf6"><?= $totalPlaylists ?></div>
                        <div style="font-size:0.9rem;color:var(--text)">Total Playlists</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="fs-1 mb-1">▶️</div>
                        <div class="fs-3 fw-bold" style="color:#8b5cf6"><?= $totalListens ?></div>
                        <div style="font-size:0.9rem;color:var(--text)">Total Listens</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-3 mb-4">
            <a href="<?= BASE_URL ?>/admin/songs" class="btn btn-primary">Manage Songs</a>
            <a href="<?= BASE_URL ?>/admin/users" class="btn btn-primary">Manage Users</a>
        </div>

        <div class="row g-4">
            <?php if (!empty($mostPlayedSongs)): ?>
            <div class="col-md-6">
                <h2 class="mb-3">Most Played</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Plays</th></tr></thead>
                        <tbody>
                            <?php $i=1; foreach ($mostPlayedSongs as $s): ?>
                            <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($s['title']) ?></td><td><?= htmlspecialchars($s['artist']) ?></td><td><?= (int) $s['play_count'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($topUsers)): ?>
            <div class="col-md-6">
                <h2 class="mb-3">Most Active Users</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Username</th><th>Listens</th></tr></thead>
                        <tbody>
                            <?php $i=1; foreach ($topUsers as $u): ?>
                            <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($u['username']) ?></td><td><?= (int) $u['listens'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="row g-4 mt-2">
            <?php if (!empty($recentUsers)): ?>
            <div class="col-md-6">
                <h2 class="mb-3">Recent Users</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentUsers as $u): ?>
                            <tr><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars($u['email']) ?></td><td><span class="badge bg-secondary"><?= htmlspecialchars($u['role']) ?></span></td><td><?= htmlspecialchars($u['created_at']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($recentSongs)): ?>
            <div class="col-md-6">
                <h2 class="mb-3">Recent Songs</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>Title</th><th>Artist</th><th>Mood</th><th>Uploaded by</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentSongs as $s): ?>
                            <tr><td><?= htmlspecialchars($s['title']) ?></td><td><?= htmlspecialchars($s['artist']) ?></td><td><?= !empty($s['mood']) ? '<span class="badge bg-secondary">' . htmlspecialchars($s['mood']) . '</span>' : '<span class="text-muted">—</span>' ?></td><td><?= htmlspecialchars($s['uploader'] ?? 'N/A') ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
