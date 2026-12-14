    <nav>
        <span class="brand">Vibebox</span>
        <div class="nav-links">
            <?php if (!empty($username)): ?>
                <span class="user-greeting">Hi, <?= htmlspecialchars($username) ?></span>
            <?php endif; ?>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin" class="nav-admin">Admin</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/songs">Songs</a>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/songs/upload">Upload</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/playlists">Playlists</a>
            <form method="POST" action="<?= BASE_PATH ?>/logout" style="display:inline">
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <button type="submit" class="sidebar-logout">Logout</button>
            </form>
        </div>
    </nav>
