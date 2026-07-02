<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'albums'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <a href="<?= BASE_URL ?>/admin/albums" class="back">&larr; Back to Albums</a>
        <h1 class="mb-4"><?= !empty($album) ? 'Edit Album' : 'Create Album' ?></h1>

        <div class="card" style="max-width:520px">
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/admin/albums/<?= !empty($album) ? 'edit' : 'create' ?>"
                      enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <?php if (!empty($album)): ?>
                        <input type="hidden" name="id" value="<?= (int) $album['id'] ?>">
                    <?php endif; ?>

                    <label for="title" class="form-label">Album Title</label>
                    <input type="text" id="title" name="title" class="form-control"
                           value="<?= htmlspecialchars($album['title'] ?? '') ?>" required>

                    <label for="artist" class="form-label mt-3">Artist</label>
                    <input type="text" id="artist" name="artist" class="form-control"
                           value="<?= htmlspecialchars($album['artist'] ?? '') ?>" required>

                    <label for="year" class="form-label mt-3">Year</label>
                    <input type="number" id="year" name="year" class="form-control"
                           value="<?= !empty($album['year']) ? (int) $album['year'] : '' ?>"
                           min="1900" max="2099" placeholder="e.g. 2024">

                    <label for="genre" class="form-label mt-3">Genre</label>
                    <input type="text" id="genre" name="genre" class="form-control"
                           value="<?= htmlspecialchars($album['genre'] ?? '') ?>"
                           placeholder="e.g. Pop, Rock, Jazz">

                    <label for="cover" class="form-label mt-3">Cover Art</label>
                    <input type="file" id="cover" name="cover" class="form-control"
                           accept="image/jpeg,image/png,image/webp,image/gif">
                    <?php if (!empty($album['cover_path'])): ?>
                        <p class="mt-2" style="font-size:0.8rem;color:var(--text-muted)">
                            Current: <?= htmlspecialchars($album['cover_path']) ?>
                        </p>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="<?= BASE_URL ?>/admin/albums" class="btn btn-secondary" style="background:#2d1f4e;border-color:#2d1f4e;color:#e2e8f0">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
