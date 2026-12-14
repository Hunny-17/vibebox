<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'users'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-user-detail-page">
        <div id="toast-container"></div>

        <header class="admin-user-hero">
            <div class="admin-user-identity">
                <div class="detail-avatar" style="<?= !empty($user['avatar']) ? 'background-image:url(' . BASE_URL . '/public/uploads/avatars/' . htmlspecialchars($user['avatar']) . ');background-size:cover;background-position:center' : '' ?>">
                    <?= empty($user['avatar']) ? strtoupper(mb_substr($user['username'], 0, 2, 'UTF-8')) : '' ?>
                </div>
                <div>
                    <h1><?= htmlspecialchars($user['username']) ?></h1>
                    <div class="detail-subtitle"><?= htmlspecialchars($user['email']) ?></div>
                </div>
            </div>
            <div class="admin-user-actions">
                <a href="<?= BASE_URL ?>/admin/users/edit?id=<?= (int) $user['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-primary btn-sm">Back</a>
            </div>
        </header>

        <div class="detail-info-grid mb-4">
            <div class="detail-info-item">
                <span class="detail-info-label">Role</span>
                <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= htmlspecialchars($user['role']) ?></span>
            </div>
            <div class="detail-info-item">
                <span class="detail-info-label">Status</span>
                <?= !empty($user['is_banned']) ? '<span class="badge bg-danger">Banned</span>' : '<span class="badge bg-success">Active</span>' ?>
            </div>
            <div class="detail-info-item">
                <span class="detail-info-label">User ID</span>
                <span class="detail-info-value">#<?= (int) $user['id'] ?></span>
            </div>
            <div class="detail-info-item">
                <span class="detail-info-label">Joined</span>
                <span class="detail-info-value"><?= htmlspecialchars($user['created_at']) ?></span>
            </div>
            <div class="detail-info-item">
                <span class="detail-info-label">Uploads</span>
                <span class="detail-info-value"><?= count($uploadedSongs) ?></span>
            </div>
            <div class="detail-info-item">
                <span class="detail-info-label">Playlists</span>
                <span class="detail-info-value"><?= count($playlists) ?></span>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <?php if (!empty($uploadedSongs)): ?>
                <div class="card detail-card">
                    <div class="detail-card-header">
                        <span>Uploaded Songs</span>
                        <span class="detail-card-count"><?= count($uploadedSongs) ?></span>
                    </div>
                    <ul class="detail-list">
                        <?php foreach ($uploadedSongs as $s): ?>
                            <li class="detail-list-item">
                                <span class="detail-list-icon song-icon"></span>
                                <div class="detail-list-text">
                                    <span class="detail-list-title"><?= htmlspecialchars($s['title']) ?></span>
                                    <span class="detail-list-sub"><?= htmlspecialchars($s['artist']) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (!empty($playlists)): ?>
                <div class="card detail-card">
                    <div class="detail-card-header">
                        <span>Playlists</span>
                        <span class="detail-card-count"><?= count($playlists) ?></span>
                    </div>
                    <ul class="detail-list">
                        <?php foreach ($playlists as $p): ?>
                            <li class="detail-list-item">
                                <span class="detail-list-icon playlist-icon"></span>
                                <span class="detail-list-title"><?= htmlspecialchars($p['name']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (!empty($favorites)): ?>
                <div class="card detail-card">
                    <div class="detail-card-header">
                        <span>Favorites</span>
                        <span class="detail-card-count"><?= count($favorites) ?></span>
                    </div>
                    <ul class="detail-list">
                        <?php foreach ($favorites as $f): ?>
                            <li class="detail-list-item">
                                <span class="detail-list-icon heart-icon"></span>
                                <div class="detail-list-text">
                                    <span class="detail-list-title"><?= htmlspecialchars($f['title']) ?></span>
                                    <span class="detail-list-sub"><?= htmlspecialchars($f['artist']) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <?php if (!empty($history)): ?>
                <div class="card detail-card">
                    <div class="detail-card-header">
                        <span>Recent Listens</span>
                        <span class="detail-card-count"><?= count($history) ?></span>
                    </div>
                    <div class="detail-table-wrap">
                        <table class="detail-table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Artist</th>
                                    <th style="text-align:center">Plays</th>
                                    <th style="text-align:right">When</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $h): ?>
                                <tr>
                                    <td class="detail-table-title"><?= htmlspecialchars($h['title']) ?></td>
                                    <td><?= htmlspecialchars($h['artist']) ?></td>
                                    <td style="text-align:center"><span class="play-count-badge"><?= (int) $h['play_count'] ?></span></td>
                                    <td style="text-align:right;white-space:nowrap"><?= htmlspecialchars($h['listened_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (empty($uploadedSongs) && empty($playlists) && empty($favorites) && empty($history)): ?>
                <div class="card detail-card">
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <div class="empty-title">No Data</div>
                        <div class="empty-sub">This user hasn't created anything yet.</div>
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
