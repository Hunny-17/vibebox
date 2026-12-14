<nav class="bottom-nav">
    <a href="<?= BASE_URL ?>/home" class="bottom-nav-link <?= ($active ?? '') === 'home' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/></svg>
        <span>Home</span>
    </a>
    <a href="<?= BASE_URL ?>/albums" class="bottom-nav-link <?= ($active ?? '') === 'albums' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg>
        <span>Albums</span>
    </a>
    <a href="<?= BASE_URL ?>/favorites" class="bottom-nav-link <?= ($active ?? '') === 'favorites' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span>Favorites</span>
    </a>
    <a href="<?= BASE_URL ?>/playlists" class="bottom-nav-link <?= ($active ?? '') === 'playlists' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18h12M3 12h18M3 6h6"/></svg>
        <span>Playlists</span>
    </a>
    <a href="<?= BASE_URL ?>/artists" class="bottom-nav-link bottom-nav-secondary <?= ($active ?? '') === 'artists' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Artists</span>
    </a>
    <a href="<?= BASE_URL ?>/history" class="bottom-nav-link bottom-nav-secondary <?= ($active ?? '') === 'history' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span>History</span>
    </a>
    <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>/admin" class="bottom-nav-link bottom-nav-secondary <?= ($adminActive ?? '') === 'dashboard' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span>Admin</span>
        </a>
    <?php endif; ?>
    <button class="bottom-nav-link theme-toggle-mobile bottom-nav-secondary" id="theme-toggle-mobile" data-theme-toggle title="Toggle theme">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <span>Theme</span>
    </button>
    <button class="bottom-nav-link bottom-nav-more <?= in_array(($active ?? ''), ['discover', 'artists', 'history', 'listening', 'library', 'profile', 'admin'], true) || !empty($adminActive) ? 'active' : '' ?>" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNav" aria-controls="offcanvasNav" aria-label="More navigation">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>
        <span>More</span>
    </button>
</nav>
<script>
document.querySelectorAll('[data-theme-toggle]').forEach(function(button) {
    if (button.dataset.themeReady === '1') return;
    button.dataset.themeReady = '1';
    button.addEventListener('click', function() {
        var h = document.documentElement;
        var c = h.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        h.setAttribute('data-theme', c);
        localStorage.setItem('vibebox-theme', c);
    });
});
</script>
