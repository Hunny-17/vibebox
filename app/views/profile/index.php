<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">Vibebox</div>

        <nav class="sidebar-nav">
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/songs" class="sidebar-link">Songs</a>
            <a href="<?= BASE_URL ?>/favorites" class="sidebar-link">♡ Favorites</a>
            <a href="<?= BASE_URL ?>/playlists" class="sidebar-link">Playlists</a>
            <a href="<?= BASE_URL ?>/history" class="sidebar-link">History</a>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin" class="sidebar-link">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile" class="sidebar-link active">👤 Profile</a>
            <button id="theme-toggle" class="theme-toggle">Mode</button>
        </nav>

        <div class="sidebar-user">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($username ?? 'U')[0]) ?></a>
            <div class="sidebar-user-info">
                <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($username ?? '') ?>"><?= htmlspecialchars($username ?? '') ?></a>
                <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
                <a href="<?= BASE_URL ?>/logout" class="sidebar-logout">Log out</a>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <div class="content-heading">
            <h1>Profile</h1>
        </div>

        <div id="toast-container">
            <?php if (!empty($success)): ?>
                <div class="toast-msg toast-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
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
                    <div class="card-body">
                        <h2>Change Password</h2>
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

                <div class="card profile-form-card mt-4" style="border-color:rgba(248,113,113,0.3)">
                    <div class="card-body">
                        <h2 style="color:#f87171">Danger Zone</h2>
                        <p style="color:var(--text-muted);font-size:0.875rem">Permanently delete your account and all data.</p>
                        <form method="POST" action="<?= BASE_URL ?>/profile/delete"
                              onsubmit="return confirm('Are you sure? This cannot be undone.')">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <button type="submit" class="btn btn-danger">Delete Account</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
