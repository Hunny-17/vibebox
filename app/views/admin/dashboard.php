<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'dashboard'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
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
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="fs-1 mb-1">💿</div>
                        <div class="fs-3 fw-bold" style="color:#8b5cf6"><?= $totalAlbums ?></div>
                        <div style="font-size:0.9rem;color:var(--text)">Total Albums</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-3 mb-4 flex-wrap">
            <a href="<?= BASE_URL ?>/admin/songs" class="btn btn-primary">Manage Songs</a>
            <a href="<?= BASE_URL ?>/admin/users" class="btn btn-primary">Manage Users</a>
            <?php if ($maintenance): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/toggle-maintenance" style="display:inline">
                    <input type="hidden" name="_token" value="<?= $_SESSION['_csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-warning">🔧 Disable Maintenance Mode</button>
                </form>
            <?php else: ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/toggle-maintenance" style="display:inline">
                    <input type="hidden" name="_token" value="<?= $_SESSION['_csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-outline-warning">🔧 Enable Maintenance Mode</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Nav tabs -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist" style="border-color:var(--border)">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="popular-tab" data-bs-toggle="tab" data-bs-target="#popular" type="button" role="tab" style="color:var(--text-muted);background:transparent;border-color:var(--border)">Popular</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="recent-tab" data-bs-toggle="tab" data-bs-target="#recent" type="button" role="tab" style="color:var(--text-muted);background:transparent;border-color:var(--border)">Recent</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="stats-tab" data-bs-toggle="tab" data-bs-target="#stats" type="button" role="tab" style="color:var(--text-muted);background:transparent;border-color:var(--border)">Stats</button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="popular" role="tabpanel">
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

                    <?php if (!empty($weeklyTop)): ?>
                    <div class="col-md-6">
                        <h2 class="mb-3">🔥 Weekly Top Songs</h2>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Weekly Listens</th></tr></thead>
                                <tbody>
                                    <?php $i=1; foreach ($weeklyTop as $s): ?>
                                    <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($s['title']) ?></td><td><?= htmlspecialchars($s['artist']) ?></td><td><?= (int) $s['weekly_listens'] ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade" id="recent" role="tabpanel">
                <div class="row g-4">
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

                    <?php if (!empty($recentPlayedSystem)): ?>
                    <div class="col-md-6">
                        <h2 class="mb-3">⚡ Recently Played</h2>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead><tr><th>Song</th><th>Artist</th><th>User</th><th>When</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recentPlayedSystem as $r): ?>
                                    <tr><td><?= htmlspecialchars($r['title']) ?></td><td><?= htmlspecialchars($r['artist']) ?></td><td><?= htmlspecialchars($r['username']) ?></td><td><?= htmlspecialchars($r['listened_at']) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade" id="stats" role="tabpanel">
                <div class="row g-4">
                    <?php if (!empty($monthlyRegistrations)): ?>
                    <div class="col-12">
                        <h2 class="mb-3">📈 Registrations</h2>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0" style="max-width:400px">
                                <thead><tr><th>Month</th><th>New Users</th></tr></thead>
                                <tbody>
                                    <?php foreach ($monthlyRegistrations as $m): ?>
                                    <tr><td><?= htmlspecialchars($m['month']) ?></td><td><?= (int) $m['count'] ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Active tab styling -->
        <style>
        .nav-tabs .nav-link.active { color: var(--accent) !important; background: var(--bg-card) !important; border-color: var(--border) !important; border-bottom-color: transparent !important; }
        .nav-tabs .nav-link:not(.active):hover { border-color: transparent; color: var(--text) !important; }
        .nav-tabs { border-bottom-color: var(--border); }
        </style>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
