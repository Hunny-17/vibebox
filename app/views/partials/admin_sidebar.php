<aside class="sidebar admin-sidebar">
    <a href="<?= BASE_URL ?>/songs" class="sidebar-brand" aria-label="Vibebox - Songs">
        <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="36" height="36">
        <span>Vibebox</span>
    </a>

    <nav class="sidebar-nav">
        <span class="sidebar-section-label">Overview</span>
        <a href="<?= BASE_URL ?>/community?view=reports" class="sidebar-link">Community reports</a>
        <a href="<?= BASE_URL ?>/admin" class="sidebar-link <?= ($adminActive ?? '') === 'dashboard' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13h6V4H4v9Z"/><path d="M14 20h6v-7h-6v7Z"/><path d="M14 4h6v5h-6V4Z"/><path d="M4 20h6v-3H4v3Z"/></svg><span>Dashboard</span>
        </a>

        <span class="sidebar-section-label">Catalog</span>
        <a href="<?= BASE_URL ?>/admin/songs" class="sidebar-link <?= ($adminActive ?? '') === 'songs' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg><span>Songs</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/albums" class="sidebar-link <?= ($adminActive ?? '') === 'albums' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="12" cy="12" r="4"/></svg><span>Albums</span>
        </a>
        <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-link <?= ($adminActive ?? '') === 'upload-song' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg><span>Upload songs</span>
        </a>

        <span class="sidebar-section-label">People</span>
        <a href="<?= BASE_URL ?>/admin/users" class="sidebar-link <?= ($adminActive ?? '') === 'users' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 5a4 4 0 0 1 0 7"/></svg><span>Users</span>
        </a>

        <span class="sidebar-section-label">Operations</span>
        <a href="<?= BASE_URL ?>/admin/uploads" class="sidebar-link <?= ($adminActive ?? '') === 'uploads' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg><span>Uploads</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/health" class="sidebar-link <?= ($adminActive ?? '') === 'health' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg><span>Health</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/logs" class="sidebar-link <?= ($adminActive ?? '') === 'logs' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M9 12h6M9 16h6"/></svg><span>Logs</span>
        </a>
        <a href="<?= BASE_URL ?>/songs" class="sidebar-link admin-back-link">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg><span>Back to site</span>
        </a>
    </nav>

    <div class="sidebar-user">
        <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($username ?? 'U')[0]) ?></a>
        <div class="sidebar-user-info">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($username ?? '') ?>"><?= htmlspecialchars($username ?? '') ?></a>
            <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
            <form method="POST" action="<?= BASE_PATH ?>/logout" class="sidebar-logout-form">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <button type="submit" class="sidebar-logout">Log out</button>
            </form>
        </div>
    </div>
</aside>
<?php require __DIR__ . '/mobile_drawer.php'; ?>
