<nav class="listen-tabs" aria-label="Listening">
    <?php foreach (['history' => ['/history', 'History'], 'insights' => ['/listening', 'Insights'],
        'wrapped' => ['/listening/wrapped', 'Wrapped'], 'privacy' => ['/listening/privacy', 'Privacy']] as $key => [$path, $label]): ?>
        <a href="<?= BASE_URL . $path ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
