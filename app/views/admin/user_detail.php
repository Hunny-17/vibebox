<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'users'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container"></div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>User: <?= htmlspecialchars($user['username']) ?></h1>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/admin/users/edit?id=<?= (int) $user['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-primary btn-sm">← Back</a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5>Info</h5>
                        <table class="table table-dark table-borderless mb-0">
                            <tr><th>ID</th><td><?= (int) $user['id'] ?></td></tr>
                            <tr><th>Username</th><td><?= htmlspecialchars($user['username']) ?></td></tr>
                            <tr><th>Email</th><td><?= htmlspecialchars($user['email']) ?></td></tr>
                            <tr><th>Role</th><td><span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= htmlspecialchars($user['role']) ?></span></td></tr>
                            <tr><th>Status</th><td><?= !empty($user['is_banned']) ? '<span class="badge bg-danger">Banned</span>' : '<span class="badge bg-success">Active</span>' ?></td></tr>
                            <tr><th>Joined</th><td><?= htmlspecialchars($user['created_at']) ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <?php if (!empty($playlists)): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5>Playlists (<?= count($playlists) ?>)</h5>
                        <ul style="list-style:none;padding:0;margin:0">
                            <?php foreach ($playlists as $p): ?>
                                <li style="padding:4px 0">📋 <?= htmlspecialchars($p['name']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($favorites)): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5>Favorites (<?= count($favorites) ?>)</h5>
                        <ul style="list-style:none;padding:0;margin:0">
                            <?php foreach ($favorites as $f): ?>
                                <li style="padding:4px 0">♡ <?= htmlspecialchars($f['title']) ?> — <?= htmlspecialchars($f['artist']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($uploadedSongs)): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5>Uploaded Songs (<?= count($uploadedSongs) ?>)</h5>
                        <ul style="list-style:none;padding:0;margin:0">
                            <?php foreach ($uploadedSongs as $s): ?>
                                <li style="padding:4px 0">🎵 <?= htmlspecialchars($s['title']) ?> — <?= htmlspecialchars($s['artist']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($history)): ?>
                <div class="card">
                    <div class="card-body">
                        <h5>Recent Listens (<?= count($history) ?>)</h5>
                        <div style="max-height:400px;overflow-y:auto">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead><tr><th>Title</th><th>Artist</th><th>Plays</th><th>Listened</th></tr></thead>
                                <tbody>
                                    <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($h['title']) ?></td>
                                        <td><?= htmlspecialchars($h['artist']) ?></td>
                                        <td><?= (int) $h['play_count'] ?></td>
                                        <td><?= htmlspecialchars($h['listened_at']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
