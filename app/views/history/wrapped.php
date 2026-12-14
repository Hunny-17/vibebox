<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'listening'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content listen-page" data-listening-zone="<?= htmlspecialchars($zone->getName()) ?>">
        <header class="listen-heading"><h1>Vibebox Wrapped</h1><?php require __DIR__ . '/navigation.php'; ?></header>
        <div class="listen-wrap-controls">
            <form action="<?= BASE_URL ?>/listening/wrapped" method="get" class="listen-period-form">
                <input type="hidden" name="mode" value="month">
                <label>Month <input type="month" name="month" required value="<?= $mode === 'month' ? $period : $now->format('Y-m') ?>" max="<?= $now->format('Y-m') ?>"></label>
                <button type="submit">View month</button>
            </form>
            <form action="<?= BASE_URL ?>/listening/wrapped" method="get" class="listen-period-form">
                <input type="hidden" name="mode" value="year">
                <label>Year <input type="number" name="year" required min="1971" max="<?= $now->format('Y') ?>" value="<?= $mode === 'year' ? $period : $now->format('Y') ?>"></label>
                <button type="submit">View year</button>
            </form>
        </div>
        <?php $plays = (int) $stats['summary']['plays']; ?>
        <div class="listen-story" data-listen-story>
            <section class="listen-slide" data-story-slide>
                <p><?= $mode === 'year' ? $start->format('Y') : $start->format('F Y') ?> · Private recap</p>
                <?php if ($plays || $measured): ?>
                    <h2><?= number_format($plays) ?></h2><p>Qualified listens</p>
                    <small><?= $measured ? 'Measured playback in this period: ' . number_format($measured['wall'] / 1000, 1) . ' s. Older playback is unknown.' : 'Total listening time was not collected.' ?></small>
                <?php else: ?>
                    <h2>No listens yet</h2><p>No qualified listens were recorded in this period.</p>
                <?php endif; ?>
            </section>
            <?php if ($plays): ?>
                <?php foreach (['tracks' => 'Top Tracks', 'artists' => 'Top Artists'] as $key => $label): ?>
                    <section class="listen-slide" data-story-slide><h2><?= $label ?></h2><?php $ranking = $stats[$key]; require __DIR__ . '/ranking.php'; ?></section>
                <?php endforeach; ?>
                <section class="listen-slide" data-story-slide>
                    <h2>On repeat</h2>
                    <dl class="listen-dna">
                        <div><dt>Most replayed</dt><dd><?= ($stats['tracks'][0]['plays'] ?? 0) > 1 ? htmlspecialchars($stats['tracks'][0]['label']) : 'No repeat listens' ?></dd></div>
                        <div><dt>Top recorded genre</dt><dd><?= htmlspecialchars($stats['genres'][0]['label'] ?? 'No genre metadata') ?></dd></div>
                        <div><dt>Busiest day</dt><dd><?= $stats['peakDay'] ? $stats['peakDay']['day'] . ' · ' . number_format($stats['peakDay']['plays']) . ' listens' : 'Unavailable' ?></dd></div>
                    </dl>
                </section>
                <nav class="listen-story-nav" aria-label="Wrapped slides" hidden>
                    <button type="button" data-story-step="-1" aria-label="Previous slide"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
                    <span data-story-count aria-live="polite"></span>
                    <button type="button" data-story-step="1" aria-label="Next slide"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                </nav>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body></html>
