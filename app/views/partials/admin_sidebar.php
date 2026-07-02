<aside class="sidebar">
    <a href="<?= BASE_URL ?>/songs" class="sidebar-brand" style="text-decoration:none">Vibebox</a>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Admin</div>
        <a href="<?= BASE_URL ?>/admin" class="sidebar-link <?= ($adminActive ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= BASE_URL ?>/admin/songs" class="sidebar-link <?= ($adminActive ?? '') === 'songs' ? 'active' : '' ?>">Songs</a>
        <a href="<?= BASE_URL ?>/admin/albums" class="sidebar-link <?= ($adminActive ?? '') === 'albums' ? 'active' : '' ?>">Albums</a>
        <a href="<?= BASE_URL ?>/admin/users" class="sidebar-link <?= ($adminActive ?? '') === 'users' ? 'active' : '' ?>">Users</a>
        <a href="<?= BASE_URL ?>/admin/health" class="sidebar-link <?= ($adminActive ?? '') === 'health' ? 'active' : '' ?>">Health</a>
        <a href="<?= BASE_URL ?>/admin/logs" class="sidebar-link <?= ($adminActive ?? '') === 'logs' ? 'active' : '' ?>">Logs</a>
        <a href="<?= BASE_URL ?>/admin/uploads" class="sidebar-link <?= ($adminActive ?? '') === 'uploads' ? 'active' : '' ?>">Uploads</a>

        <div style="margin-top:auto;padding-top:1rem;border-top:1px solid var(--border)">
            <a href="<?= BASE_URL ?>/songs" class="sidebar-link" style="color:var(--text-muted)">← Back to site</a>
        </div>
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
<?php require __DIR__ . '/bottom_nav.php'; ?>
