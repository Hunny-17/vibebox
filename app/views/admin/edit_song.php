<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'songs'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <a href="<?= BASE_URL ?>/admin/songs" class="back">&larr; Back to Songs</a>
        <h1 class="mb-4">Edit Song</h1>

        <div class="card" style="max-width:520px">
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/admin/songs/edit" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="id" value="<?= (int) $song['id'] ?>">

                    <label for="title" class="form-label">Title</label>
                    <input type="text" id="title" name="title" class="form-control"
                           value="<?= htmlspecialchars($song['title']) ?>" required>

                    <label for="artist" class="form-label mt-3">Artist</label>
                    <input type="text" id="artist" name="artist" class="form-control"
                           value="<?= htmlspecialchars($song['artist']) ?>" required>

                    <label for="mood" class="form-label mt-3">Mood</label>
                    <select id="mood" name="mood" class="form-select">
                        <option value="">— Select mood —</option>
                        <?php foreach (['happy', 'sad', 'chill', 'energetic', 'focus'] as $m): ?>
                            <option value="<?= $m ?>" <?= ($song['mood'] ?? '') === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="genre" class="form-label mt-3">Genre</label>
                    <input type="text" id="genre" name="genre" class="form-control"
                           value="<?= htmlspecialchars($song['genre'] ?? '') ?>"
                           placeholder="e.g. Pop, Rock, Jazz">

                    <label for="album_id" class="form-label mt-3">Album</label>
                    <select id="album_id" name="album_id" class="form-select">
                        <option value="">— No album —</option>
                        <?php foreach ($albums as $album): ?>
                            <option value="<?= (int) $album['id'] ?>" <?= ($song['album_id'] ?? '') == $album['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($album['title']) ?> — <?= htmlspecialchars($album['artist']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="cover" class="form-label mt-3">Cover Art (optional)</label>
                    <input type="file" id="cover" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                    <?php if (!empty($song['cover_path'])): ?>
                        <p class="mt-2" style="font-size:0.8rem;color:var(--text-muted)">Current: <?= htmlspecialchars($song['cover_path']) ?></p>
                    <?php endif; ?>

                    <label for="lyrics" class="form-label mt-3">Lyrics</label>
                    <textarea id="lyrics" name="lyrics" class="form-control" rows="6"
                              placeholder="Optional – plain text or timed [mm:ss.xx] lyrics"><?= htmlspecialchars($song['lyrics'] ?? '') ?></textarea>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="<?= BASE_URL ?>/admin/songs" class="btn btn-secondary" style="background:#2d1f4e;border-color:#2d1f4e;color:#e2e8f0">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
