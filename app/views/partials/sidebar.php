<aside class="sidebar" id="sidebar">
    <a href="<?= BASE_URL ?>/songs" class="sidebar-brand" aria-label="Vibebox - Songs">
        <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="36" height="36">
        <span>Vibebox</span>
    </a>
    <nav class="sidebar-nav">
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg>
                <span>Upload Song</span>
            </a>
        <?php endif; ?>

        <span class="sidebar-section-label">Discover</span>
        <a href="<?= BASE_URL ?>/search" class="sidebar-link <?= ($active ?? '') === 'search' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span>Search</span>
        </a>
        <a href="<?= BASE_URL ?>/community" class="sidebar-link <?= ($active ?? '') === 'community' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4a4 4 0 0 1 0 8m2 2q4 2 4 7"/></svg><span>Community</span>
        </a>
        <a href="<?= BASE_URL ?>/discover" class="sidebar-link <?= ($active ?? '') === 'discover' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/></svg><span>Discover</span>
        </a>
        <a href="<?= BASE_URL ?>/home" class="sidebar-link <?= ($active ?? '') === 'home' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/></svg><span>Home</span>
        </a>
        <a href="<?= BASE_URL ?>/songs" class="sidebar-link <?= ($active ?? '') === 'songs' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg><span>Songs</span>
        </a>
        <a href="<?= BASE_URL ?>/albums" class="sidebar-link <?= ($active ?? '') === 'albums' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1"/></svg><span>Albums</span>
        </a>
        <a href="<?= BASE_URL ?>/artists" class="sidebar-link <?= ($active ?? '') === 'artists' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Artists</span>
        </a>
        <a href="<?= BASE_URL ?>/charts" class="sidebar-link <?= ($active ?? '') === 'charts' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/></svg><span>Charts</span>
        </a>

        <span class="sidebar-section-label">Your library</span>
        <a href="<?= BASE_URL ?>/library" class="sidebar-link <?= ($active ?? '') === 'library' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h3v16H4zm6 0h3v16h-3zm6 1 3-1 4 15-3 1z"/></svg><span>Smart Library</span>
        </a>
        <a href="<?= BASE_URL ?>/favorites" class="sidebar-link <?= ($active ?? '') === 'favorites' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6c-1.8-1.6-4.6-1.4-6.2.5L12 8.1 9.4 5.1C7.8 3.2 5 3 3.2 4.6 1.2 6.3 1 9.4 2.8 11.3l8.1 8.5c.6.6 1.6.6 2.2 0l8.1-8.5c1.8-1.9 1.6-5-.4-6.7Z"/></svg><span>Favorites</span>
        </a>
        <a href="<?= BASE_URL ?>/playlists" class="sidebar-link <?= ($active ?? '') === 'playlists' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h12"/><path d="M4 12h10"/><path d="M4 18h7"/><path d="M18 10v9"/><circle cx="15" cy="19" r="3"/></svg><span>Playlists</span>
        </a>
        <a href="<?= BASE_URL ?>/history" class="sidebar-link <?= ($active ?? '') === 'history' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg><span>History</span>
        </a>
        <a href="<?= BASE_URL ?>/listening" class="sidebar-link <?= ($active ?? '') === 'listening' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 17v-4m5 4V8m5 9V5"/></svg><span>Listening Insights</span>
        </a>

        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <span class="sidebar-section-label">Workspace</span>
            <a href="<?= BASE_URL ?>/admin" class="sidebar-link sidebar-admin-link <?= ($active ?? '') === 'admin' ? 'active' : '' ?>">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg><span>Admin</span>
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/profile" class="sidebar-link <?= ($active ?? '') === 'profile' ? 'active' : '' ?>">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profile</span>
        </a>
        <button id="theme-toggle" class="theme-toggle"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg><span>Mode</span></button>
    </nav>

    <div class="sidebar-user">
        <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar" style="<?= !empty($_SESSION['avatar']) ? 'background-image:url(' . BASE_URL . '/public/uploads/avatars/' . htmlspecialchars($_SESSION['avatar']) . ');background-size:cover;background-position:center' : '' ?>"><?= empty($_SESSION['avatar']) ? strtoupper(($_SESSION['username'] ?? 'U')[0]) : '' ?></a>
        <div class="sidebar-user-info">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>"><?= htmlspecialchars($_SESSION['username'] ?? '') ?></a>
            <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
            <form method="POST" action="<?= BASE_PATH ?>/logout" class="sidebar-logout-form">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <button type="submit" class="sidebar-logout">Log out</button>
            </form>
        </div>
    </div>
</aside>
<?php require __DIR__ . '/mobile_drawer.php'; ?>
