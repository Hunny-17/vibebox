<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'users'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Edit User: <?= htmlspecialchars($user['username']) ?></h1>
            <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-primary btn-sm">← Back</a>
        </div>

        <div class="card" style="max-width:500px">
            <div class="card-body">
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
                               placeholder="Leave blank to keep current">
                        <small class="text-muted">Min 6 characters. User will be logged out on next request.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= htmlspecialchars($user['role']) ?></span>
                        <small class="text-muted d-block">Use "Toggle Role" on users page to change.</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
