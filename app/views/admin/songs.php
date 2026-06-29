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
        <h1 class="mb-4">Manage Songs</h1>

        <?php if (empty($songs)): ?>
            <div class="alert alert-danger">No songs found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th></th>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Mood</th>
                            <th>Genre</th>
                            <th>Uploaded by</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($songs as $song): ?>
                            <?php
                            $hash = crc32($song['title'] . $song['artist']);
                            $hue = abs($hash) % 360;
                            $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                            ?>
                            <tr>
                                <td><?= (int) $song['id'] ?></td>
                                <td><span class="admin-song-art" style="background:hsl(<?= $hue ?>,60%,40%)"><?= htmlspecialchars($initials) ?></span></td>
                                <td><?= htmlspecialchars($song['title']) ?></td>
                                <td><?= htmlspecialchars($song['artist']) ?></td>
                                <td><?= !empty($song['mood']) ? '<span class="badge bg-secondary">' . htmlspecialchars($song['mood']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($song['genre']) ? '<span class="badge bg-secondary">' . htmlspecialchars($song['genre']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= htmlspecialchars($song['uploader'] ?? 'N/A') ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="<?= BASE_URL ?>/admin/songs/edit?id=<?= (int) $song['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/songs/delete"
                                              onsubmit="return confirm('Bạn chắc chắn muốn xóa không?')">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="id" value="<?= (int) $song['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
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
