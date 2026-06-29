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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Albums</h1>
            <a href="<?= BASE_URL ?>/admin/albums/create" class="btn btn-primary">+ New Album</a>
        </div>

        <?php if (empty($albums)): ?>
            <div class="alert alert-danger">No albums found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cover</th>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Year</th>
                            <th>Genre</th>
                            <th>Songs</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($albums as $album):
                            $hash = crc32($album['title'] . $album['artist']);
                            $hue = abs($hash) % 360;
                            $initials = strtoupper(mb_substr($album['title'], 0, 1, 'UTF-8') . mb_substr($album['artist'], 0, 1, 'UTF-8'));
                            $coverStyle = !empty($album['cover_path'])
                                ? 'background-image:url(' . BASE_URL . '/uploads/covers/' . htmlspecialchars($album['cover_path']) . ');background-size:cover;background-position:center'
                                : 'background:hsl(' . $hue . ',60%,40%)';
                        ?>
                            <tr>
                                <td><?= (int) $album['id'] ?></td>
                                <td><span class="admin-song-art" style="<?= $coverStyle ?>"><?= empty($album['cover_path']) ? htmlspecialchars($initials) : '' ?></span></td>
                                <td><?= htmlspecialchars($album['title']) ?></td>
                                <td><?= htmlspecialchars($album['artist']) ?></td>
                                <td><?= !empty($album['year']) ? (int) $album['year'] : '<span class="text-muted">—</span>' ?></td>
                                <td><?= !empty($album['genre']) ? '<span class="badge bg-secondary">' . htmlspecialchars($album['genre']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                                <td><?= (int) $album['song_count'] ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="<?= BASE_URL ?>/admin/albums/edit?id=<?= (int) $album['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/albums/delete"
                                              onsubmit="return confirm('Delete this album? Songs will not be deleted.')">
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <input type="hidden" name="id" value="<?= (int) $album['id'] ?>">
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
