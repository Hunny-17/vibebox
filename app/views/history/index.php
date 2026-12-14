<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'history'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content listen-page" data-listening-zone="<?= htmlspecialchars($zone->getName()) ?>">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="content-heading history-heading">
            <div>
                <h1>Listening History</h1>
            </div>
                <form method="POST" action="<?= BASE_URL ?>/history/clear" onsubmit="return confirm('Clear your listening history? This cannot be undone.')">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <button type="submit" class="history-clear-btn">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                        <span>Clear history</span>
                    </button>
                </form>
        </div>
        <?php require __DIR__ . '/navigation.php'; ?>
        <form method="GET" action="<?= BASE_URL ?>/history" class="listen-period-form listen-history-filter">
            <label class="listen-search">Search <input name="q" type="search" maxlength="100" value="<?= htmlspecialchars($search) ?>" placeholder="Track or artist"></label>
            <label>From <input name="from" type="date" value="<?= $from ?>"></label>
            <label>Through <input name="to" type="date" value="<?= $to ?>"></label>
            <button type="submit">Apply</button>
            <?php if ($search !== '' || $from !== '' || $to !== '' || $filterError): ?><a href="<?= BASE_URL ?>/history">Reset</a><?php endif; ?>
        </form>
        <?php if ($filterError): ?><p role="alert">Choose a valid date range. The end date must be on or after the start date.</p><?php endif; ?>
        <?php if (empty($history)): ?>
            <div class="empty-state">
                <div class="empty-title"><?= $search !== '' || $from !== '' || $to !== '' || $filterError ? 'No matching listens' : 'No history yet' ?></div>
                <a href="<?= BASE_URL ?>/songs">Browse songs</a>
            </div>
        <?php else: ?>
            <div class="song-list history-song-list">
                <div class="song-list-header">
                    <span class="s-col-art"></span>
                    <span class="s-col-title">title</span>
                    <span class="s-col-dur">duration</span>
                    <span class="s-col-fav"></span>
                    <span class="s-col-play"></span>
                    <span class="s-col-q"></span>
                </div>
                <?php
                    $lastHistoryDay = null;
                    $today = new DateTimeImmutable('today', $zone);
                ?>
                <?php foreach ($history as $entry):
                    $present = $entry['song_id'] !== null;
                    $name = $entry['title'] ?? 'Unavailable track';
                    $artist = $entry['artist'] ?? '';
                    $when = isset($entry['listened_epoch']) ? (new DateTimeImmutable('@' . $entry['listened_epoch']))->setTimezone($zone) : null;
                    $hash = crc32($name . $artist);
                    $hue = abs($hash) % 360;
                    $sat = 55 + (abs($hash + 13) % 25);
                    $lit = 35 + (abs($hash + 7) % 20);
                    $artBg = "hsl({$hue}, {$sat}%, {$lit}%)";
                    $initials = strtoupper(mb_substr($name, 0, 1, 'UTF-8') . mb_substr($artist, 0, 1, 'UTF-8'));
                    $hasCover = !empty($entry['cover_path']);
                    $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($entry['cover_path']) : '';
                    $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:{$artBg}";
                    $listenedDay = $when?->format('Y-m-d') ?? (string) $entry['listened_at'];
                    if ($listenedDay !== $lastHistoryDay) {
                        $historyLabel = $listenedDay === $today->format('Y-m-d') ? 'Today' :
                            ($listenedDay === $today->modify('-1 day')->format('Y-m-d') ? 'Yesterday' : ($when?->format('d M Y') ?? $listenedDay));
                        $lastHistoryDay = $listenedDay;
                ?>
                    <div class="history-date-label"><?= htmlspecialchars($historyLabel) ?></div>
                <?php
                    }
                ?>
                    <div class="song-row" data-history-id="<?= (int) $entry['id'] ?>"<?= $present ? ' data-song-id="' . (int) $entry['song_id'] . '"' : '' ?>>
                        <span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                        <div class="s-col-title">
                            <span class="song-title"><?= htmlspecialchars($name) ?></span>
                            <?php if ($artist !== ''): ?><span class="song-artist"><?= htmlspecialchars($artist) ?></span><?php endif; ?>
                            <?php if ($when): ?><time class="listen-entry-time" datetime="<?= $when->format(DATE_ATOM) ?>"><?= $when->format('H:i') ?></time><?php endif; ?>
                        </div>
                        <span class="s-col-dur"><?= !empty($entry['duration']) ? Validator::duration((int) $entry['duration']) : '--:--' ?></span>
                        <span class="s-col-fav">
                            <form method="POST" action="<?= BASE_URL ?>/history/remove" onsubmit="return confirm('Remove this listen from history?')">
                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="history_id" value="<?= (int) $entry['id'] ?>">
                                <button type="submit" class="queue-add-btn" aria-label="Remove listen" title="Remove listen"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m5 5v5m4-5v5"/></svg></button>
                            </form>
                        </span>
                        <span class="s-col-play">
                            <?php if ($present): ?><button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($entry['file_path']) ?>" aria-label="Play <?= htmlspecialchars($name) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button><?php endif; ?>
                        </span>
                        <span class="s-col-q">
                            <?php if ($present): ?><button type="button" class="queue-add-btn" data-queue-add aria-label="Add to queue" title="Add to queue"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h14M4 11h14M4 16h8m5 0h5m-2.5-2.5v5"/></svg></button><?php endif; ?>
                        </span>
                        <?php if ($present): ?><button type="button" class="queue-add-btn listen-more" data-song-menu aria-haspopup="true" aria-label="More actions for <?= htmlspecialchars($name) ?>"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/></svg></button><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <nav aria-label="History pages">
                    <ul class="pagination justify-content-center">
                        <?php $historyPage = static fn ($next) => '?' . htmlspecialchars(http_build_query(array_filter(['q' => $search, 'from' => $from, 'to' => $to, 'page' => $next], static fn ($value) => $value !== ''))); ?>
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a href="<?= $historyPage($page - 1) ?>" class="page-link">Previous</a></li>
                        <?php endif; ?>
                        <?php foreach (array_unique([1, ...range(max(1, $page - 1), min($totalPages, $page + 1)), $totalPages]) as $i): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a href="<?= $historyPage($i) ?>" class="page-link"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
                            </li>
                        <?php endforeach; ?>
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item"><a href="<?= $historyPage($page + 1) ?>" class="page-link">Next</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
