<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'charts'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content">
        <h1 class="mb-4">Charts</h1>

        <div class="row g-4">
            <div class="col-md-4">
                <h2 class="mb-3">🔥 This Week</h2>
                <?php if (empty($weekly)): ?><p class="text-muted">No data yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Listens</th></tr></thead>
                        <tbody>
                            <?php $i=1; foreach ($weekly as $s): ?>
                            <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($s['title']) ?></td><td><a class="artist-link" href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($s['artist']) ?>"><?= htmlspecialchars($s['artist']) ?></a></td><td><?= (int) $s['weekly_listens'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <h2 class="mb-3">📅 This Month</h2>
                <?php if (empty($monthly)): ?><p class="text-muted">No data yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Listens</th></tr></thead>
                        <tbody>
                            <?php $i=1; foreach ($monthly as $s): ?>
                            <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($s['title']) ?></td><td><a class="artist-link" href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($s['artist']) ?>"><?= htmlspecialchars($s['artist']) ?></a></td><td><?= (int) $s['monthly_listens'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <h2 class="mb-3">🏆 All Time</h2>
                <?php if (empty($allTime)): ?><p class="text-muted">No data yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Plays</th></tr></thead>
                        <tbody>
                            <?php $i=1; foreach ($allTime as $s): ?>
                            <tr><td><?= $i++ ?></td><td><?= htmlspecialchars($s['title']) ?></td><td><a class="artist-link" href="<?= BASE_URL ?>/artists/view?name=<?= urlencode($s['artist']) ?>"><?= htmlspecialchars($s['artist']) ?></a></td><td><?= (int) $s['play_count'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
