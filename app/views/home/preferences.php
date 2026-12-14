<?php require __DIR__ . '/../partials/head.php'; ?>
<body><div class="app-layout">
    <?php $active='home'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content vibe-preferences" data-vibe-settings>
        <header class="home-section-heading"><h1>Recommendation preferences</h1><a href="<?= BASE_URL ?>/home">Back to Home</a></header>
        <div class="vibe-actions">
            <p>Personalization: <strong><?= $enabled ? 'On' : 'Off' ?></strong></p>
            <button type="button" data-vibe-action="<?= $enabled?'disable':'enable' ?>"><?= $enabled?'Turn off':'Turn on' ?></button>
            <?php if ($available): ?><button type="button" data-vibe-action="reset">Reset feedback</button><?php endif; ?>
        </div>
        <p>Turning off personalization uses general catalog picks. Reset removes recommendation feedback and hidden tracks, not Favorites or listening history.</p>
        <?php if (!$available): ?><p>On this server, the toggle applies to the current sign-in only. Saved feedback requires a schema update.</p><?php endif; ?>
        <?php if ($hidden): ?>
            <section><h2>Hidden from recommendations</h2>
                <ul class="vibe-hidden"><?php foreach ($hidden as $track): ?>
                    <li><span><?= htmlspecialchars($track['title']) ?> · <?= htmlspecialchars($track['artist']) ?></span>
                        <button type="button" data-vibe-action="undo" data-vibe-id="<?= (int)$track['id'] ?>">Undo hide</button></li>
                <?php endforeach; ?></ul>
            </section>
        <?php endif; ?>
        <nav aria-label="Hidden tracks pages" class="vibe-actions">
            <?php if ($after): ?><a href="<?= BASE_URL ?>/recommendations/settings">First page</a><?php endif; ?>
            <?php if ($more): ?><a href="<?= BASE_URL ?>/recommendations/settings?after=<?= (int)end($hidden)['id'] ?>">Next page</a><?php endif; ?>
        </nav>
        <p role="status" class="vibe-status" data-vibe-status></p>
    </main>
</div><?php require __DIR__ . '/../partials/player_bar.php'; ?></body></html>
