<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --bg-main: #0f0a1e;
        --bg-card: #1a1033;
        --primary: #8b5cf6;
        --accent: #ec4899;
        --text: #e2e8f0;
        --text-muted: #94a3b8;
        --border: #2d1f4e;
        --gradient: linear-gradient(135deg, #8b5cf6, #ec4899);
        --radius-card: 12px;
        --radius-btn: 8px;
        --shadow-neon: 0 0 24px rgba(139, 92, 246, 0.15);
        --sidebar-bg: #120d24;
        --input-bg: #0f0a1e;
        --hover-bg: rgba(139, 92, 246, 0.08);
        --skeleton-from: rgba(255,255,255,0.06);
        --skeleton-to: rgba(255,255,255,0.12);
    }

    [data-theme="light"] {
        --bg-main: #f8f7fc;
        --bg-card: #ffffff;
        --text: #1e1b2e;
        --text-muted: #6b7280;
        --border: #e2e0ea;
        --shadow-neon: 0 2px 16px rgba(139, 92, 246, 0.08);
        --sidebar-bg: #ffffff;
        --input-bg: #f8f7fc;
        --hover-bg: rgba(139, 92, 246, 0.06);
        --skeleton-from: rgba(0,0,0,0.06);
        --skeleton-to: rgba(0,0,0,0.12);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background: var(--bg-main);
        color: var(--text);
        min-height: 100vh;
        line-height: 1.5;
    }

    body.auth-page {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    /* Nav */
    nav {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 2rem;
        background: var(--bg-card);
        border-bottom: 1px solid var(--border);
    }

    nav .brand {
        font-weight: 700;
        font-size: 1.35rem;
        background: var(--gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    nav .nav-links {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    nav a {
        color: var(--primary);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        transition: color 0.2s;
    }

    nav a:hover { color: var(--accent); }

    nav .user-greeting {
        color: var(--text-muted);
        font-size: 0.875rem;
        margin-right: 0.5rem;
    }

    /* Layout */
    .container {
        max-width: 900px;
        margin: 2rem auto;
        padding: 0 1.5rem;
    }

    .container-narrow { max-width: 520px; }

    h1, h2 {
        color: var(--text);
        font-weight: 600;
    }

    h1 { margin-bottom: 1.5rem; font-size: 1.75rem; }
    h2 { margin-bottom: 1rem; font-size: 1.125rem; }

    /* Card */
    .card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-card);
        padding: 2rem;
        box-shadow: var(--shadow-neon);
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .card:hover {
        border-color: rgba(139, 92, 246, 0.35);
        box-shadow: 0 0 32px rgba(139, 92, 246, 0.2);
    }

    .card-auth {
        width: 100%;
        max-width: 420px;
    }

    /* Forms */
    label {
        display: block;
        margin-bottom: 0.35rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-muted);
    }

    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="file"],
    select {
        width: 100%;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-btn);
        background: var(--bg-main);
        color: var(--text);
        font-family: inherit;
        font-size: 0.9375rem;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    input:focus,
    select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2);
    }

    input[type="file"] {
        padding: 0.625rem;
        cursor: pointer;
    }

    input[type="file"]::file-selector-button {
        padding: 0.4rem 0.875rem;
        margin-right: 0.75rem;
        border: none;
        border-radius: 6px;
        background: var(--gradient);
        color: #fff;
        font-family: inherit;
        font-weight: 600;
        cursor: pointer;
    }

    /* Buttons */
    .btn,
    button[type="submit"]:not(.fav-btn) {
        display: inline-block;
        padding: 0.625rem 1.25rem;
        background: var(--gradient);
        color: #fff;
        border: none;
        border-radius: var(--radius-btn);
        font-family: inherit;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
    }

    .btn:hover,
    button[type="submit"]:not(.fav-btn):hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 20px rgba(236, 72, 153, 0.35);
    }

    .btn-full,
    .card-auth button[type="submit"] {
        width: 100%;
        padding: 0.75rem;
        text-align: center;
    }

    /* Alerts */
    .error {
        background: rgba(236, 72, 153, 0.12);
        color: #f9a8d4;
        border: 1px solid rgba(236, 72, 153, 0.3);
        padding: 0.75rem 1rem;
        border-radius: var(--radius-btn);
        margin-bottom: 1rem;
        font-size: 0.875rem;
    }

    .success {
        background: rgba(139, 92, 246, 0.12);
        color: #c4b5fd;
        border: 1px solid rgba(139, 92, 246, 0.3);
        padding: 0.75rem 1rem;
        border-radius: var(--radius-btn);
        margin-bottom: 1rem;
        font-size: 0.875rem;
    }

    .link {
        text-align: center;
        margin-top: 1.25rem;
        font-size: 0.875rem;
        color: var(--text-muted);
    }

    .link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
    }

    .link a:hover { color: var(--accent); }

    .back {
        display: inline-block;
        margin-bottom: 1rem;
        color: var(--primary);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .back:hover { color: var(--accent); }

    /* Table */
    .table-wrap {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-card);
        overflow: hidden;
        box-shadow: var(--shadow-neon);
    }

    table { width: 100%; border-collapse: collapse; }

    th, td {
        text-align: left;
        padding: 0.875rem 1rem;
        border-bottom: 1px solid var(--border);
    }

    th {
        color: var(--text-muted);
        font-size: 0.8125rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        background: rgba(45, 31, 78, 0.5);
    }

    tbody tr {
        transition: background 0.2s;
    }

    tbody tr:hover {
        background: rgba(139, 92, 246, 0.08);
    }

    tbody tr:last-child td { border-bottom: none; }

    /* Audio */
    audio {
        height: 36px;
        border-radius: var(--radius-btn);
        color-scheme: dark;
        filter: sepia(20%) saturate(70%) hue-rotate(230deg);
    }

    /* Favorite */
    .fav-btn {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1.25rem;
        line-height: 1;
        padding: 0.25rem;
        transition: transform 0.2s, color 0.2s;
    }

    .fav-btn.active { color: var(--accent); }
    .fav-btn:not(.active) { color: var(--border); }
    .fav-btn:hover {
        color: var(--accent);
        transform: scale(1.15);
    }

    /* Playlist grid */
    .grid {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 1.5rem;
    }

    .playlist-item {
        display: block;
        padding: 0.75rem 1rem;
        border-radius: var(--radius-btn);
        color: var(--text);
        text-decoration: none;
        margin-bottom: 0.5rem;
        border: 1px solid transparent;
        transition: background 0.2s, border-color 0.2s;
    }

    .playlist-item:hover,
    .playlist-item.active {
        background: rgba(139, 92, 246, 0.12);
        border-color: rgba(139, 92, 246, 0.25);
    }

    .playlist-item small { color: var(--text-muted); }

    .playlist-grid { display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem; }

    .playlist-create-form { margin-bottom: 1rem; }

    .playlist-create-form label { margin-bottom: 0.5rem; }

    .playlist-list { display: flex; flex-direction: column; gap: 0.25rem; }

    .playlist-detail-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }

    .playlist-detail-header h2 { margin: 0; }

    .playlist-detail-actions { display: flex; gap: 0.5rem; flex-shrink: 0; }

    .add-song-form label { margin-bottom: 0.5rem; }

    .playlist-song-list .song-row { display: flex; gap: 0.75rem; align-items: center; }

    .playlist-song-list .song-row .song-art { margin-right: 0; }

    .playlist-song-list .song-row audio { margin-left: auto; height: 32px; width: 140px; }

    .btn-outline-primary {
        display: inline-flex; align-items: center; padding: 0.4rem 0.875rem;
        background: transparent; color: var(--primary); border: 1px solid var(--primary);
        border-radius: var(--radius-btn); font-family: inherit; font-size: 0.8125rem;
        font-weight: 600; cursor: pointer; text-decoration: none;
        transition: background 0.2s, color 0.2s;
    }

    .btn-outline-primary:hover { background: var(--primary); color: #fff; }

    .btn-outline-danger {
        display: inline-flex; align-items: center; padding: 0.4rem 0.875rem;
        background: transparent; color: #f87171; border: 1px solid rgba(248, 113, 113, 0.3);
        border-radius: var(--radius-btn); font-family: inherit; font-size: 0.8125rem;
        font-weight: 600; cursor: pointer; text-decoration: none;
        transition: background 0.2s, border-color 0.2s;
    }

    .btn-outline-danger:hover { background: rgba(248, 113, 113, 0.12); border-color: #f87171; }

    .btn-sm { padding: 0.3rem 0.75rem; font-size: 0.75rem; }

    .admin-song-art {
        display: inline-flex; width: 32px; height: 32px; border-radius: 4px;
        align-items: center; justify-content: center;
        font-size: 0.65rem; font-weight: 700; color: #fff;
    }
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.875rem 0;
        border-bottom: 1px solid var(--border);
        transition: background 0.2s;
        border-radius: var(--radius-btn);
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }

    .song-row:hover {
        background: rgba(139, 92, 246, 0.06);
    }

    .song-row:last-child { border-bottom: none; }

    .song-row small { color: var(--text-muted); }

    .empty {
        color: var(--text-muted);
        text-align: center;
        padding: 3rem 1rem;
    }

    .actions { margin-bottom: 1.5rem; }

    .search-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }

    .search-form { display: flex; gap: 0.5rem; flex: 1; min-width: 220px; max-width: 400px; }

    .search-form input[type="text"] { margin-bottom: 0; }

    .search-form button[type="submit"] {
        display: inline-block; padding: 0.625rem 1.25rem;
        background: var(--gradient); color: #fff; border: none;
        border-radius: var(--radius-btn); font-family: inherit;
        font-size: 0.875rem; font-weight: 600; cursor: pointer;
        white-space: nowrap; transition: transform 0.2s, box-shadow 0.2s;
    }

    .search-form button[type="submit"]:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 20px rgba(236, 72, 153, 0.35);
    }

    .section-gap { margin-top: 2rem; }

    .pagination { display: flex; align-items: center; justify-content: center; gap: 0.375rem; margin-top: 1.5rem; flex-wrap: wrap; }

    .page-link {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 36px; height: 36px; padding: 0 0.75rem;
        border: 1px solid var(--border); border-radius: var(--radius-btn);
        background: var(--bg-card); color: var(--text); text-decoration: none;
        font-size: 0.875rem; font-weight: 500;
        transition: border-color 0.2s, background 0.2s, color 0.2s;
    }

    .page-link:hover { border-color: var(--primary); background: rgba(139, 92, 246, 0.12); }

    .page-link.active { background: var(--primary); color: #fff; border-color: var(--primary); }

    nav .nav-admin { color: #ec4899; font-weight: 600; }

    .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }

    .stat-card { display: flex; flex-direction: column; align-items: center; padding: 2rem 1.5rem; text-align: center; }

    .stat-icon { font-size: 2rem; margin-bottom: 0.5rem; }

    .stat-number { font-size: 2.25rem; font-weight: 700; color: var(--text); line-height: 1.2; }

    .stat-label { font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem; }

    .admin-links { display: flex; gap: 1rem; justify-content: center; }

    .role-badge { display: inline-block; padding: 0.2rem 0.75rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }

    .role-badge.role-admin { background: rgba(139, 92, 246, 0.15); color: #a78bfa; border: 1px solid rgba(139, 92, 246, 0.3); }

    .role-badge.role-user { background: rgba(148, 163, 184, 0.1); color: var(--text-muted); border: 1px solid var(--border); }

    .btn-danger { display: inline-block; padding: 0.4rem 0.875rem; background: transparent; color: #f87171; border: 1px solid rgba(248, 113, 113, 0.3); border-radius: var(--radius-btn); font-family: inherit; font-size: 0.8125rem; font-weight: 600; cursor: pointer; transition: background 0.2s, border-color 0.2s; }

    .btn-danger:hover { background: rgba(248, 113, 113, 0.12); border-color: #f87171; }

    /* ── Spotify Layout ── */

    .app-layout { display: flex; height: 100vh; overflow: hidden; }

    .sidebar {
        width: 220px; min-width: 220px; background: #120d24;
        display: flex; flex-direction: column; padding: 1.5rem 1rem;
        border-right: 1px solid #2d1f4e; overflow-y: auto;
    }

    .sidebar-brand {
        font-weight: 700; font-size: 1.35rem; margin-bottom: 2rem; padding: 0 0.75rem;
        background: var(--gradient); -webkit-background-clip: text;
        -webkit-text-fill-color: transparent; background-clip: text;
    }

    .sidebar-nav { display: flex; flex-direction: column; gap: 0.25rem; }

    .sidebar-link {
        display: block; padding: 12px 24px; border-radius: 8px;
        color: var(--text-muted); text-decoration: none; font-size: 0.875rem;
        font-weight: 500; transition: background 0.2s, color 0.2s;
    }

    .sidebar-link:hover { color: var(--text); background: #2d1f4e; }

    .sidebar-link.active { color: #e2e8f0; background: #3b1f6e; }

    .sidebar-user {
        margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border);
        display: flex; align-items: center; gap: 0.75rem; padding: 1.5rem 0.75rem 0;
    }

    .sidebar-avatar {
        width: 36px; min-width: 36px; height: 36px; border-radius: 50%;
        background: linear-gradient(135deg, #8b5cf6, #ec4899);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: #fff; font-size: 0.875rem;
    }

    .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }

    .sidebar-username { color: #e2e8f0; font-size: 0.8125rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px; }

    .sidebar-role {
        display: inline-block; background: #2d1f4e; color: #8b5cf6;
        font-size: 0.7rem; padding: 2px 8px; border-radius: 99px;
        align-self: flex-start; margin-top: 2px;
    }

    .sidebar-logout {
        color: #94a3b8; font-size: 0.7rem; text-decoration: none;
        font-weight: 500; margin-top: 2px; transition: color 0.2s;
    }

    .sidebar-logout:hover { color: #ec4899; }

    .main-content {
        flex: 1; overflow-y: auto; padding: 1.5rem 2rem 3rem;
        min-width: 0;
    }

    /* ── Heading ── */

    .content-heading { display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 16px; }

    .content-heading h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }

    .song-count { color: #94a3b8; font-size: 0.875rem; }

    /* ── Tags ── */

    .song-tags { display: flex; gap: 4px; margin-top: 2px; flex-wrap: wrap; }

    .tag { background: #2d1f4e; color: #8b5cf6; font-size: 0.7rem; padding: 2px 8px; border-radius: 99px; white-space: nowrap; }

    /* ── Empty State ── */

    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 4rem 1rem; text-align: center; }

    .empty-icon { font-size: 3rem; margin-bottom: 1rem; }

    .empty-title { font-size: 1.125rem; font-weight: 600; color: var(--text); }

    .empty-sub { font-size: 0.875rem; color: #94a3b8; margin-top: 0.25rem; }

    /* ── Search (pill) ── */

    .search-wrapper {
        display: flex; align-items: center; gap: 12px;
        width: 100%; max-width: 480px; margin-bottom: 24px;
        background: #1a1033; border: 1px solid #2d1f4e;
        border-radius: 999px; padding: 0 6px 0 18px;
        transition: border-color 0.3s, box-shadow 0.3s, background 0.3s;
        box-shadow: 0 4px 16px rgba(0,0,0,0.25);
    }

    .search-wrapper:hover {
        border-color: rgba(139, 92, 246, 0.35);
        background: #1e123a;
    }

    .search-wrapper:focus-within {
        border-color: #8b5cf6;
        background: #1e123a;
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15), 0 4px 24px rgba(139, 92, 246, 0.15);
    }

    .search-icon {
        flex-shrink: 0; display: flex; align-items: center;
        color: #94a3b8; font-size: 15px; line-height: 1; opacity: 0.6;
        transition: opacity 0.3s, color 0.3s;
    }

    .search-wrapper:focus-within .search-icon { opacity: 1; color: #8b5cf6; }

    .search-wrapper input[type="text"] {
        margin-bottom: 0; border: none; border-radius: 0;
        background: transparent; padding: 14px 0;
    }

    .search-input {
        flex: 1; border: none; background: transparent;
        padding: 14px 0; color: var(--text);
        font-family: inherit; font-size: 0.925rem; outline: none;
        letter-spacing: 0.01em;
    }

    .search-input::placeholder { color: #6b7280; font-size: 0.875rem; }

    @media (max-width: 768px) {
        .search-wrapper { max-width: 100%; }
    }

    /* ── Song list ── */

    .song-list { display: flex; flex-direction: column; }

    .song-list-header {
        display: flex; align-items: center; padding: 0.5rem 1rem;
        color: var(--text-muted); font-size: 0.75rem; font-weight: 500;
        text-transform: lowercase; letter-spacing: 0.04em;
        border-bottom: 1px solid var(--border);
    }

    .song-row {
        display: flex; align-items: center; padding: 12px 16px;
        min-height: 56px; border-radius: var(--radius-btn);
        transition: background 0.15s; gap: 0.75rem;
    }

    .song-row:hover { background: var(--bg-card); }

    .s-col-num {
        width: 32px; min-width: 32px; font-size: 0.8125rem;
        color: #94a3b8; text-align: right; white-space: nowrap;
    }

    .s-col-title {
        flex: 1; min-width: 0;
        display: flex; flex-direction: column;
    }

    .song-title {
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        font-size: 0.9375rem; font-weight: 500; color: #e2e8f0;
        line-height: 1.4;
    }

    .song-artist {
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        font-size: 0.8rem; color: #94a3b8; margin-top: 2px;
        line-height: 1.3;
    }

    .s-col-fav {
        width: 36px; min-width: 36px; text-align: center;
    }

    .fav-btn:not(.active) { color: #94a3b8; }

    .fav-btn:hover { color: #ec4899; transform: scale(1.15); }

    .s-col-play {
        min-width: 0; display: flex; align-items: center;
    }

    .s-col-play audio { height: 32px; width: 140px; }

    .song-list-header .s-col-num,
    .song-list-header .s-col-art,
    .song-list-header .s-col-title { color: var(--text-muted); }

    /* ── Mood bar ── */

    .mood-bar { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; }

    .mood-pill {
        display: inline-block; padding: 5px 14px; border-radius: 999px;
        background: #1a1033; color: var(--text-muted); border: 1px solid #2d1f4e;
        font-size: 0.8rem; font-weight: 500; text-decoration: none;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
        cursor: pointer;
    }

    .mood-pill:hover { border-color: #8b5cf6; color: var(--text); }

    .mood-pill.active { background: #8b5cf6; color: #fff; border-color: #8b5cf6; }

    /* ── Sort bar ── */

    .sort-bar { display: flex; gap: 4px; margin-bottom: 16px; align-items: center; flex-wrap: wrap; }

    .sort-label {
        color: var(--text-muted); font-size: 0.75rem; font-weight: 500;
        text-transform: lowercase; letter-spacing: 0.04em; margin-right: 6px;
    }

    .sort-option {
        display: inline-block; padding: 4px 12px; border-radius: 999px;
        background: transparent; color: var(--text-muted); border: 1px solid var(--border);
        font-size: 0.78rem; font-weight: 500; text-decoration: none;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
    }

    .sort-option:hover { border-color: var(--primary); color: var(--text); }

    .sort-option.active { background: var(--primary); color: #fff; border-color: var(--primary); }

    /* ── Playing highlight ── */

    .song-row.playing {
        background: rgba(139, 92, 246, 0.12);
        border-left: 3px solid var(--accent);
        border-radius: 0 var(--radius-btn) var(--radius-btn) 0;
        padding-left: calc(16px - 3px);
    }

    .song-row.playing .song-title { color: var(--accent); }

    /* ── Sidebar upload btn ── */

    .sidebar-upload-btn {
        display: block; padding: 10px 20px; border-radius: 8px; margin-bottom: 8px;
        background: var(--gradient); color: #fff; text-decoration: none;
        font-size: 0.875rem; font-weight: 600; text-align: center;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .sidebar-upload-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 20px rgba(236, 72, 153, 0.35); }

    /* ── Song art (cover) ── */

    .s-col-art { width: 42px; min-width: 42px; display: flex; align-items: center; }

    .song-art {
        width: 40px; height: 40px; border-radius: 4px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.75rem; font-weight: 700; color: #fff;
        flex-shrink: 0; line-height: 1;
    }

    .song-list-header .s-col-art,
    .song-list-header .s-col-title { color: var(--text-muted); }

    /* ── Alerts ── */

    .alert { padding: 0.75rem 1rem; border-radius: var(--radius-btn); margin-bottom: 1rem; font-size: 0.875rem; }

    .alert-success { background: rgba(139, 92, 246, 0.12); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.3); }

    .alert-error { background: rgba(236, 72, 153, 0.12); color: #f9a8d4; border: 1px solid rgba(236, 72, 153, 0.3); }

    /* ── Profile page ── */

    .profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }

    .profile-info-card { display: flex; flex-direction: column; align-items: center; text-align: center; padding: 2.5rem 2rem; }

    .profile-avatar {
        width: 72px; height: 72px; border-radius: 50%;
        background: var(--gradient); display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: #fff; font-size: 1.75rem; margin-bottom: 1rem;
    }

    .profile-info-card h2 { color: var(--text); font-size: 1.25rem; font-weight: 600; margin: 0 0 0.25rem; }

    .profile-email { color: var(--text-muted); font-size: 0.875rem; margin-bottom: 0.5rem; }

    .profile-joined { color: var(--text-muted); font-size: 0.75rem; margin-top: 0.75rem; }

    .profile-form-card h2 { margin-bottom: 1.25rem; }

    /* ── Light theme overrides ── */

    [data-theme="light"] .sidebar { background: var(--sidebar-bg); border-right-color: var(--border); }

    [data-theme="light"] .sidebar-link.active { background: rgba(139,92,246,0.1); color: var(--primary); }

    [data-theme="light"] .sidebar-link:hover { background: var(--hover-bg); }

    [data-theme="light"] .sidebar-role { background: var(--hover-bg); color: var(--primary); }

    [data-theme="light"] .sidebar-user { border-top-color: var(--border); }

    [data-theme="light"] .card { background: var(--bg-card); }

    [data-theme="light"] input[type="text"],
    [data-theme="light"] input[type="email"],
    [data-theme="light"] input[type="password"],
    [data-theme="light"] select { background: var(--input-bg); }

    [data-theme="light"] .search-wrapper { background: var(--bg-card); }

    [data-theme="light"] .mood-pill { background: var(--bg-card); }

    [data-theme="light"] .page-link { background: var(--bg-card); }

    [data-theme="light"] .song-row.playing { background: rgba(139,92,246,0.08); }

    [data-theme="light"] audio { filter: none; }

    [data-theme="light"] .sidebar-username { color: var(--text); }

    [data-theme="light"] .song-row:hover { background: var(--hover-bg); }

    /* ── Theme toggle ── */

    .theme-toggle {
        display: flex; align-items: center; gap: 8px; padding: 8px 24px; margin-top: 4px;
        background: transparent; color: var(--text-muted); border: 1px solid var(--border);
        border-radius: 8px; font-size: 0.8rem; font-weight: 500; cursor: pointer;
        transition: background 0.2s, color 0.2s, border-color 0.2s; width: 100%;
    }

    .theme-toggle:hover { border-color: var(--primary); color: var(--text); }

    /* ── Toast ── */

    .toast-container {
        position: fixed; top: 20px; right: 20px; z-index: 9999;
        display: flex; flex-direction: column; gap: 8px; pointer-events: none;
    }

    .toast-msg {
        pointer-events: auto; padding: 12px 20px; border-radius: var(--radius-btn);
        font-size: 0.875rem; font-weight: 500; box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        animation: toastIn 0.3s ease, toastOut 0.3s ease 3.7s forwards;
        max-width: 360px;
    }

    .toast-msg.toast-success { background: rgba(139,92,246,0.95); color: #fff; }

    .toast-msg.toast-error { background: rgba(236,72,153,0.95); color: #fff; }

    @keyframes toastIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    @keyframes toastOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }

    /* ── Skeleton ── */

    .skeleton { display: flex; flex-direction: column; gap: 12px; padding: 12px 0; }

    .skeleton-row {
        display: flex; align-items: center; gap: 12px; padding: 12px 16px; min-height: 56px;
    }

    .skeleton-shimmer {
        background: linear-gradient(90deg, var(--skeleton-from) 25%, var(--skeleton-to) 50%, var(--skeleton-from) 75%);
        background-size: 200% 100%; animation: shimmer 1.5s infinite;
        border-radius: 6px;
    }

    .skeleton-art { width: 40px; height: 40px; flex-shrink: 0; }

    .skeleton-line { height: 14px; flex: 1; }

    .skeleton-line.short { max-width: 60px; }

    @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

    /* ── Waveform ── */

    .waveform {
        display: inline-flex; align-items: center; gap: 2px; height: 20px; margin-left: 4px;
    }

    .waveform-bar {
        width: 3px; border-radius: 2px; background: var(--accent);
        animation: wave 0.8s ease-in-out infinite alternate;
    }

    .waveform-bar:nth-child(1) { height: 8px; animation-delay: 0s; }
    .waveform-bar:nth-child(2) { height: 14px; animation-delay: 0.1s; }
    .waveform-bar:nth-child(3) { height: 10px; animation-delay: 0.2s; }
    .waveform-bar:nth-child(4) { height: 16px; animation-delay: 0.3s; }
    .waveform-bar:nth-child(5) { height: 6px; animation-delay: 0.4s; }

    @keyframes wave { from { transform: scaleY(0.4); } to { transform: scaleY(1); } }

    /* ── Form validation ── */

    .field-error {
        color: #f87171; font-size: 0.75rem; margin-top: -0.5rem; margin-bottom: 0.75rem;
        display: none;
    }

    .field-error.visible { display: block; }

    input.error { border-color: #f87171; }

    @media (max-width: 768px) {
        .profile-grid { grid-template-columns: 1fr; }
        .app-layout { flex-direction: column; }
        .sidebar { width: 100%; min-width: 0; flex-direction: row; flex-wrap: wrap; padding: 0.75rem 1rem; border-right: none; border-bottom: 1px solid #2d1f4e; background: var(--sidebar-bg); }
        .sidebar-brand { margin-bottom: 0; padding: 0; margin-right: 1rem; }
        .sidebar-nav { flex-direction: row; gap: 0.25rem; }
        .sidebar-link { padding: 8px 12px; }
        .sidebar-upload-btn { padding: 8px 14px; font-size: 0.8rem; margin-bottom: 0; margin-right: 4px; }
        .sidebar-user { margin-top: 0; padding-top: 0; border-top: none; flex-direction: row; margin-left: auto; gap: 0.5rem; padding-left: 0; align-items: center; }
        .sidebar-user-info { flex-direction: row; align-items: center; gap: 0.5rem; }
        .sidebar-role { display: none; }
        .main-content { padding: 1rem; }
        .s-col-play audio { width: 100px; }
        .song-list-header { display: none; }
        .song-row { flex-wrap: wrap; gap: 0.5rem; }
        .s-col-title { width: calc(100% - 80px); }
        .s-col-play { width: 100%; padding-left: 36px; }
        .s-col-play audio { width: 100%; }
        .stats-grid { grid-template-columns: 1fr; }
        nav { padding: 1rem; flex-wrap: wrap; gap: 0.75rem; }
        .grid { grid-template-columns: 1fr; }
        .playlist-grid { grid-template-columns: 1fr; }
        .playlist-detail-header { flex-direction: column; align-items: flex-start; }
    }
</style>
