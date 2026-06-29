<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
    <?php require __DIR__ . '/../partials/nav.php'; ?>

    <div class="container container-narrow py-4">
        <a href="<?= BASE_URL ?>/songs" class="back">&larr; Back to Songs</a>

        <div class="card">
            <div class="card-body">
                <h1 class="mb-4">Upload Song</h1>

                <div id="toast-container">
                    <?php if (!empty($error)): ?>
                        <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                </div>

                <form method="POST" action="<?= BASE_URL ?>/songs/upload" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" id="title" name="title" class="form-control" required>

                    <label for="artist" class="form-label mt-3">Artist</label>
                    <input type="text" id="artist" name="artist" class="form-control" required>

                    <label for="album_id" class="form-label mt-3">Album (optional)</label>
                    <select id="album_id" name="album_id" class="form-select">
                        <option value="">— No album —</option>
                        <?php foreach ($albums as $album): ?>
                            <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> — <?= htmlspecialchars($album['artist']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="song_file" class="form-label mt-3">Audio File (MP3 / WAV)</label>
                    <input type="file" id="song_file" name="song_file" class="form-control" accept="audio/mpeg,audio/wav,.mp3,.wav" required>

                    <button type="submit" class="btn btn-primary mt-4">Upload</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
