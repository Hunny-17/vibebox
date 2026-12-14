<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'users'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-edit-page">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="admin-page-header">
            <h1>Edit User: <?= htmlspecialchars($user['username']) ?></h1>
            <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-primary btn-sm">← Back</a>
        </div>

        <div class="admin-form-panel">
                <form method="POST" action="<?= BASE_URL ?>/admin/users/edit">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                        <small class="text-muted">Username cannot be changed.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control"
                               value="<?= htmlspecialchars($user['email']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">New Password</label>
                        <input type="password" name="password" id="password" class="form-control"
                               minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>" placeholder="Leave blank to keep current">
                        <small class="text-muted">Min <?= MIN_PASSWORD_LENGTH ?> characters. User will be logged out.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= htmlspecialchars($user['role']) ?></span>
                        <small class="text-muted d-block">Use "Toggle Role" on users page to change.</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
