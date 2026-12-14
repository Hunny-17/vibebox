<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'listening'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content listen-page" data-listening-zone="<?= htmlspecialchars($zone->getName()) ?>">
        <header class="listen-heading"><h1 class="signature-heading"><?= signatureIcon('listening-insights') ?>Listening Insights</h1><?php require __DIR__ . '/navigation.php'; ?></header>
        <nav class="listen-filters" aria-label="Date range">
            <?php foreach ($ranges as $value => $label): ?>
                <a href="<?= BASE_URL ?>/listening?range=<?= $value ?>"<?= (string) $value === $range ? ' aria-current="true"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <?php $summary = $stats['summary']; $plays = (int) $summary['plays']; ?>
        <dl class="listen-metrics">
            <div><dt>Qualified listens</dt><dd data-metric="plays"><?= number_format($plays) ?></dd></div>
            <div><dt>Unique tracks</dt><dd data-metric="tracks"><?= number_format((int) $summary['tracks']) ?></dd></div>
            <div><dt>Unique artists</dt><dd data-metric="artists"><?= number_format((int) $summary['artists']) ?></dd></div>
            <div><dt>Unique albums</dt><dd data-metric="albums"><?= number_format((int) $summary['albums']) ?></dd></div>
            <div><dt>Measured playback time</dt><dd data-metric="time"><?= $measured ? number_format($measured['wall'] / 1000, 1) . ' s' : 'Not collected' ?></dd></div>
        </dl>
        <?php if ($resumable): ?>
            <section class="listen-band"><h2>Continue Listening</h2>
                <ul class="listen-resume">
                    <?php foreach ($resumable as $track): ?>
                        <li>
                            <button type="button" class="history-clear-btn" data-resume-play data-song-id="<?= (int) $track['id'] ?>"
                                data-src="<?= htmlspecialchars(UPLOAD_URL . $track['file_path']) ?>"
                                data-title="<?= htmlspecialchars($track['title']) ?>" data-artist="<?= htmlspecialchars($track['artist']) ?>"
                                data-cover="<?= $track['cover_path'] ? htmlspecialchars(COVER_URL . $track['cover_path']) : '' ?>"
                                data-position="<?= (int) $track['position_ms'] ?>" data-duration="<?= (int) $track['duration_ms'] ?>">
                                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m8 5 12 7-12 7Z"/></svg>
                                <span><?= htmlspecialchars($track['title']) ?> · <?= Validator::duration((int) ($track['position_ms'] / 1000)) ?></span>
                            </button>
                            <form method="post" action="<?= BASE_URL ?>/listening/privacy">
                                <input type="hidden" name="_token" value="<?= htmlspecialchars($_csrf_token) ?>">
                                <input type="hidden" name="song" value="<?= (int) $track['id'] ?>">
                                <button type="submit" class="history-clear-btn" name="action" value="resume-one" aria-label="Remove resume position"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php if ($measured): ?>
            <section class="listen-band" data-playback-summary><h2>Measured Playback</h2>
                <p class="listen-muted">From <?= (new DateTimeImmutable('@' . intdiv($measured['first'], 1000)))->setTimezone($zone)->format('d M Y') ?> in this period. Earlier playback time is unknown.</p>
                <dl class="listen-dna">
                    <div><dt>Completion rate</dt><dd><?= $measured['final'] ? round(100 * $measured['completed'] / $measured['final']) . '%' : 'Not enough data' ?></dd></div>
                    <div><dt>Skip rate</dt><dd><?= $measured['final'] ? round(100 * $measured['skipped'] / $measured['final']) . '%' : 'Not enough data' ?></dd></div>
                    <div><dt>Playback sources</dt><dd><?php foreach ($measured['sources'] as $source => $count): ?><span class="listen-source"><?= htmlspecialchars(ucfirst($source)) ?>: <?= $count ?></span><?php endforeach; ?></dd></div>
                </dl>
                <p class="listen-muted">Rates use sessions with a known completion or skip and positive measured playback. Time merges overlapping playback across tabs and decks; it does not measure what you heard.</p>
            </section>
        <?php endif; ?>
        <?php if (!$plays): ?>
            <section class="listen-band"><h2>No listens in this period</h2><a href="<?= BASE_URL ?>/songs">Browse songs</a></section>
        <?php else: ?>
            <section class="listen-band">
                <header class="listen-section-title"><h2>Listening Activity</h2><span><?= $range === 'all' ? 'Up to 90 recent months' : ($bucket === 'month' ? 'Monthly' : 'Daily') ?> · <?= htmlspecialchars($zone->getName()) ?></span></header>
                <?php
                    $recorded = array_column($stats['activity'], 'plays', 'bucket');
                    $step = $bucket === 'month' ? '+1 month' : '+1 day';
                    $format = $bucket === 'month' ? 'Y-m' : 'Y-m-d';
                    $cursor = $start ?? ($recorded ? new DateTimeImmutable(array_key_first($recorded) . '-01', $zone) : $end);
                    $activity = [];
                    while ($cursor < $end && count($activity) < 90) {
                        $key = $cursor->format($format);
                        $activity[$key] = (int) ($recorded[$key] ?? 0);
                        $cursor = $cursor->modify($step);
                    }
                    if ($cursor < $end) {
                        $activity = [];
                        $cursor = $end->modify('first day of this month')->modify('-89 months');
                        while ($cursor < $end) {
                            $key = $cursor->format('Y-m');
                            $activity[$key] = (int) ($recorded[$key] ?? 0);
                            $cursor = $cursor->modify('+1 month');
                        }
                    }
                    $max = max(1, ...array_values($activity));
                ?>
                <div class="listen-activity" aria-hidden="true">
                    <?php foreach ($activity as $date => $count): ?>
                        <span title="<?= $date . ': ' . $count ?>" style="--bar:<?= round($count * 100 / $max) ?>%"></span>
                    <?php endforeach; ?>
                </div>
                <?php if ($activity): ?><div class="listen-section-title listen-muted"><span><?= array_key_first($activity) ?></span><span><?= array_key_last($activity) ?></span></div><?php endif; ?>
                <details><summary>Activity values</summary><ul class="listen-values">
                    <?php foreach ($activity as $date => $count): ?><li><time><?= $date ?></time> <?= number_format($count) ?></li><?php endforeach; ?>
                </ul></details>
            </section>
            <section class="listen-band">
                <header class="listen-section-title"><h2>Listening Heatmap</h2><span>Local time</span></header>
                <?php
                    $byHour = array_fill(0, 7, array_fill(0, 24, 0));
                    foreach ($stats['heatmap'] as $cell) $byHour[(int) $cell['weekday']][(int) $cell['hour']] = (int) $cell['plays'];
                    $maximum = max(1, ...array_merge(...$byHour));
                ?>
                <table class="listen-heatmap">
                    <thead><tr><td></td><?php for ($hour = 0; $hour < 24; $hour++): ?><th scope="col"><span class="<?= $hour % 6 === 0 ? '' : 'visually-hidden' ?>"><?= sprintf('%02d', $hour) ?></span></th><?php endfor; ?></tr></thead>
                    <tbody>
                        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day => $label): ?>
                            <tr><th scope="row"><?= $label ?></th><?php foreach ($byHour[$day] as $hour => $count): ?>
                                <td data-heat="<?= $day . '-' . $hour ?>" data-count="<?= $count ?>" title="<?= $label . ' ' . sprintf('%02d:00', $hour) . ' · ' . $count ?>" data-level="<?= (int) ceil($count * 4 / $maximum) ?>"><span class="visually-hidden"><?= $count ?></span></td>
                            <?php endforeach; ?></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <section class="listen-band listen-rankings" aria-label="Top listening">
                <?php foreach (['tracks' => 'Top Tracks', 'artists' => 'Top Artists', 'albums' => 'Top Albums'] as $key => $label): ?>
                    <div data-ranking="<?= $key ?>"><h2><?= $label ?></h2><?php $ranking = $stats[$key]; require __DIR__ . '/ranking.php'; ?></div>
                <?php endforeach; ?>
            </section>
            <section class="listen-band">
                <h2>Music DNA</h2>
                <div class="listen-rankings">
                    <div><h3>Genres with recorded listens</h3><?php $ranking = $stats['genres']; require __DIR__ . '/ranking.php'; ?>
                        <p class="listen-muted"><?= number_format((int) $summary['genre_plays']) ?> of <?= number_format($plays) ?> listens have genre metadata.</p>
                    </div>
                    <dl class="listen-dna">
                        <div><dt>First heard in this period</dt><dd data-metric="discovered"><?= number_format($stats['discovered']) ?> of <?= number_format((int) $summary['tracks']) ?> tracks</dd></div>
                        <div><dt>Most active hour</dt><dd><?= $stats['peakHour'] === null ? 'Unavailable' : sprintf('%02d:00', $stats['peakHour']) ?></dd></div>
                        <div><dt>Most replayed</dt><dd><?= ($stats['tracks'][0]['plays'] ?? 0) > 1 ? htmlspecialchars($stats['tracks'][0]['label']) : 'No repeat listens' ?></dd></div>
                    </dl>
                </div>
            </section>
        <?php endif; ?>
        <details class="listen-definitions">
            <summary>How these numbers are counted</summary>
            <p>One qualified listen is one accepted history entry. Duplicate plays may be suppressed. Artists use catalog names, and albums and genres count only where metadata exists.</p>
            <p>Discovery means a track's first listen in your retained history. Dates and hours use the time the listen qualified, not playback start. Playback time and resume position require opt-in; past qualified listens do not include them.</p>
        </details>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body></html>
