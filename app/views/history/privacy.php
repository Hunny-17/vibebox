<?php require __DIR__ . '/../partials/head.php'; ?>
<body><div class="app-layout">
    <?php $active = 'listening'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content listen-page">
        <header class="listen-heading"><h1>Listening Privacy</h1><?php require __DIR__ . '/navigation.php'; ?></header>
        <?php if (!$available): ?>
            <p>Playback data settings are not available on this server.</p>
        <?php else: ?>
            <?php foreach ($flashMessages as $message): ?><p role="status"><?= htmlspecialchars($message['message']) ?></p><?php endforeach; ?>
            <form method="post" action="<?= BASE_URL ?>/listening/privacy" class="listen-privacy">
                <input type="hidden" name="_token" value="<?= htmlspecialchars($_csrf_token) ?>">
                <input type="hidden" name="action" value="preferences">
                <label><input type="checkbox" name="history"<?= $settings['save_history'] ? ' checked' : '' ?>> Save qualified listening history</label>
                <label><input type="checkbox" name="sessions"<?= $settings['save_sessions'] ? ' checked' : '' ?>> Save playback sessions</label>
                <label><input type="checkbox" name="resume"<?= $settings['save_resume'] ? ' checked' : '' ?>> Save resume positions</label>
                <button type="submit" class="history-clear-btn">Save preferences</button>
            </form>
            <section class="listen-band">
                <h2>Delete listening data</h2>
                <?php foreach (['history' => 'Clear history and playback data', 'sessions' => 'Clear playback sessions', 'resume' => 'Clear resume positions'] as $action => $label): ?>
                    <form class="listen-delete" method="post" action="<?= BASE_URL . ($action === 'history' ? '/history/clear' : '/listening/privacy') ?>" onsubmit="return confirm('Delete these listening records?')">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($_csrf_token) ?>">
                        <button name="action" value="<?= $action ?>" class="history-clear-btn"><?= $label ?></button>
                    </form>
                <?php endforeach; ?>
                <p class="listen-muted">Playback sessions and resume positions are visible for 90 days. Turning off collection stops new data; use the delete buttons to remove existing data.</p>
            </section>
        <?php endif; ?>
    </main>
</div><?php require __DIR__ . '/../partials/player_bar.php'; ?></body></html>
