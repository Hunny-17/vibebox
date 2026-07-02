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
        <h1 class="mb-4">Manage Users</h1>

        <form method="GET" action="<?= BASE_URL ?>/admin/users" class="mb-4">
            <div class="d-flex gap-2" style="max-width:400px">
                <input type="text" name="q" class="form-control" placeholder="Search by username or email..."
                       value="<?= htmlspecialchars($keyword ?? '') ?>">
                <button type="submit" class="btn btn-primary flex-shrink-0">Search</button>
                <?php if (!empty($keyword)): ?>
                    <a href="<?= BASE_URL ?>/admin/users" class="btn btn-secondary flex-shrink-0" style="background:#2d1f4e;border-color:#2d1f4e;color:var(--text)">Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($users)): ?>
            <div class="alert alert-danger">No users found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $isSelf = (int) $user['id'] === (int) ($_SESSION['user_id'] ?? 0); ?>
                            <tr>
                                <td><?= (int) $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                        <?= htmlspecialchars($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($user['is_banned'])): ?>
                                        <span class="badge bg-danger">Banned</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($user['created_at']) ?></td>
                                <td>
                                    <?php if (!$isSelf): ?>
                                        <div class="d-flex gap-1">
                                            <a href="<?= BASE_URL ?>/admin/users/detail?id=<?= (int) $user['id'] ?>" class="btn btn-info btn-sm" title="View details">View</a>
                                            <a href="<?= BASE_URL ?>/admin/users/edit?id=<?= (int) $user['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/users/toggle-role"
                                                  onsubmit="return confirm('Toggle role for this user?')">
                                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                                <button type="submit" class="btn btn-warning btn-sm">Toggle Role</button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/users/ban"
                                                  onsubmit="return confirm('<?= empty($user['is_banned']) ? 'Suspend' : 'Unsuspend' ?> this user?')">
                                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= empty($user['is_banned']) ? 'btn-danger' : 'btn-success' ?>">
                                                    <?= empty($user['is_banned']) ? 'Ban' : 'Unban' ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/users/delete"
                                                  onsubmit="return confirm('Delete this user permanently?')">
                                                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
