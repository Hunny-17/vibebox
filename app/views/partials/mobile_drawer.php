<?php
$isAdminSession = ($_SESSION['role'] ?? '') === 'admin';
$currentActive = $active ?? '';
$currentAdminActive = $adminActive ?? '';
$avatarStyle = !empty($_SESSION['avatar'])
    ? 'background-image:url(' . BASE_URL . '/public/uploads/avatars/' . htmlspecialchars($_SESSION['avatar']) . ');background-size:cover;background-position:center'
    : '';
$userInitial = empty($_SESSION['avatar']) ? strtoupper(($_SESSION['username'] ?? 'U')[0]) : '';
?>

<header class="mobile-topbar d-md-none">
    <button class="sidebar-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNav" aria-controls="offcanvasNav" aria-label="Open navigation">
        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <a class="mobile-brand" href="<?= BASE_URL ?>/songs">Vibebox</a>
    <a href="<?= BASE_URL ?>/profile" class="mobile-profile" aria-label="Open profile" style="<?= $avatarStyle ?>"><?= $userInitial ?></a>
</header>

<aside class="offcanvas offcanvas-start mobile-drawer d-md-none" tabindex="-1" id="offcanvasNav" aria-labelledby="mobileDrawerTitle">
    <div class="mobile-drawer-header">
        <div>
            <strong id="mobileDrawerTitle">Vibebox</strong>
            <span><?= $isAdminSession ? 'Administrator' : 'Library' ?></span>
        </div>
        <button type="button" class="mobile-drawer-close" data-bs-dismiss="offcanvas" aria-label="Close navigation">
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="mobile-drawer-body">
        <?php if ($isAdminSession): ?>
            <section class="mobile-drawer-section">
                <div class="mobile-drawer-label">Quick action</div>
                <a href="<?= BASE_URL ?>/songs/upload" class="mobile-drawer-upload" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg>
                    <span>Upload Song</span>
                </a>
            </section>
        <?php endif; ?>

        <section class="mobile-drawer-section">
            <div class="mobile-drawer-label">Library</div>
            <nav class="mobile-drawer-nav" aria-label="Library navigation">
                <a href="<?= BASE_URL ?>/search" class="mobile-drawer-link <?= $currentActive === 'search' ? 'active' : '' ?>" data-soft-drawer>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span>Search</span>
                </a>
                <a href="<?= BASE_URL ?>/community" class="mobile-drawer-link <?= $currentActive === 'community' ? 'active' : '' ?>" data-soft-drawer>
            <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4a4 4 0 0 1 0 8m2 2q4 2 4 7"/></svg><span>Community</span>
        </a>
                <a href="<?= BASE_URL ?>/discover" class="mobile-drawer-link <?= $currentActive === 'discover' ? 'active' : '' ?>" data-discover-drawer>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/></svg><span>Discover</span>
                </a>
                <a href="<?= BASE_URL ?>/library" class="mobile-drawer-link <?= $currentActive === 'library' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h3v16H4zm6 0h3v16h-3zm6 1 3-1 4 15-3 1z"/></svg><span>Smart Library</span>
                </a>
                <a href="<?= BASE_URL ?>/home" class="mobile-drawer-link <?= $currentActive === 'home' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/></svg><span>Home</span>
                </a>
                <a href="<?= BASE_URL ?>/songs" class="mobile-drawer-link <?= $currentActive === 'songs' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg><span>Songs</span>
                </a>
                <a href="<?= BASE_URL ?>/artists" class="mobile-drawer-link <?= $currentActive === 'artists' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Artists</span>
                </a>
                <a href="<?= BASE_URL ?>/charts" class="mobile-drawer-link <?= $currentActive === 'charts' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20V7"/></svg><span>Charts</span>
                </a>
                <a href="<?= BASE_URL ?>/history" class="mobile-drawer-link <?= $currentActive === 'history' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg><span>History</span>
                </a>
                <a href="<?= BASE_URL ?>/listening" class="mobile-drawer-link <?= $currentActive === 'listening' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 17v-4m5 4V8m5 9V5"/></svg><span>Listening Insights</span>
                </a>
            </nav>
        </section>

        <?php if ($isAdminSession): ?>
            <section class="mobile-drawer-section">
                <div class="mobile-drawer-label">Admin tools</div>
                <nav class="mobile-drawer-nav" aria-label="Admin navigation">
                    <a href="<?= BASE_URL ?>/admin" class="mobile-drawer-link <?= $currentAdminActive === 'dashboard' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg><span>Dashboard</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/songs" class="mobile-drawer-link <?= $currentAdminActive === 'songs' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg><span>Manage Songs</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/albums" class="mobile-drawer-link <?= $currentAdminActive === 'albums' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg><span>Manage Albums</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/users" class="mobile-drawer-link <?= $currentAdminActive === 'users' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></svg><span>Users</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/health" class="mobile-drawer-link <?= $currentAdminActive === 'health' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l2-5 4 10 2-5h6"/></svg><span>Health</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/logs" class="mobile-drawer-link <?= $currentAdminActive === 'logs' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg><span>Logs</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/uploads" class="mobile-drawer-link <?= $currentAdminActive === 'uploads' ? 'active' : '' ?>" data-no-pjax>
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg><span>Uploads</span>
                    </a>
                </nav>
            </section>
        <?php endif; ?>

        <section class="mobile-drawer-section mobile-drawer-account">
            <div class="mobile-drawer-label">Account</div>
            <div class="mobile-drawer-user">
                <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar" style="<?= $avatarStyle ?>"><?= $userInitial ?></a>
                <div>
                    <strong><?= htmlspecialchars($_SESSION['username'] ?? '') ?></strong>
                    <span><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
                </div>
            </div>
            <nav class="mobile-drawer-nav" aria-label="Account navigation">
                <a href="<?= BASE_URL ?>/profile" class="mobile-drawer-link <?= $currentActive === 'profile' ? 'active' : '' ?>" data-no-pjax>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profile</span>
                </a>
                <button type="button" class="mobile-drawer-link" data-theme-toggle>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><span>Theme</span>
                </button>
                <form method="POST" action="<?= BASE_PATH ?>/logout" class="mobile-drawer-logout-form">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <button type="submit" class="mobile-drawer-link mobile-drawer-logout">
                        <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M14 3h7v18h-7"/></svg><span>Log out</span>
                    </button>
                </form>
            </nav>
        </section>
    </div>
</aside>

<?php require __DIR__ . '/bottom_nav.php'; ?>
