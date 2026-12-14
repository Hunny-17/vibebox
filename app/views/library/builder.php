<?php require __DIR__ . '/../partials/head.php'; ?>
<body><div class="app-layout">
    <?php $active='library'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content smart-library" data-library data-builder
        data-fields="<?= htmlspecialchars(json_encode($fields,JSON_THROW_ON_ERROR),ENT_QUOTES,'UTF-8') ?>"
        data-definition="<?= htmlspecialchars($selected['definition'] ?? '',ENT_QUOTES,'UTF-8') ?>">
        <header class="smart-heading"><h1>Smart Playlists</h1><a href="<?= BASE_URL ?>/library">Library</a></header>
        <nav class="smart-collections" aria-label="Saved smart playlists">
            <a href="<?= BASE_URL ?>/library/smart"<?= !$id?' aria-current="page"':'' ?>>New playlist</a>
            <?php foreach ($lists as $item): ?><a href="<?= BASE_URL ?>/library/smart?id=<?= (int)$item['id'] ?>"<?= (int)$item['id']===$id?' aria-current="page"':'' ?>><?= htmlspecialchars($item['name']) ?></a><?php endforeach; ?>
        </nav>
        <?php if ($id && !$selected): ?><p>Smart playlist not found.</p><?php else: ?>
            <?php if (!$caps['saved']): ?><p class="smart-muted">Saving is unavailable on this server. Preview and playback are available.</p><?php endif; ?>
            <form data-builder-form class="smart-builder">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="smart-filters">
                    <label>Name <input name="name" maxlength="100" value="<?= htmlspecialchars($selected['name'] ?? '') ?>"></label>
                    <label>Match <select name="match"><option value="all">All (AND)</option><option value="any">Any (OR)</option></select></label>
                    <label>Sort <select name="sort"><option value="title">Title</option><option value="added">Date added</option><option value="plays">Your qualified plays</option><option value="last">Last qualified play</option></select></label>
                    <label>Track limit <input name="limit" type="number" min="1" max="200" value="50" required></label>
                </div>
                <div data-rule-list></div>
                <div class="smart-toolbar">
                    <button type="button" data-rule-add>Add rule</button>
                    <button type="submit">Preview</button>
                    <?php if ($caps['saved']): ?>
                        <button type="button" data-builder-save="save">Save playlist</button>
                        <?php if ($selected): ?><button type="button" data-builder-save="duplicate">Duplicate</button><button type="button" data-builder-save="delete">Delete</button><?php endif; ?>
                    <?php endif; ?>
                </div>
            </form>
            <section class="smart-preview"><h2>Preview</h2>
                <div class="smart-toolbar" data-library-play hidden>
                    <button type="button" data-snapshot="play">Play</button>
                    <button type="button" data-snapshot="shuffle">Shuffle</button>
                    <button type="button" data-snapshot="queue">Add to Queue</button>
                </div>
                <ul data-preview-rows></ul>
                <nav class="smart-pagination" aria-label="Preview pages" hidden>
                    <button type="button" data-preview-step="-1">Previous</button>
                    <span data-preview-page></span><button type="button" data-preview-step="1">Next</button>
                </nav>
            </section>
        <?php endif; ?>
        <p class="smart-status" data-library-status role="status"></p>
    </main>
</div><?php require __DIR__ . '/../partials/player_bar.php'; ?></body></html>
