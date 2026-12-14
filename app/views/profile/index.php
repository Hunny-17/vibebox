<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'profile'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content profile-page">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <header class="profile-page-heading">
            <div>
                <h1>Your profile</h1>
                <a class="profile-heading-link" href="<?= BASE_URL ?>/profile/appearance">Appearance · Icon Studio</a>
                <p>Shape how you appear on Vibebox and keep your account secure.</p>
            </div>
            <a class="profile-heading-link" href="<?= BASE_URL ?>/history">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                View listening history
            </a>
        </header>

        <section class="profile-identity-panel" aria-labelledby="profile-identity-name">
            <div class="profile-avatar-wrap">
                <div class="profile-avatar" style="<?= !empty($user['avatar']) ? 'background-image:url(' . BASE_URL . '/public/uploads/avatars/' . htmlspecialchars($user['avatar']) . ');background-size:cover;background-position:center' : '' ?>">
                    <?= empty($user['avatar']) ? htmlspecialchars(strtoupper(($user['username'] ?? 'U')[0])) : '' ?>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/profile/avatar" enctype="multipart/form-data" data-soft-submit>
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <label class="profile-avatar-action" title="<?= !empty($user['avatar']) ? 'Change avatar' : 'Add avatar' ?>">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 4 16 7h3a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h3l1.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                        <span class="visually-hidden"><?= !empty($user['avatar']) ? 'Change avatar' : 'Add avatar' ?></span>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" onchange="this.form.requestSubmit()">
                    </label>
                </form>
            </div>

            <div class="profile-identity-copy">
                <span class="profile-role"><?= htmlspecialchars($user['role'] ?? 'user') ?></span>
                <h2 id="profile-identity-name"><?= htmlspecialchars($user['username'] ?? '') ?></h2>
                <p class="profile-email"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                <div class="profile-meta" aria-label="Account details">
                    <span>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="2"/></svg>
                        Joined <?= htmlspecialchars($user['created_at'] ?? '') ?>
                    </span>
                    <span>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Session started <?= !empty($_SESSION['_session_started']) ? date('Y-m-d H:i', (int) $_SESSION['_session_started']) : 'recently' ?>
                    </span>
                </div>
            </div>
        </section>

        <section class="profile-listening" aria-labelledby="listening-heading">
            <div class="profile-section-heading">
                <div>
                    <h2 id="listening-heading">Your listening</h2>
                    <p>A quick look at the music you keep coming back to.</p>
                </div>
            </div>

            <div class="profile-stats-grid">
                <div class="profile-stat"><strong><?= number_format($totalListens ?? 0) ?></strong><span>Plays</span></div>
                <a class="profile-stat" href="<?= BASE_URL ?>/listening"><strong>Insights</strong><span>Listening statistics</span></a>
                <div class="profile-stat"><strong><?= number_format($favCount ?? 0) ?></strong><span>Favorites</span></div>
                <div class="profile-stat"><strong><?= number_format($playlistCount ?? 0) ?></strong><span>Playlists</span></div>
            </div>

            <?php if (!empty($topArtists)): ?>
                <div class="profile-top-artists">
                    <h3>Top artists</h3>
                    <div class="profile-artist-list">
                        <?php foreach ($topArtists as $i => $artist): ?>
                            <div class="profile-artist-item">
                                <span class="profile-artist-rank"><?= $i + 1 ?></span>
                                <span class="profile-artist-name"><?= htmlspecialchars($artist['artist']) ?></span>
                                <span class="profile-artist-plays"><?= number_format((int) $artist['plays']) ?> plays</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <div class="profile-settings-layout">
            <section class="profile-settings-main" aria-labelledby="account-settings-heading">
                <div class="profile-section-heading">
                    <div>
                        <h2 id="account-settings-heading">Account settings</h2>
                        <p>Update the details used to identify and access your account.</p>
                    </div>
                </div>

                <article class="profile-panel">
                    <div class="profile-panel-heading">
                        <div>
                            <h3>Display name</h3>
                            <p>This is the name other listeners see across Vibebox.</p>
                        </div>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/profile/username" data-validate data-soft-submit>
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control"
                               value="<?= htmlspecialchars($user['username'] ?? '') ?>" required minlength="2"
                               autocomplete="username" data-validate-msg="user-err">
                        <div id="user-err" class="field-error"></div>
                        <div class="profile-form-actions">
                            <button type="submit" class="btn btn-primary">Save display name</button>
                        </div>
                    </form>
                </article>

                <article class="profile-panel profile-password-panel">
                    <div class="accordion" id="passwordAccordion">
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#passwordCollapse" aria-expanded="false" aria-controls="passwordCollapse">
                                    <span>
                                        <strong>Change password</strong>
                                        <small>Last changed <?= !empty($user['password_changed_at']) ? htmlspecialchars($user['password_changed_at']) : 'never' ?></small>
                                    </span>
                                </button>
                            </h3>
                            <div id="passwordCollapse" class="accordion-collapse collapse" data-bs-parent="#passwordAccordion">
                                <div class="accordion-body">
                                    <form method="POST" action="<?= BASE_URL ?>/profile/password" data-validate>
                                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                        <label for="current_password" class="form-label">Current password</label>
                                        <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password" data-validate-msg="cur-err">
                                        <div id="cur-err" class="field-error"></div>

                                        <label for="new_password" class="form-label mt-3">New password</label>
                                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>" autocomplete="new-password" data-validate-msg="new-err">
                                        <div id="new-err" class="field-error"></div>

                                        <label for="confirm_password" class="form-label mt-3">Confirm new password</label>
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>" autocomplete="new-password" data-validate-msg="confirm-err">
                                        <div id="confirm-err" class="field-error"></div>

                                        <div class="profile-form-actions">
                                            <button type="submit" class="btn btn-primary">Update password</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </section>

            <aside class="profile-security" aria-labelledby="security-heading">
                <div class="profile-section-heading">
                    <div>
                        <h2 id="security-heading">Security</h2>
                        <p>Review access and sensitive account actions.</p>
                    </div>
                </div>

                <article class="profile-panel">
                    <div class="profile-panel-heading profile-panel-heading-icon">
                        <span class="profile-panel-icon">
                            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 22h8M12 18v4"/></svg>
                        </span>
                        <div>
                            <h3>Active sessions</h3>
                            <p>Sign out this account on every browser and device, including this one.</p>
                        </div>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/profile/logout-all">
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <label for="session_password" class="form-label">Confirm your password</label>
                        <input type="password" id="session_password" name="password" class="form-control" required autocomplete="current-password">
                        <div class="profile-form-actions">
                            <button type="submit" class="btn btn-outline-danger">Sign out everywhere</button>
                        </div>
                    </form>
                </article>

                <article class="profile-panel profile-danger-panel">
                    <div class="profile-panel-heading profile-panel-heading-icon">
                        <span class="profile-panel-icon">
                            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6M10 11v5M14 11v5"/></svg>
                        </span>
                        <div>
                            <h3>Delete account</h3>
                            <p>Permanently remove your account and all associated data.</p>
                        </div>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/profile/delete"
                          onsubmit="event.preventDefault();confirmModal('Are you sure? This cannot be undone.',function(){this.submit()}.bind(this))">
                        <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                        <label for="del_password" class="form-label">Enter your password to confirm</label>
                        <input type="password" name="password" id="del_password" class="form-control" required autocomplete="current-password">
                        <div class="profile-form-actions">
                            <button type="submit" class="btn btn-danger">Delete account</button>
                        </div>
                    </form>
                </article>
            </aside>
        </div>

        <?php if (!empty($uploadedSongs)): ?>
            <section class="profile-uploads" aria-labelledby="uploads-heading">
                <div class="profile-section-heading">
                    <div>
                        <h2 id="uploads-heading">Your uploads</h2>
                        <p><?= count($uploadedSongs) ?> <?= count($uploadedSongs) === 1 ? 'track' : 'tracks' ?> shared on Vibebox.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/songs/upload" class="btn btn-outline-primary">Upload a track</a>
                </div>
                <div class="song-list profile-upload-song-list">
                    <div class="song-list-header">
                        <span class="s-col-art"></span>
                        <span class="s-col-title">title</span>
                        <span class="s-col-dur">duration</span>
                        <span class="s-col-play"></span>
                    </div>
                    <?php foreach ($uploadedSongs as $song): ?>
                        <?php
                        $hash = crc32($song['title'] . $song['artist']);
                        $hue = abs($hash) % 360;
                        $initials = strtoupper(mb_substr($song['title'], 0, 1, 'UTF-8') . mb_substr($song['artist'], 0, 1, 'UTF-8'));
                        $hasCover = !empty($song['cover_path']);
                        $coverUrl = $hasCover ? COVER_URL . htmlspecialchars($song['cover_path']) : '';
                        $artStyle = $hasCover ? 'background-image:url(' . $coverUrl . ');background-size:cover;background-position:center' : "background:hsl({$hue},55%,40%)";
                        ?>
                        <div class="song-row" data-song-id="<?= (int) $song['id'] ?>">
                            <span class="s-col-art"><span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span></span>
                            <div class="s-col-title">
                                <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                                <span class="song-artist"><?= htmlspecialchars($song['artist']) ?> <span aria-hidden="true">&middot;</span> <?= (int) ($song['play_count'] ?? 0) ?> plays</span>
                            </div>
                            <span class="s-col-dur"><?= !empty($song['duration']) ? Validator::duration((int) $song['duration']) : '--:--' ?></span>
                            <span class="s-col-play">
                                <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
