<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'profile'; require __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="content-heading">
            <h1>Profile</h1>
        </div>

        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="profile-grid">
            <div class="card profile-info-card">
                <div class="profile-avatar"><?= strtoupper(($user['username'] ?? 'U')[0]) ?></div>
                <h2><?= htmlspecialchars($user['username'] ?? '') ?></h2>
                <div class="profile-email"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                <div><span class="badge bg-secondary"><?= htmlspecialchars($user['role'] ?? 'user') ?></span></div>
                <div class="profile-joined">Joined <?= htmlspecialchars($user['created_at'] ?? '') ?></div>
            </div>

            <div>
                <div class="card profile-form-card mb-4">
                    <div class="card-body">
                        <h2>Change Username</h2>
                        <form method="POST" action="<?= BASE_URL ?>/profile/username" data-validate>
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-control"
                                   value="<?= htmlspecialchars($user['username'] ?? '') ?>" required minlength="2"
                                   data-validate-msg="user-err">
                            <div id="user-err" class="field-error"></div>
                            <button type="submit" class="btn btn-primary mt-3">Update</button>
                        </form>
                    </div>
                </div>

                <div class="card profile-form-card">
                    <div class="card-body p-0">
                        <div class="accordion" id="passwordAccordion" style="--bs-accordion-bg:transparent;--bs-accordion-border-color:var(--border);--bs-accordion-btn-color:var(--text);--bs-accordion-active-color:var(--text);--bs-accordion-btn-bg:transparent;--bs-accordion-active-bg:transparent">
                            <div class="accordion-item" style="background:transparent;border:none">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#passwordCollapse" style="font-size:1rem;font-weight:600;padding:1rem 1.25rem">
                                        Change Password
                                    </button>
                                </h2>
                                <div id="passwordCollapse" class="accordion-collapse collapse" data-bs-parent="#passwordAccordion">
                                    <div class="accordion-body" style="padding:0 1.25rem 1.25rem">
                                        <form method="POST" action="<?= BASE_URL ?>/profile/password" data-validate>
                                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                            <label for="current_password" class="form-label">Current Password</label>
                                            <input type="password" id="current_password" name="current_password" class="form-control" required
                                                   data-validate-msg="cur-err">
                                            <div id="cur-err" class="field-error"></div>

                                            <label for="new_password" class="form-label mt-3">New Password</label>
                                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6"
                                                   data-validate-msg="new-err">
                                            <div id="new-err" class="field-error"></div>

                                            <label for="confirm_password" class="form-label mt-3">Confirm New Password</label>
                                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6"
                                                   data-validate-msg="confirm-err">
                                            <div id="confirm-err" class="field-error"></div>

                                            <button type="submit" class="btn btn-primary mt-4">Change Password</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card profile-form-card mt-4" style="border-color:rgba(248,113,113,0.3)">
                    <div class="card-body">
                        <h2 style="color:#f87171">Danger Zone</h2>
                        <p style="color:var(--text-muted);font-size:0.875rem">Permanently delete your account and all data.</p>
                        <form method="POST" action="<?= BASE_URL ?>/profile/delete"
                              onsubmit="event.preventDefault();confirmModal('Are you sure? This cannot be undone.',function(){this.submit()}.bind(this))">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <div class="mb-3">
                                <label for="del_password" class="form-label">Enter your password to confirm</label>
                                <input type="password" name="password" id="del_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-danger">Delete Account</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($uploadedSongs)): ?>
            <div class="card mt-4">
                <div class="card-body">
                    <h2>My Uploads (<?= count($uploadedSongs) ?>)</h2>
                    <div class="song-list mt-3">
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
                                <span class="s-col-art">
                                    <span class="song-art" style="<?= $artStyle ?>"><?= !$hasCover ? htmlspecialchars($initials) : '' ?></span>
                                </span>
                                <div class="s-col-title">
                                    <span class="song-title"><?= htmlspecialchars($song['title']) ?></span>
                                <span class="song-artist"><?= htmlspecialchars($song['artist']) ?> · ♪ <?= (int) ($song['play_count'] ?? 0) ?></span>
                            </div>
                            <span class="s-col-dur"><?= !empty($song['duration']) ? gmdate('i:s', (int) $song['duration']) : '--:--' ?></span>
                            <span class="s-col-play">
                                    <button class="play-btn" data-src="<?= UPLOAD_URL . htmlspecialchars($song['file_path']) ?>" title="Play" data-cover="<?= $coverUrl ?>">▶</button>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
