<aside class="sidebar">
    <div class="sidebar-brand">Vibebox</div>
    <nav class="sidebar-nav">
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>/songs/upload" class="sidebar-upload-btn">+ Upload Song</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/songs" class="sidebar-link <?= ($active ?? '') === 'songs' ? 'active' : '' ?>">Songs</a>
        <a href="<?= BASE_URL ?>/albums" class="sidebar-link <?= ($active ?? '') === 'albums' ? 'active' : '' ?>">Albums</a>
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
