<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">Vibebox</div>
    <nav class="sidebar-nav">
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/songs" class="sidebar-link <?= ($active ?? '') === 'songs' ? 'active' : '' ?>">Songs</a>
        <a href="<?= BASE_URL ?>/albums" class="sidebar-link <?= ($active ?? '') === 'albums' ? 'active' : '' ?>">Albums</a>
        <a href="<?= BASE_URL ?>/artists" class="sidebar-link <?= ($active ?? '') === 'artists' ? 'active' : '' ?>">Artists</a>
        <a href="<?= BASE_URL ?>/charts" class="sidebar-link <?= ($active ?? '') === 'charts' ? 'active' : '' ?>">Charts</a>
        <a href="<?= BASE_URL ?>/favorites" class="sidebar-link <?= ($active ?? '') === 'favorites' ? 'active' : '' ?>">♡ Favorites</a>
        <a href="<?= BASE_URL ?>/playlists" class="sidebar-link <?= ($active ?? '') === 'playlists' ? 'active' : '' ?>">Playlists</a>
        <a href="<?= BASE_URL ?>/history" class="sidebar-link <?= ($active ?? '') === 'history' ? 'active' : '' ?>">History</a>
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>/admin" class="sidebar-link <?= ($active ?? '') === 'admin' ? 'active' : '' ?>" style="color:#ec4899;font-weight:600">Admin</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/profile" class="sidebar-link <?= ($active ?? '') === 'profile' ? 'active' : '' ?>">👤 Profile</a>
        <button id="theme-toggle" class="theme-toggle">Mode</button>
    </nav>
    <div class="sidebar-user">
        <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($_SESSION['username'] ?? 'U')[0]) ?></a>
        <div class="sidebar-user-info">
            <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>"><?= htmlspecialchars($_SESSION['username'] ?? '') ?></a>
            <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
            <a href="<?= BASE_URL ?>/logout" class="sidebar-logout">Log out</a>
        </div>
    </div>
</aside>

<!-- Offcanvas toggle (mobile) -->
<button class="btn btn-outline-light sidebar-toggle d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNav" aria-controls="offcanvasNav" style="position:fixed;top:1rem;left:1rem;z-index:999;padding:0.25rem 0.5rem;font-size:1.25rem;line-height:1;border:none;background:var(--bg-card);color:var(--text);box-shadow:0 2px 8px rgba(0,0,0,0.3);border-radius:6px">☰</button>

<nav class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasNav" aria-label="Navigation" style="background:var(--sidebar-bg);color:var(--text)">
    <div class="offcanvas-header border-bottom" style="border-color:var(--border)">
        <span class="sidebar-brand" style="font-size:1.25rem">Vibebox</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="sidebar-nav p-3">
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/songs" class="sidebar-link <?= ($active ?? '') === 'songs' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">Songs</a>
            <a href="<?= BASE_URL ?>/albums" class="sidebar-link <?= ($active ?? '') === 'albums' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">Albums</a>
            <a href="<?= BASE_URL ?>/artists" class="sidebar-link <?= ($active ?? '') === 'artists' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">Artists</a>
            <a href="<?= BASE_URL ?>/charts" class="sidebar-link <?= ($active ?? '') === 'charts' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">Charts</a>
            <a href="<?= BASE_URL ?>/favorites" class="sidebar-link <?= ($active ?? '') === 'favorites' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">♡ Favorites</a>
            <a href="<?= BASE_URL ?>/playlists" class="sidebar-link <?= ($active ?? '') === 'playlists' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">Playlists</a>
            <a href="<?= BASE_URL ?>/history" class="sidebar-link <?= ($active ?? '') === 'history' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">History</a>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin" class="sidebar-link <?= ($active ?? '') === 'admin' ? 'active' : '' ?>" style="color:#ec4899;font-weight:600" data-bs-dismiss="offcanvas">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile" class="sidebar-link <?= ($active ?? '') === 'profile' ? 'active' : '' ?>" data-bs-dismiss="offcanvas">👤 Profile</a>
            <hr style="border-color:var(--border)">
            <div class="sidebar-user px-0">
                <a href="<?= BASE_URL ?>/profile" class="sidebar-avatar"><?= strtoupper(($_SESSION['username'] ?? 'U')[0]) ?></a>
                <div class="sidebar-user-info">
                    <a href="<?= BASE_URL ?>/profile" class="sidebar-username" title="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>"><?= htmlspecialchars($_SESSION['username'] ?? '') ?></a>
                    <span class="sidebar-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></span>
                    <a href="<?= BASE_URL ?>/logout" class="sidebar-logout">Log out</a>
                </div>
            </div>
        </nav>
    </div>
</nav>

<?php require __DIR__ . '/bottom_nav.php'; ?>
