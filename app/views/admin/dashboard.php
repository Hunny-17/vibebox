<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'dashboard'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-dashboard">
        <div id="toast-container" aria-live="polite">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <header class="admin-page-header">
            <div>
                <h1 class="admin-page-title">Admin dashboard</h1>
                <p>Monitor the library, members, and system operations.</p>
            </div>
            <div class="admin-header-actions">
                <span class="admin-system-state <?= $maintenance ? 'is-warning' : 'is-healthy' ?>">
                    <span aria-hidden="true"></span><?= $maintenance ? 'Maintenance active' : 'System online' ?>
                </span>
                <a href="<?= BASE_URL ?>/songs/upload" class="btn btn-primary">Upload songs</a>
            </div>
        </header>

        <section class="admin-attention" aria-labelledby="attention-title">
            <div class="admin-section-heading">
                <div>
                    <h2 id="attention-title">Needs attention</h2>
                    <p>Items that may require an administrator.</p>
                </div>
            </div>
            <div class="admin-attention-list">
                <a href="<?= BASE_URL ?>/admin/songs?status=missing_info" class="admin-attention-item <?= $songsNeedAttention > 0 ? 'has-warning' : '' ?>">
                    <span class="admin-attention-icon" aria-hidden="true">!</span>
                    <span><strong><?= (int) $songsNeedAttention ?> songs</strong><small>Missing album, cover, or core metadata</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/users" class="admin-attention-item <?= $bannedUsers > 0 ? 'has-warning' : '' ?>">
                    <span class="admin-attention-icon" aria-hidden="true">!</span>
                    <span><strong><?= (int) $bannedUsers ?> suspended users</strong><small>Review account access and status</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/logs" class="admin-attention-item <?= $logCount > 0 ? 'has-warning' : '' ?>">
                    <span class="admin-attention-icon" aria-hidden="true">!</span>
                    <span><strong><?= (int) $logCount ?> log files</strong><small>Inspect recent application events</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </section>

        <section class="admin-metrics" aria-label="Library overview">
            <?php
            $metrics = [
                ['value' => $totalUsers, 'label' => 'Users'],
                ['value' => $totalSongs, 'label' => 'Songs'],
                ['value' => $totalAlbums, 'label' => 'Albums'],
                ['value' => $totalPlaylists, 'label' => 'Playlists'],
                ['value' => $totalListens, 'label' => 'Listens'],
            ];
            foreach ($metrics as $metric):
            ?>
                <div class="admin-metric">
                    <strong><?= number_format((int) $metric['value']) ?></strong>
                    <span><?= htmlspecialchars($metric['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </section>

        <?php
        $pulseMax = max(1, ...array_map(static fn ($day) => (int) $day['listens'], $listeningPulse));
        $trendClass = $listenDeltaPercent > 0 ? 'is-up' : ($listenDeltaPercent < 0 ? 'is-down' : 'is-flat');
        $trendLabel = $listenDeltaPercent > 0
            ? '+' . $listenDeltaPercent . '% vs previous week'
            : ($listenDeltaPercent < 0 ? $listenDeltaPercent . '% vs previous week' : 'No change from previous week');
        ?>
        <section class="admin-listening-pulse" aria-labelledby="listening-pulse-title">
            <div class="admin-pulse-chart-panel">
                <div class="admin-section-heading">
                    <div><h2 id="listening-pulse-title">Listening pulse</h2><p>Daily activity over the last seven days.</p></div>
                    <span class="admin-trend <?= $trendClass ?>"><?= htmlspecialchars($trendLabel) ?></span>
                </div>
                <div class="admin-pulse-summary"><strong><?= number_format((int) $currentWeekListens) ?></strong><span>listens this week</span></div>
                <div class="admin-pulse-bars" role="img" aria-label="Daily listening activity for the last seven days">
                    <?php foreach ($listeningPulse as $day): ?>
                        <?php $barHeight = max(5, (int) round(((int) $day['listens'] / $pulseMax) * 100)); ?>
                        <div class="admin-pulse-day" title="<?= htmlspecialchars($day['date']) ?>: <?= (int) $day['listens'] ?> listens">
                            <div class="admin-pulse-bar"><span style="--pulse-height: <?= $barHeight ?>%"></span></div>
                            <strong><?= (int) $day['listens'] ?></strong>
                            <small><?= htmlspecialchars($day['label']) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="admin-trending-panel">
                <div class="admin-section-heading"><div><h2>Trending now</h2><p>Most active song this week.</p></div></div>
                <?php if (!empty($trendingSong)): ?>
                    <?php
                    $trendingHasCover = !empty($trendingSong['cover_path']);
                    $trendingInitials = strtoupper(mb_substr($trendingSong['title'], 0, 1, 'UTF-8') . mb_substr($trendingSong['artist'], 0, 1, 'UTF-8'));
                    $trendingStyle = $trendingHasCover ? 'background-image:url(' . COVER_URL . htmlspecialchars($trendingSong['cover_path']) . ')' : '';
                    ?>
                    <div class="admin-trending-song">
                        <span class="admin-trending-cover <?= $trendingHasCover ? 'has-cover' : '' ?>" style="<?= $trendingStyle ?>"><?= !$trendingHasCover ? htmlspecialchars($trendingInitials) : '' ?></span>
                        <div class="admin-trending-copy">
                            <strong><?= htmlspecialchars($trendingSong['title']) ?></strong>
                            <span><?= htmlspecialchars($trendingSong['artist']) ?></span>
                            <small><?= (int) $trendingSong['weekly_listens'] ?> weekly listens &middot; <?= (int) $trendingSong['play_count'] ?> total plays</small>
                        </div>
                        <a href="<?= BASE_URL ?>/admin/songs/edit?id=<?= (int) $trendingSong['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
                    </div>
                <?php else: ?>
                    <div class="admin-empty-state">Listening activity will appear after members start playing songs.</div>
                <?php endif; ?>
            </div>
        </section>

        <section class="admin-quick-actions" aria-labelledby="quick-actions-title">
            <div class="admin-section-heading">
                <div><h2 id="quick-actions-title">Quick actions</h2><p>Common catalog and account tasks.</p></div>
            </div>
            <div class="admin-action-list">
                <a href="<?= BASE_URL ?>/songs/upload" class="admin-action-link"><strong>Upload songs</strong><span>Add one song or prepare a batch</span></a>
                <a href="<?= BASE_URL ?>/admin/albums/create" class="admin-action-link"><strong>Create album</strong><span>Prepare artwork and album metadata</span></a>
                <a href="<?= BASE_URL ?>/admin/songs" class="admin-action-link"><strong>Manage catalog</strong><span>Edit songs and resolve missing metadata</span></a>
                <a href="<?= BASE_URL ?>/admin/users" class="admin-action-link"><strong>Review users</strong><span>Inspect roles and account status</span></a>
            </div>
        </section>

        <div class="admin-dashboard-grid">
            <section class="admin-dashboard-section" aria-labelledby="recent-songs-title">
                <div class="admin-section-heading">
                    <div><h2 id="recent-songs-title">Recent songs</h2><p>Latest additions to the catalog.</p></div>
                    <a href="<?= BASE_URL ?>/admin/songs">View all</a>
                </div>
                <?php if (empty($recentSongs)): ?>
                    <div class="admin-empty-state">No songs have been added yet.</div>
                <?php else: ?>
                    <div class="admin-activity-list">
                        <?php foreach ($recentSongs as $song): ?>
                            <?php
                            $recentHasCover = !empty($song['cover_path']);
                            $recentInitials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                            $recentCoverStyle = $recentHasCover ? 'background-image:url(' . COVER_URL . htmlspecialchars($song['cover_path']) . ')' : '';
                            ?>
                            <div class="admin-activity-item admin-song-activity">
                                <span class="admin-activity-mark admin-activity-cover <?= $recentHasCover ? 'has-cover' : '' ?>" style="<?= $recentCoverStyle ?>"><?= !$recentHasCover ? htmlspecialchars($recentInitials) : '' ?></span>
                                <span><strong><?= htmlspecialchars($song['title']) ?></strong><small><?= htmlspecialchars($song['artist']) ?> &middot; <?= htmlspecialchars($song['uploader'] ?? 'N/A') ?></small></span>
                                <span class="admin-activity-actions"><?= !empty($song['mood']) ? '<span class="admin-status neutral">' . htmlspecialchars($song['mood']) . '</span>' : '' ?><a href="<?= BASE_URL ?>/admin/songs/edit?id=<?= (int) $song['id'] ?>" aria-label="Edit <?= htmlspecialchars($song['title']) ?>">Edit</a></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="admin-dashboard-section" aria-labelledby="recent-users-title">
                <div class="admin-section-heading">
                    <div><h2 id="recent-users-title">Recent users</h2><p>Newest Vibebox accounts.</p></div>
                    <a href="<?= BASE_URL ?>/admin/users">View all</a>
                </div>
                <?php if (empty($recentUsers)): ?>
                    <div class="admin-empty-state">No users found.</div>
                <?php else: ?>
                    <div class="admin-activity-list">
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="admin-activity-item">
                                <span class="admin-activity-mark"><?= htmlspecialchars(strtoupper(mb_substr($user['username'], 0, 1, 'UTF-8'))) ?></span>
                                <span><strong><?= htmlspecialchars($user['username']) ?></strong><small><?= htmlspecialchars($user['email']) ?></small></span>
                                <span class="admin-status <?= $user['role'] === 'admin' ? 'info' : 'neutral' ?>"><?= htmlspecialchars($user['role']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="admin-dashboard-section" aria-labelledby="weekly-title">
                <div class="admin-section-heading"><div><h2 id="weekly-title">Weekly top songs</h2><p>Listening activity over the last seven days.</p></div></div>
                <?php if (empty($weeklyTop)): ?><div class="admin-empty-state">No listening activity recorded this week.</div><?php else: ?><div class="admin-ranked-list">
                    <?php foreach ($weeklyTop as $index => $song): ?><div><span><?= $index + 1 ?></span><strong><?= htmlspecialchars($song['title']) ?></strong><small><?= htmlspecialchars($song['artist']) ?></small><b><?= (int) $song['weekly_listens'] ?></b></div><?php endforeach; ?>
                </div><?php endif; ?>
            </section>

            <section class="admin-dashboard-section" aria-labelledby="users-title">
                <div class="admin-section-heading"><div><h2 id="users-title">Active listeners</h2><p>Members with the most listening activity.</p></div></div>
                <?php if (empty($topUsers)): ?><div class="admin-empty-state">No listener activity available yet.</div><?php else: ?><div class="admin-ranked-list">
                    <?php foreach ($topUsers as $index => $user): ?><div><span><?= $index + 1 ?></span><strong><?= htmlspecialchars($user['username']) ?></strong><small>Listener</small><b><?= (int) $user['listens'] ?></b></div><?php endforeach; ?>
                </div><?php endif; ?>
            </section>
        </div>

        <section class="admin-registration-strip" aria-labelledby="registration-title">
            <div class="admin-section-heading"><div><h2 id="registration-title">Registrations</h2><p>New users by month.</p></div></div>
            <div class="admin-registration-list">
                <?php foreach (array_reverse($monthlyRegistrations) as $month): ?>
                    <div><span><?= htmlspecialchars($month['month']) ?></span><strong><?= (int) $month['count'] ?></strong></div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
