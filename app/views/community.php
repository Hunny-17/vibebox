<?php require __DIR__.'/partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active='community'; require __DIR__.'/partials/sidebar.php'; ?>
    <main class="main-content">
    <?php if ($ready): ?>
        <div class="vb-social" data-tone="B" data-glow="R1" data-account="<?= (int)$_SESSION['user_id'] ?>">
            <nav aria-label="Community" class="social-nav">
            <?php foreach (['feed'=>'Community','discover'=>'Discover people','match'=>'Taste Match','mine'=>'My profile',
                'saved'=>'Saved shares','notifications'=>'Notifications','privacy'=>'Privacy center'] as $page=>$label): ?>
                <a href="<?= BASE_URL ?>/community?view=<?= $page ?>"><?= $label ?></a>
            <?php endforeach; ?>
            </nav>
            <div data-content>Loading…</div>
            <dialog aria-labelledby="social-title"></dialog>
            <template><?php foreach (['hidden-gems','discovery','listening-insights','favorites','made-for-you','top-tracks'] as $icon) echo signatureIcon($icon); ?></template>
        </div>
    <?php else: ?><h1>Community</h1><p>Social listening is not enabled on this installation.</p><?php endif; ?>
    </main>
</div>
<?php require __DIR__.'/partials/player_bar.php'; ?>
</body></html>
