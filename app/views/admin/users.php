<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $adminActive = 'users'; require __DIR__ . '/../partials/admin_sidebar.php'; ?>
    <main class="main-content admin-page admin-manager-page">
        <div id="toast-container" aria-live="polite"><?php foreach ($flashMessages as $msg): ?><div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div><?php endforeach; ?></div>
        <header class="admin-page-header"><div><h1 class="admin-page-title">Users</h1><p>Review account access, roles, and member status.</p></div></header>
        <form method="GET" action="<?= BASE_URL ?>/admin/users" class="admin-search-toolbar"><div class="admin-search-group"><label class="visually-hidden" for="admin-user-search">Search users</label><input id="admin-user-search" type="search" name="q" class="form-control" placeholder="Search username or email" value="<?= htmlspecialchars($keyword ?? '') ?>"><button type="submit" class="btn btn-primary">Search</button><?php if (!empty($keyword)): ?><a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-secondary">Clear</a><?php endif; ?></div></form>

        <?php if (empty($users)): ?>
            <div class="admin-empty-state">No users match the current search.</div>
        <?php else: ?>
            <div class="table-responsive admin-table-shell">
                <table class="table table-hover align-middle mb-0 admin-data-table admin-users-table">
                    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php $isSelf = (int) $user['id'] === (int) ($_SESSION['user_id'] ?? 0); ?>
                        <tr>
                            <td data-label="ID"><?= (int) $user['id'] ?></td>
                            <td data-label="Username"><strong class="admin-primary-cell"><?= htmlspecialchars($user['username']) ?></strong></td>
                            <td data-label="Email"><?= htmlspecialchars($user['email']) ?></td>
                            <td data-label="Role"><span class="admin-status <?= $user['role'] === 'admin' ? 'info' : 'neutral' ?>"><?= htmlspecialchars($user['role']) ?></span></td>
                            <td data-label="Status"><?= !empty($user['is_banned']) ? '<span class="admin-status danger">Suspended</span>' : '<span class="admin-status success">Active</span>' ?></td>
                            <td data-label="Created"><?= htmlspecialchars($user['created_at']) ?></td>
                            <td data-label="Actions">
                                <?php if (!$isSelf): ?>
                                    <div class="admin-row-actions admin-user-actions">
                                        <a href="<?= BASE_URL ?>/admin/users/detail?id=<?= (int) $user['id'] ?>" class="btn btn-outline-info btn-sm">View</a>
                                        <a href="<?= BASE_URL ?>/admin/users/edit?id=<?= (int) $user['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/users/toggle-role" onsubmit="return confirm('Change this user role?')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button type="submit" class="btn btn-outline-warning btn-sm">Role</button></form>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/users/ban" onsubmit="return confirm('<?= empty($user['is_banned']) ? 'Suspend' : 'Restore' ?> this account?')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button type="submit" class="btn btn-sm <?= empty($user['is_banned']) ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= empty($user['is_banned']) ? 'Suspend' : 'Restore' ?></button></form>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/users/delete" onsubmit="return confirm('Delete this user permanently and remove related data?')"><input type="hidden" name="_token" value="<?= $_csrf_token ?>"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button type="submit" class="btn btn-danger btn-sm">Delete</button></form>
                                    </div>
                                <?php else: ?><span class="admin-status neutral">Current admin</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($totalPages) && $totalPages > 1): ?>
                <?php $pageUrl = function ($p) use ($keyword) { return '?page=' . $p . (!empty($keyword) ? '&q=' . urlencode($keyword) : ''); }; ?>
                <nav class="admin-pagination" aria-label="User pages"><ul class="pagination justify-content-center"><?php if ($page > 1): ?><li class="page-item"><a href="<?= $pageUrl($page - 1) ?>" class="page-link">Prev</a></li><?php endif; ?><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a href="<?= $pageUrl($i) ?>" class="page-link"><?= $i ?></a></li><?php endfor; ?><?php if ($page < $totalPages): ?><li class="page-item"><a href="<?= $pageUrl($page + 1) ?>" class="page-link">Next</a></li><?php endif; ?></ul></nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
</body>
</html>
