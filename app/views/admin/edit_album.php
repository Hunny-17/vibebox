<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'albums'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-edit-page">
        <header class="admin-page-header">
            <div><a href="<?= BASE_URL ?>/admin/albums" class="back">&larr; Albums</a><h1 class="admin-page-title"><?= !empty($album) ? 'Edit album' : 'Create album' ?></h1><p>Keep the release information consistent across the catalog.</p></div>
        </header>

        <div class="admin-form-panel">
                <form method="POST" action="<?= BASE_URL ?>/admin/albums/<?= !empty($album) ? 'edit' : 'create' ?>" data-soft-submit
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
                    <?php if (!empty($album) && !empty($album['cover_path'])): ?>
                        <div class="admin-cover-preview mb-2">
                            <img src="<?= COVER_URL . htmlspecialchars($album['cover_path']) ?>"
                                 alt="Current album cover">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="cover" name="cover" class="form-control"
                           accept="image/jpeg,image/png,image/webp,image/gif">
                    <?php if (!empty($album) && !empty($album['cover_path'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger mt-2"
                                onclick="confirmModal('Remove this cover?',function(){var f=document.createElement('form');f.method='POST';f.action='<?= BASE_URL ?>/admin/albums/remove-cover';f.setAttribute('data-soft-submit','');f.innerHTML='<input type=hidden name=_token value=<?= $_csrf_token ?>><input type=hidden name=id value=<?= (int) $album['id'] ?>>';document.body.appendChild(f);f.requestSubmit();})">Remove Cover</button>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="<?= BASE_URL ?>/admin/albums" class="btn-cancel">Cancel</a>
                    </div>
                </form>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
