<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
.song-row.share-target {
    outline: 2px solid var(--accent, #22c55e);
    outline-offset: -2px;
}
    :root {
        --bg-main: #191b24;
        --bg-card: #252833;
        --primary: #c084fc;
        --accent: #ec4899;
        --text: #f3f4f8;
        --text-muted: #b9bfcc;
        --border: #3b4050;
        --focus-ring: #caa2ff;
        --interactive-border: #767f97;
        --gradient: linear-gradient(135deg, #8b5cf6, #ec4899);
        --radius-card: 8px;
        --radius-btn: 8px;
        --shadow-neon: 0 0 24px rgba(139, 92, 246, 0.15);
        --sidebar-bg: #20232e;
        --input-bg: #191b24;
        --hover-bg: rgba(139, 92, 246, 0.08);
        --skeleton-from: rgba(255,255,255,0.06);
        --skeleton-to: rgba(255,255,255,0.12);
        --scrollbar-track: rgba(15, 10, 30, 0.35);
        --scrollbar-thumb: rgba(139, 92, 246, 0.38);
        --scrollbar-thumb-hover: rgba(236, 72, 153, 0.52);
        --z-player: 1020;
        --z-queue: 1030;
        --z-offcanvas: 1045;
        --z-toast: 1060;
        --z-overlay: 1070;
        --z-modal: 1080;
    }

    [data-theme="light"] {
        --bg-main: #f6f7fb;
        --bg-card: #ffffff;
        --text: #1e2030;
        --text-muted: #374151;
        --border: #e2e5ed;
        --focus-ring: #6426ba;
        --interactive-border: #788197;
        --shadow-neon: 0 2px 16px rgba(139, 92, 246, 0.08);
        --sidebar-bg: #ffffff;
        --input-bg: #f6f7fb;
        --hover-bg: rgba(139, 92, 246, 0.06);
        --skeleton-from: rgba(0,0,0,0.06);
        --skeleton-to: rgba(0,0,0,0.12);
        --scrollbar-track: rgba(139, 92, 246, 0.08);
        --scrollbar-thumb: rgba(139, 92, 246, 0.34);
        --scrollbar-thumb-hover: rgba(139, 92, 246, 0.56);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    * {
        scrollbar-width: thin;
        scrollbar-color: var(--scrollbar-thumb) transparent;
    }

    *::-webkit-scrollbar { width: 10px; height: 10px; }
    *::-webkit-scrollbar-track { background: transparent; }
    *::-webkit-scrollbar-thumb {
        background: var(--scrollbar-thumb);
        border: 3px solid transparent;
        border-radius: 999px;
        background-clip: padding-box;
    }
    *::-webkit-scrollbar-thumb:hover { background: var(--scrollbar-thumb-hover); background-clip: padding-box; }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background: var(--bg-main);
        color: var(--text);
        min-height: 100vh;
        line-height: 1.6;
        font-size: 16px;
    }

    body.auth-page {
        --bg-main: #f6f7fb;
        --bg-card: #ffffff;
        --primary: #5146d9;
        --accent: #e65f70;
        --text: #171624;
        --text-muted: #5e5b70;
        --border: #d9d9e6;
        --input-bg: #ffffff;
        --hover-bg: #eeedff;
        --gradient: #5146d9;
        --shadow-neon: none;
        background: #f4fbff;
        color: #171624;
        color-scheme: light;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        min-height: 100dvh;
        padding: max(1.5rem, env(safe-area-inset-top)) max(1rem, env(safe-area-inset-right)) max(1.5rem, env(safe-area-inset-bottom)) max(1rem, env(safe-area-inset-left));
        overflow-x: hidden;
    }

    .auth-page .auth-brand { color: #191729; }

    .auth-page .card-auth,
    .auth-page .card-auth:hover {
        background: #ffffff;
        border-color: #171624;
        box-shadow: 7px 7px 0 #171624;
    }

    .auth-page .auth-header h1,
    .auth-page .auth-field .form-label { color: #191729; }

    .auth-page .auth-header p,
    .auth-page .field-hint,
    .auth-page .auth-form-note,
    .auth-page .auth-options .form-check-label { color: #5e5b70; }

    .auth-page .auth-field .form-control {
        background: #ffffff;
        border-color: #cfd0df;
        color: #191729;
        box-shadow: none;
    }

    .auth-page .auth-field .form-control::placeholder { color: #777486; }

    .auth-page .auth-field .form-control:focus {
        background: #ffffff;
        border-color: #5146d9;
        color: #191729;
        outline: 2px solid #5146d9;
        outline-offset: 1px;
        box-shadow: none;
    }

    .auth-page .auth-field .form-control:-webkit-autofill,
    .auth-page .auth-field .form-control:-webkit-autofill:hover,
    .auth-page .auth-field .form-control:-webkit-autofill:focus {
        -webkit-text-fill-color: #191729;
        -webkit-box-shadow: 0 0 0 1000px #ffffff inset;
        transition: background-color 9999s ease-out 0s;
    }

    .auth-page .password-toggle { color: #625f72; }
    .auth-page .password-toggle:hover { background: #eeedff; color: #191729; }

    .auth-page .auth-options a,
    .auth-page .link a { color: #5146d9; }

    .auth-page .auth-options a:hover,
    .auth-page .auth-options a:focus-visible,
    .auth-page .link a:hover,
    .auth-page .link a:focus-visible { color: #3d34b8; }

    .auth-page .btn-primary {
        background: #5146d9;
        border: 2px solid #171624;
        color: #ffffff;
        box-shadow: 4px 4px 0 #171624;
        transition: background-color 180ms cubic-bezier(0.22, 1, 0.36, 1), transform 180ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 180ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .auth-page .btn-primary:hover {
        background: #e65f70;
        border-color: #171624;
        color: #171624;
        box-shadow: 2px 2px 0 #171624;
        transform: translate(2px, 2px);
    }

    .auth-page .btn-primary:active {
        box-shadow: none;
        transform: translate(4px, 4px);
    }

    .auth-page .btn-primary:focus-visible {
        outline: 3px solid #f0c44c;
        outline-offset: 2px;
    }

    .auth-page .alert-success {
        background: #eefbf4;
        border-color: #a7e3c1;
        color: #17643a;
    }

    .auth-page .alert-error {
        background: #fff1f3;
        border-color: #f4bbc4;
        color: #a11f39;
    }

    .auth-page .alert-warning {
        background: #fff8e5;
        border-color: #f0d68b;
        color: #76520d;
    }

    .auth-page .toast-msg {
        border: 2px solid #171624;
        box-shadow: 4px 4px 0 #171624;
    }

    .auth-page .toast-msg.toast-success {
        background: #eefbf4;
        border-color: #a7e3c1;
        color: #17643a;
    }

    .auth-page .toast-msg.toast-error {
        background: #fff1f3;
        border-color: #f4bbc4;
        color: #a11f39;
    }

    .auth-page { position: relative; isolation: isolate; }
    .auth-page .auth-shell { position: relative; z-index: 1; }

    .auth-decor {
        position: fixed;
        inset: 0;
        z-index: 0;
        overflow: hidden;
        pointer-events: none;
    }

    .auth-decor::before,
    .auth-decor::after {
        position: absolute;
        content: '';
        display: block;
    }

    .auth-decor::before {
        top: -9vh;
        right: -5vw;
        width: min(46vw, 680px);
        height: 37vh;
        min-height: 250px;
        background: #a9dfd0;
        transform: rotate(3deg);
        transform-origin: center;
    }

    .auth-decor::after {
        right: 12vw;
        bottom: -8vh;
        width: min(24vw, 340px);
        height: 23vh;
        min-height: 150px;
        background: #f2a0aa;
        transform: rotate(-4deg);
    }

    .auth-decor-album,
    .auth-decor-player {
        position: absolute;
        background: #ffffff;
        border: 2px solid #171624;
        border-radius: 8px;
        box-shadow: 6px 6px 0 #171624;
    }

    .auth-decor-album {
        width: 146px;
        padding: 8px;
    }

    .auth-decor-album-one {
        top: 14%;
        left: calc(50% + 360px);
        transform: rotate(7deg);
    }

    .auth-decor-album-two {
        top: 63%;
        left: calc(50% - 548px);
        transform: rotate(-8deg);
    }

    .auth-decor-art {
        position: relative;
        display: block;
        width: 100%;
        aspect-ratio: 1;
        overflow: hidden;
        border-radius: 5px;
        background: #b8d9ff;
    }

    .auth-decor-art::before,
    .auth-decor-art::after {
        position: absolute;
        content: '';
        display: block;
    }

    .auth-decor-album-one .auth-decor-art::before {
        width: 74%;
        height: 74%;
        right: -16%;
        bottom: -30%;
        border: 14px solid #5146d9;
        border-radius: 50%;
    }

    .auth-decor-album-one .auth-decor-art::after {
        width: 20%;
        height: 112%;
        top: -12%;
        left: 26%;
        background: #f0c44c;
        transform: rotate(38deg);
    }

    .auth-decor-album-two .auth-decor-art { background: #d9f0e2; }

    .auth-decor-album-two .auth-decor-art::before {
        width: 118%;
        height: 20%;
        top: 41%;
        left: -10%;
        background: #2e9b72;
        transform: rotate(-25deg);
    }

    .auth-decor-album-two .auth-decor-art::after {
        width: 42%;
        height: 42%;
        top: 22%;
        left: 30%;
        border: 8px solid #ffffff;
        border-radius: 50%;
    }

    .auth-decor-line {
        display: block;
        width: 62%;
        height: 5px;
        margin: 9px 2px 0;
        border-radius: 99px;
        background: #29263a;
    }

    .auth-decor-line.short {
        width: 38%;
        height: 4px;
        margin-top: 5px;
        margin-bottom: 1px;
        background: #9b99aa;
    }

    .auth-decor-player {
        top: 48%;
        left: calc(50% + 332px);
        display: grid;
        grid-template-columns: 38px minmax(0, 1fr) 36px;
        align-items: center;
        gap: 9px;
        width: 232px;
        padding: 10px;
    }

    .auth-decor-cover {
        position: relative;
        width: 38px;
        height: 38px;
        overflow: hidden;
        border-radius: 5px;
        background: #f5c3d2;
    }

    .auth-decor-cover::before,
    .auth-decor-cover::after {
        position: absolute;
        content: '';
        display: block;
        border-radius: 50%;
    }

    .auth-decor-cover::before {
        width: 32px;
        height: 32px;
        top: 12px;
        left: -8px;
        border: 7px solid #e85d8b;
    }

    .auth-decor-cover::after {
        width: 8px;
        height: 8px;
        top: 9px;
        right: 7px;
        background: #5146d9;
    }

    .auth-decor-copy { display: grid; gap: 5px; }
    .auth-decor-copy i { display: block; width: 92%; height: 5px; border-radius: 99px; background: #29263a; }
    .auth-decor-copy i + i { width: 58%; height: 4px; background: #9b99aa; }

    .auth-decor-bars {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 3px;
        height: 22px;
    }

    .auth-decor-bars i,
    .auth-mobile-wave i {
        display: block;
        width: 3px;
        border-radius: 99px;
        background: #5146d9;
        transform-origin: center;
    }

    .auth-decor-bars i:nth-child(1), .auth-mobile-wave i:nth-child(1) { height: 8px; }
    .auth-decor-bars i:nth-child(2), .auth-mobile-wave i:nth-child(2) { height: 15px; background: #76b8c5; }
    .auth-decor-bars i:nth-child(3), .auth-mobile-wave i:nth-child(3) { height: 20px; background: #f0c44c; }
    .auth-decor-bars i:nth-child(4), .auth-mobile-wave i:nth-child(4) { height: 12px; background: #e85d8b; }
    .auth-decor-bars i:nth-child(5), .auth-mobile-wave i:nth-child(5) { height: 7px; }

    .auth-mobile-wave { display: none; }

    @media (max-width: 1199px) {
        .auth-decor-album,
        .auth-decor-player { display: none; }
    }

    @media (max-width: 767.98px) {
        .auth-mobile-wave {
            position: absolute;
            top: 1.9rem;
            left: calc(50% + 70px);
            display: flex;
            align-items: center;
            gap: 3px;
            height: 20px;
            opacity: 0.9;
        }

        .auth-mobile-wave i:nth-child(n + 6) { display: none; }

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
        max-width: 960px;
        margin: 2rem auto;
        padding: 0 1.5rem;
    }

    .container-narrow { max-width: 520px; }

    h1, h2 {
        color: var(--text);
        font-weight: 600;
    }

    h1 { margin-bottom: 1.5rem; font-size: 2rem; }
    h2 { margin-bottom: 1rem; font-size: 1.45rem; }

    .ui-icon {
        width: 1em;
        height: 1em;
        display: inline-block;
        vertical-align: -0.125em;
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
        pointer-events: none;
    }

    .ui-icon-fill {
        fill: currentColor;
        stroke: none;
    }

    .btn-icon-label {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
    }

    /* Increase readability */
    .main-content, .sidebar, .song-list, .album-grid, .artist-grid, .playlist-layout { font-size: 1rem; }
    .song-list-header { font-size: 0.875rem; }
    .s-col-title { font-size: 1rem; }
    .s-col-artist { font-size: 0.875rem; }
    .btn, .btn-sm, .btn-primary, .btn-outline-primary { font-size: 0.9375rem; }
    .sidebar-link { font-size: 1.0625rem; }
    .mood-pill, .sort-option { font-size: 0.9375rem; }
    .song-count, .empty-sub, .stat-label { font-size: 1rem; }
    .content-heading h1 { font-size: 1.625rem; }
    .recent-card-title { font-size: 0.9375rem; }
    .recent-card-artist { font-size: 0.875rem; }
    .album-card-title { font-size: 1rem; }
    .album-card-artist { font-size: 0.875rem; }
    .playlist-card-title { font-size: 1rem; }
    .artist-card-name { font-size: 1rem; }
    .artist-card-meta { font-size: 0.875rem; }
    label { font-size: 1rem; }
    nav a, nav .user-greeting { font-size: 1rem; }
    .empty-title { font-size: 1.25rem; }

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

    .auth-shell {
        width: min(100%, 420px);
        margin: auto;
    }

    .auth-brand {
        width: fit-content;
        display: flex;
        align-items: center;
        gap: 0.625rem;
        margin: 0 auto 1rem;
        color: var(--text);
        font-size: 1rem;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-brand img {
        width: 2rem;
        height: 2rem;
        border-radius: 7px;
    }

    .auth-page .card-auth {
        max-width: none;
        padding: 0;
        border: 2px solid #171624;
        border-radius: 9px;
        box-shadow: 7px 7px 0 #171624;
    }

    .auth-page .card-auth:hover {
        border-color: #171624;
        box-shadow: 7px 7px 0 #171624;
    }

    .auth-page .card-auth .card-body { padding: 2rem; }

    .auth-header { margin-bottom: 1.5rem; }

    .auth-header h1 {
        margin: 0 0 0.375rem;
        font-size: 1.625rem;
        line-height: 1.2;
        letter-spacing: 0;
    }

    .auth-header p {
        margin: 0;
        color: var(--text-muted);
        font-size: 0.875rem;
        line-height: 1.5;
    }

    .auth-form {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .auth-page .auth-form .btn-primary { min-height: 48px; }

    .auth-field { min-width: 0; }

    .auth-field .form-label {
        margin: 0 0 0.375rem;
        color: var(--text);
        font-size: 0.875rem;
    }

    .auth-field .form-control {
        min-height: 46px;
        margin: 0;
        background: var(--input-bg);
    }

    .field-hint,
    .auth-form-note {
        margin-top: 0.375rem;
        color: var(--text-muted);
        font-size: 0.75rem;
        line-height: 1.45;
    }

    .auth-form-note { margin-top: -0.375rem; text-align: center; }

    .password-control { position: relative; }

    .password-control .form-control { padding-right: 3rem; }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 0.125rem;
        width: 2.75rem;
        height: 2.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        transform: translateY(-50%);
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--text-muted);
        cursor: pointer;
    }

    .password-toggle:hover { background: var(--hover-bg); color: var(--text); }

    .password-toggle:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: 1px;
    }

    .password-toggle .ui-icon { width: 1.125rem; height: 1.125rem; }
    .password-hide-icon { display: none; }
    .password-toggle[aria-pressed="true"] .password-show-icon { display: none; }
    .password-toggle[aria-pressed="true"] .password-hide-icon { display: block; }

    .auth-options {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        font-size: 0.8125rem;
    }

    .auth-options .form-check {
        min-height: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin: 0;
        padding: 0;
    }

    .auth-options .form-check-input {
        flex: 0 0 auto;
        width: 1rem;
        height: 1rem;
        margin: 0;
    }

    .auth-options .form-check-label { margin: 0; color: var(--text-muted); font-size: inherit; }
    .auth-options a { color: var(--primary); font-weight: 500; text-decoration: none; }
    .auth-options a:hover, .auth-options a:focus-visible { color: var(--accent); text-decoration: underline; }

    .auth-page .link { margin: 1.25rem 0 0; }

    @media (max-width: 420px) {
        .auth-page { padding-inline: 0.75rem; }
        .auth-page .card-auth { box-shadow: 5px 5px 0 #171624; }
        .auth-page .card-auth:hover { box-shadow: 5px 5px 0 #171624; }
        .auth-page .card-auth .card-body { padding: 1.375rem; }
        .auth-header { margin-bottom: 1.25rem; }
        .auth-header h1 { font-size: 1.5rem; }
        .auth-page-register .auth-form { gap: 0.875rem; }
    }

    /* Forms */
    label {
        display: block;
        margin-bottom: 0.4rem;
        font-size: 0.9375rem;
        font-weight: 500;
        color: var(--text-muted);
    }

    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="file"],
    select {
        width: 100%;
        padding: 0.85rem 1.1rem;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-btn);
        background: var(--bg-main);
        color: var(--text);
        font-family: inherit;
        font-size: 1rem;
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
        padding: 0.75rem 1.375rem;
        background: var(--gradient);
        color: #fff;
        border: none;
        border-radius: var(--radius-btn);
        font-family: inherit;
        font-size: 0.9375rem;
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
        width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: transform 0.2s, color 0.2s;
    }

    .fav-btn.active { color: var(--accent); }
    .fav-btn:not(.active) { color: var(--border); }
    .fav-btn:hover {
        color: var(--accent);
        transform: scale(1.15);
    }

    /* Playlist */
    .playlist-layout { display: grid; grid-template-columns: 300px 1fr; gap: 1.5rem; align-items: start; }
    .playlist-sidebar-card {
        background: var(--bg-card); border: 1px solid var(--border);
        border-radius: var(--radius-card); overflow: hidden;
    }
    .playlist-sidebar-header {
        display: flex; justify-content: space-between; align-items: center;
        padding: 1.25rem 1.25rem 0.75rem;
    }
    .playlist-sidebar-title { font-size: 0.9375rem; font-weight: 700; color: var(--text); margin: 0; }
    .playlist-sidebar-count {
        font-size: 0.75rem; color: var(--text-muted); background: var(--hover-bg);
        padding: 2px 10px; border-radius: 99px; font-weight: 500;
    }
    .playlist-create-row {
        display: flex; gap: 0.5rem; padding: 0 1.25rem 1rem;
    }
    .playlist-create-row input { margin-bottom: 0; }
    .playlist-create-btn { padding: 0.6rem 1rem; font-size: 1.2rem; line-height: 1; }
    .playlist-empty-sidebar, .playlist-detail-empty {
        display: flex; flex-direction: column; align-items: center; padding: 2rem 1rem;
        color: var(--text-muted); font-size: 0.875rem; gap: 0.5rem;
    }
    .playlist-empty-sidebar p, .playlist-detail-empty p { margin: 0; }
    .playlist-empty-icon { font-size: 2rem; opacity: 0.5; }
    .playlist-detail-empty-state {
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        padding: 4rem 2rem; text-align: center; color: var(--text-muted);
    }
    .playlist-detail-empty-state h3 { font-size: 1.1rem; font-weight: 600; color: var(--text); margin: 0.75rem 0 0.25rem; }
    .playlist-detail-empty-state p { font-size: 0.875rem; margin: 0; }

    .playlist-list { display: flex; flex-direction: column; }
    .playlist-item {
        display: flex; align-items: center; gap: 0.75rem;
        padding: 0.7rem 1.25rem; text-decoration: none;
        color: var(--text); border-left: 3px solid transparent;
        transition: background 0.15s, border-color 0.15s;
    }
    .playlist-item:hover { background: var(--hover-bg); }
    .playlist-item.active {
        background: rgba(139, 92, 246, 0.1); border-left-color: var(--primary);
    }
    .playlist-item-art {
        width: 42px; min-width: 42px; height: 42px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.8rem; color: #fff; flex-shrink: 0;
    }
    .playlist-item-info { display: flex; flex-direction: column; min-width: 0; }
    .playlist-item-name { font-size: 0.875rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .playlist-item-count { font-size: 0.75rem; color: var(--text-muted); }

    .playlist-detail-header {
        display: flex; gap: 1.25rem; padding: 1.5rem;
        background: var(--bg-card); border: 1px solid var(--border);
        border-radius: var(--radius-card); margin-bottom: 1.25rem; align-items: flex-start;
    }
    .playlist-detail-cover {
        width: 120px; min-width: 120px; height: 120px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 2rem; color: #fff;
    }
    .playlist-detail-info { flex: 1; min-width: 0; }
    .playlist-detail-name-row { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem; }
    .playlist-detail-name { font-size: 1.25rem; font-weight: 700; color: var(--text); margin: 0; }
    .playlist-rename-btn {
        background: none; border: none; color: var(--text-muted); cursor: pointer;
        padding: 4px; border-radius: 4px; line-height: 1; transition: color 0.15s, background 0.15s;
    }
    .playlist-rename-btn:hover { color: var(--primary); background: var(--hover-bg); }
    .playlist-detail-meta { font-size: 0.875rem; color: var(--text-muted); display: block; margin-bottom: 0.75rem; }
    .playlist-rename-form { margin-bottom: 0.75rem; }
    .playlist-detail-actions { display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.75rem; }
    .playlist-cover-form { }
    .playlist-cover-label {
        font-size: 0.8125rem; color: var(--primary); cursor: pointer; font-weight: 500;
        transition: color 0.15s;
    }
    .playlist-cover-label:hover { color: var(--accent); }
    .playlist-cover-remove {
        background: none; border: none; font-size: 0.8125rem; color: var(--text-muted);
        cursor: pointer; padding: 0; transition: color 0.15s;
    }
    .playlist-cover-remove:hover { color: #ef4444; }

    .playlist-add-form { margin-bottom: 1.25rem; }
    .playlist-add-row { display: flex; gap: 0.5rem; }
    .playlist-add-row select { margin-bottom: 0; }
    .playlist-add-btn { padding: 0.6rem 1.25rem; white-space: nowrap; }

    .playlist-song-list .song-row { display: flex; gap: 0.75rem; align-items: center; }
    .playlist-song-list .song-row .song-art { margin-right: 0; }
    .song-row-num { width: 20px; min-width: 20px; font-size: 0.8125rem; color: var(--text-muted); text-align: center; }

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

    .btn-cancel {
        display: inline-block; padding: 0.4rem 0.875rem;
        background: var(--border); color: var(--text);
        border: 1px solid var(--border); border-radius: var(--radius-btn);
        font-family: inherit; font-size: 0.8125rem; font-weight: 600;
        cursor: pointer; text-decoration: none; transition: background 0.2s;
    }
    .btn-cancel:hover { background: rgba(139,92,246,0.15); }

    .btn-sm { padding: 0.4rem 0.875rem; font-size: 0.85rem; }

    .admin-song-art {
        display: inline-flex; width: 32px; height: 32px; border-radius: 4px;
        align-items: center; justify-content: center;
        font-size: 0.65rem; font-weight: 700; color: #fff;
    }

    .song-row {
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
        min-width: 40px; height: 40px; padding: 0 0.875rem;
        border: 1px solid var(--border); border-radius: var(--radius-btn);
        background: var(--bg-card); color: var(--text); text-decoration: none;
        font-size: 0.9375rem; font-weight: 500;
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

    .app-layout { display: flex; height: 100vh; overflow: hidden; padding-bottom: 120px; }

    .sidebar {
        width: 240px; min-width: 240px; background: #120d24;
        display: flex; flex-direction: column; padding: 1.5rem 1rem;
        border-right: 1px solid #2d1f4e; overflow-y: auto;
        scrollbar-gutter: stable;
    }

    .sidebar-brand {
        font-weight: 700; font-size: 1.5rem; margin-bottom: 2rem; padding: 0 0.75rem;
        background: var(--gradient); -webkit-background-clip: text;
        -webkit-text-fill-color: transparent; background-clip: text;
    }

    .sidebar-nav { display: flex; flex-direction: column; gap: 0.375rem; }

    .sidebar-link {
        display: flex; align-items: center; gap: 0.75rem;
        min-height: 46px; padding: 0 18px; border-radius: 8px;
        color: var(--text-muted); text-decoration: none; font-size: 1rem;
        font-weight: 500; line-height: 1; border: 1px solid transparent;
        transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease;
    }

    .sidebar-link:hover {
        color: var(--text);
        background: rgba(139, 92, 246, 0.12);
        border-color: rgba(139, 92, 246, 0.18);
    }

    .sidebar-link.active {
        color: #e2e8f0;
        background: rgba(139, 92, 246, 0.26);
        border-color: rgba(139, 92, 246, 0.32);
    }

    .sidebar-link-icon {
        width: 18px;
        height: 18px;
        flex: 0 0 18px;
        fill: currentColor;
        opacity: 0.88;
        transform: translateY(0);
    }

    .sidebar-user {
        margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border);
        display: flex; align-items: center; gap: 0.75rem; padding: 1.5rem 0.75rem 0;
    }

    .sidebar-avatar {
        width: 44px; min-width: 44px; height: 44px; border-radius: 50%;
        background: linear-gradient(135deg, #8b5cf6, #ec4899);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: #fff; font-size: 1.1rem;
    }

    .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }

    .sidebar-username { color: #e2e8f0; font-size: 1.05rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px; }

    .sidebar-role {
        display: inline-block; background: #2d1f4e; color: #8b5cf6;
        font-size: 0.8125rem; padding: 3px 12px; border-radius: 99px;
        align-self: flex-start; margin-top: 2px;
    }

    .sidebar-logout {
        appearance: none; border: 0; background: transparent; padding: 0;
        font-family: inherit; text-align: left; cursor: pointer;
        color: var(--text-muted); font-size: 0.8rem; text-decoration: none;
        font-weight: 500; margin-top: 2px; transition: color 0.2s;
    }

    .sidebar-logout:hover { color: #ec4899; }
    .sidebar-logout-form { margin: 0; line-height: 1; }

    .main-content {
        flex: 1; overflow-y: auto; padding: 2rem 2.5rem 3rem;
        min-width: 0;
        scrollbar-gutter: stable;
        transition: opacity 0.16s ease;
    }

    .is-soft-navigating .main-content {
        opacity: 0.55;
        pointer-events: none;
    }

    button.is-submitting,
    input[type="submit"].is-submitting {
        cursor: wait;
        opacity: 0.72;
    }

    button.is-submitting::after {
        content: '';
        display: inline-block;
        width: 0.85em;
        height: 0.85em;
        margin-left: 0.55em;
        border: 2px solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        vertical-align: -0.1em;
        animation: submitSpin 0.7s linear infinite;
    }

    @keyframes submitSpin { to { transform: rotate(360deg); } }

    /* ── Heading ── */

    .content-heading { display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 16px; }

    .content-heading h1 { margin: 0; font-size: 1.75rem; font-weight: 700; }

    .song-count { color: var(--text-muted); font-size: 1rem; }

    /* ── Tags ── */

    .song-tags { display: flex; gap: 6px; margin-top: 4px; flex-wrap: wrap; }

    .tag { background: #2d1f4e; color: #8b5cf6; font-size: 0.75rem; padding: 3px 10px; border-radius: 99px; white-space: nowrap; }

    /* ── Empty State ── */

    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 4rem 1rem; text-align: center; }

    .empty-icon { font-size: 3.5rem; margin-bottom: 1rem; }

    .empty-title { font-size: 1.375rem; font-weight: 600; color: var(--text); }

    .empty-sub { font-size: 1rem; color: var(--text-muted); margin-top: 0.25rem; }

    /* ── Search (pill) ── */

    .search-wrapper {
        display: flex; align-items: center; gap: 12px;
        width: 100%; max-width: 480px; margin-bottom: 24px;
        background: #1a1033; border: 1px solid #2d1f4e;
        border-radius: 999px; padding: 0 6px 0 18px; overflow: hidden;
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
        color: var(--text-muted); font-size: 15px; line-height: 1; opacity: 0.6;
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

    .search-input::placeholder { color: var(--text-muted); font-size: 0.875rem; }

    .autocomplete-wrap { position: relative; max-width: 480px; }
    .autocomplete-dropdown {
        position: absolute; top: calc(100% + 4px); left: 0; right: 0;
        background: #1a1033; border: 1px solid #2d1f4e; border-radius: 12px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.5); z-index: 999;
        overflow: hidden; display: none;
    }
    .autocomplete-dropdown.show { display: block; }
    .autocomplete-item {
        display: flex; align-items: center; gap: 0.75rem;
        padding: 0.625rem 1rem; cursor: pointer;
        transition: background 0.15s; text-decoration: none; color: var(--text);
    }
    .autocomplete-item:hover, .autocomplete-item.highlighted { background: rgba(139, 92, 246, 0.12); }
    .autocomplete-item-title { font-size: 0.875rem; font-weight: 500; }
    .autocomplete-item-artist { font-size: 0.75rem; color: var(--text-muted); }
    .autocomplete-item-album { font-size: 0.7rem; color: var(--text-muted); margin-left: auto; }
    .autocomplete-empty { padding: 1rem; text-align: center; color: var(--text-muted); font-size: 0.8125rem; }
    [data-theme="light"] .autocomplete-dropdown { background: #ffffff; border-color: #e2e0ea; }

    /* ── Playlist drag-and-drop ── */
    .drag-handle { cursor: grab; color: var(--text-muted); font-size: 1.1rem; user-select: none; padding: 0 4px; }
    .song-row.dragging { opacity: 0.4; }
    .playlist-remove-btn { background: none; border: none; color: #f87171; cursor: pointer; font-size: 0.9rem; padding: 4px 6px; border-radius: 4px; transition: background 0.15s; }
    .playlist-remove-btn:hover { background: rgba(248,113,113,0.12); }
    .play-all-btn { }
    [data-theme="light"] .drag-handle { color: var(--text-muted); }

    /* ── User detail page ── */
    .detail-avatar {
        width: 64px; height: 64px; border-radius: 50%;
        background: var(--gradient); display: flex; align-items: center;
        justify-content: center; font-weight: 700; color: #fff;
        font-size: 1.3rem; flex-shrink: 0;
    }
    .detail-subtitle { font-size: 0.9375rem; color: var(--text-muted); margin-top: 2px; }
    .detail-info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; }
    .detail-info-item {
        background: var(--bg-card); border: 1px solid var(--border);
        border-radius: var(--radius-btn); padding: 1rem 1.25rem;
        display: flex; flex-direction: column; gap: 0.25rem;
    }
    .detail-info-label { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; }
    .detail-info-value { font-size: 1.05rem; font-weight: 600; color: var(--text); }
    .detail-card { }
    .detail-card .card-body { padding: 0; }
    .detail-card-header {
        display: flex; justify-content: space-between; align-items: center;
        padding: 1rem 1.25rem; border-bottom: 1px solid var(--border);
        font-weight: 600; font-size: 0.9375rem; color: var(--text);
    }
    .detail-card-count {
        font-size: 0.75rem; color: var(--text-muted); background: var(--hover-bg);
        padding: 2px 10px; border-radius: 99px; font-weight: 500;
    }
    .detail-list { list-style: none; padding: 0; margin: 0; }
    .detail-list-item {
        display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1.25rem;
        border-bottom: 1px solid var(--border); transition: background 0.15s;
    }
    .detail-list-item:last-child { border-bottom: none; }
    .detail-list-item:hover { background: var(--hover-bg); }
    .detail-list-icon {
        width: 36px; min-width: 36px; height: 36px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.9rem; flex-shrink: 0;
    }
    .song-icon { background: rgba(139,92,246,0.15); }
    .playlist-icon { background: rgba(236,72,153,0.15); }
    .heart-icon { background: rgba(248,113,113,0.15); }
    .detail-list-text { display: flex; flex-direction: column; min-width: 0; }
    .detail-list-title { font-size: 0.875rem; font-weight: 500; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .detail-list-sub { font-size: 0.8125rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .detail-table-wrap { border-radius: 0 0 var(--radius-card) var(--radius-card); overflow: hidden; }
    .detail-table { width: 100%; border-collapse: collapse; }
    .detail-table th {
        text-align: left; padding: 0.625rem 1.25rem; font-size: 0.75rem;
        color: var(--text-muted); font-weight: 600; text-transform: uppercase;
        letter-spacing: 0.04em; background: rgba(139,92,246,0.06);
        border-bottom: 1px solid var(--border);
    }
    .detail-table td {
        padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border);
        font-size: 0.875rem; color: var(--text); vertical-align: middle;
    }
    .detail-table tr:last-child td { border-bottom: none; }
    .detail-table tr:hover td { background: var(--hover-bg); }
    .detail-table-title { font-weight: 500; }
    .play-count-badge {
        display: inline-block; background: rgba(139,92,246,0.12);
        color: var(--primary); font-size: 0.75rem; font-weight: 600;
        padding: 2px 8px; border-radius: 99px; min-width: 28px; text-align: center;
    }
    @media (max-width: 767.98px) {
        .detail-info-grid { grid-template-columns: repeat(2, 1fr); }
        .detail-avatar { width: 48px; height: 48px; font-size: 1rem; }
    }
    @media (max-width: 480px) {
        .detail-info-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
        .search-wrapper { max-width: 100%; }
        .autocomplete-wrap { max-width: 100%; }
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
        display: flex; align-items: center; padding: 14px 16px;
        min-height: 64px; border-radius: var(--radius-btn);
        transition: background 0.15s; gap: 1rem;
    }

    .song-row:hover { background: var(--bg-card); }

    .s-col-num {
        width: 36px; min-width: 36px; font-size: 0.875rem;
        color: var(--text-muted); text-align: right; white-space: nowrap;
    }

    .s-col-title {
        flex: 1; min-width: 0;
        display: flex; flex-direction: column;
    }

    .s-col-dur { width: 56px; min-width: 56px; text-align: center; font-size: 0.8125rem; color: var(--text-muted); }

    .song-title {
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        font-size: 1rem; font-weight: 500; color: var(--text);
        line-height: 1.4;
    }

    .song-artist {
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        font-size: 0.875rem; color: var(--text-muted); margin-top: 2px;
        line-height: 1.3;
    }

    .artist-link { color: inherit; text-decoration: none; }
    .artist-link:hover { color: var(--accent); text-decoration: underline; }

    .play-count { font-size: 0.8125rem; color: var(--text-muted); margin-left: 8px; }

    .s-col-fav {
        width: 40px; min-width: 40px; text-align: center;
    }

    .fav-btn:not(.active) { color: var(--text-muted); }

    .fav-btn:hover { color: #ec4899; transform: scale(1.15); }

    .s-col-play {
        min-width: 0; display: flex; align-items: center;
    }

    .s-col-del { width: 32px; min-width: 32px; text-align: center; }

    .song-del-btn {
        background: none; border: none; color: var(--text-muted); font-size: 0.9rem;
        cursor: pointer; width: 30px; height: 30px; padding: 0; line-height: 1;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 50%; transition: color 0.15s, background 0.15s;
    }
    .song-del-btn:hover { color: #ef4444; background: rgba(248, 113, 113, 0.12); }

    .s-col-dl { width: 32px; min-width: 32px; text-align: center; }
    .song-dl-btn {
        color: var(--text-muted); font-size: 0.95rem; text-decoration: none;
        width: 30px; height: 30px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center; line-height: 1;
        transition: color 0.15s, background 0.15s;
    }
    .song-dl-btn:hover { color: var(--accent); background: rgba(236, 72, 153, 0.1); }

    .s-col-sh { width: 32px; min-width: 32px; text-align: center; }
    .song-share-btn {
        background: none; border: none; color: var(--text-muted); font-size: 0.95rem;
        cursor: pointer; width: 30px; height: 30px; padding: 0; line-height: 1;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 50%; transition: color 0.15s, background 0.15s;
    }
    .song-share-btn:hover { color: var(--accent); background: rgba(236, 72, 153, 0.1); }

    .s-col-q { width: 32px; min-width: 32px; text-align: center; }
    .queue-add-btn {
        background: none; border: 1px solid var(--border); color: var(--text-muted);
        width: 26px; height: 26px; border-radius: 50%; font-size: 0.95rem;
        font-weight: 600; cursor: pointer; line-height: 1; transition: all 0.15s;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .queue-add-btn:hover { color: var(--primary); border-color: var(--primary); }

    .recent-section { }
    .recent-horizontal { display: flex; gap: 0.85rem; overflow-x: auto; padding-bottom: 4px; }
    .recent-horizontal::-webkit-scrollbar { height: 4px; }
    .recent-horizontal::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }
    .recent-card {
        flex-shrink: 0; width: 160px; cursor: pointer; padding: 0.6rem; border-radius: 10px;
        background: var(--bg-card); border: 1px solid var(--border); transition: background 0.15s;
    }
    .recent-card:hover { background: var(--hover-bg); }
    .recent-card-art { width: 100%; aspect-ratio: 1; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.4rem; color: #fff; margin-bottom: 6px; }
    .recent-card-title { font-size: 0.875rem; font-weight: 600; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text); }
    .recent-card-artist { font-size: 0.8rem; color: var(--text-muted); display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .s-col-play audio { height: 32px; width: 140px; }

    .song-list-header .s-col-num,
    .song-list-header .s-col-art,
    .song-list-header .s-col-title,
    .song-list-header .s-col-dur { color: var(--text-muted); }

    /* ── Mood bar ── */

    .mood-bar { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; }

    .mood-pill {
        display: inline-block; padding: 6px 16px; border-radius: 999px;
        background: #1a1033; color: var(--text-muted); border: 1px solid #2d1f4e;
        font-size: 0.875rem; font-weight: 500; text-decoration: none;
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
        display: inline-block; padding: 5px 14px; border-radius: 999px;
        background: transparent; color: var(--text-muted); border: 1px solid var(--border);
        font-size: 0.85rem; font-weight: 500; text-decoration: none;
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
        display: flex; align-items: center; justify-content: center;
        min-height: 46px; padding: 0 18px; border-radius: 8px; margin-bottom: 10px;
        background: var(--gradient); color: #fff; text-decoration: none;
        font-size: 0.9375rem; font-weight: 600; text-align: center;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .sidebar-upload-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 20px rgba(236, 72, 153, 0.35); }

    /* ── Song art (cover) ── */

    .s-col-art { width: 48px; min-width: 48px; display: flex; align-items: center; }

    .song-art {
        width: 46px; height: 46px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem; font-weight: 700; color: #fff;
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
        width: 84px; height: 84px; border-radius: 50%;
        background: var(--gradient); display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: #fff; font-size: 2rem; margin-bottom: 1rem;
    }

    .profile-info-card h2 { color: var(--text); font-size: 1.25rem; font-weight: 600; margin: 0 0 0.25rem; }

    .profile-email { color: var(--text); font-size: 0.875rem; margin-bottom: 0.5rem; }

    .profile-joined { color: var(--text); font-size: 0.75rem; margin-top: 0.75rem; }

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

    [data-theme="light"] .search-wrapper { background: var(--bg-card); border-color: var(--border); }
    [data-theme="light"] .search-input { background: transparent; }

    [data-theme="light"] .mood-pill { background: var(--bg-card); }

    [data-theme="light"] .page-link { background: var(--bg-card); }

    [data-theme="light"] .song-row.playing { background: rgba(139,92,246,0.08); }

    [data-theme="light"] audio { filter: none; }

    [data-theme="light"] .sidebar-username { color: var(--text); }

    [data-theme="light"] .song-row:hover { background: var(--hover-bg); }

    [data-theme="light"] .text-muted { color: #374151 !important; }

    [data-theme="light"] .table-dark {
        --bs-table-color: var(--text) !important;
        --bs-table-bg: var(--bg-card) !important;
        --bs-table-border-color: var(--border) !important;
        --bs-table-hover-bg: var(--hover-bg) !important;
    }

    [data-theme="light"] .table-dark thead th {
        color: var(--text);
        border-bottom-color: var(--border);
    }

    [data-theme="light"] .table { color: var(--text); }
    [data-theme="light"] .table-dark { --bs-table-color: var(--text); --bs-table-hover-color: var(--text); }
    [data-theme="light"] .table-dark thead th { color: var(--text-muted); }
    [data-theme="light"] th { background: rgba(139, 92, 246, 0.06); color: var(--text); }
    [data-theme="light"] td { color: var(--text); }
    [data-theme="light"] .table-responsive { background: var(--bg-card); }

    /* ── Theme toggle ── */

    .theme-toggle {
        display: flex; align-items: center; gap: 8px; min-height: 42px; padding: 0 18px; margin-top: 4px;
        background: transparent; color: var(--text-muted); border: 1px solid var(--border);
        border-radius: 8px; font-size: 0.8rem; font-weight: 500; cursor: pointer;
        transition: background 0.2s, color 0.2s, border-color 0.2s; width: 100%;
    }

    .theme-toggle:hover { border-color: var(--primary); color: var(--text); }

    /* ── Toast ── */

    .toast-container {
        position: fixed; top: 20px; right: 20px; z-index: var(--z-toast);
        display: flex; flex-direction: column; gap: 8px; pointer-events: none;
    }

    .toast-msg {
        pointer-events: auto; padding: 12px 20px; border-radius: var(--radius-btn);
        font-size: 0.875rem; font-weight: 500; box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        animation: toastIn 0.3s ease, toastOut 0.3s ease 3.7s forwards;
        max-width: 360px; cursor: pointer;
    }

    .toast-msg.toast-success { background: rgba(139,92,246,0.95); color: #fff; }

    .toast-msg.toast-error { background: rgba(236,72,153,0.95); color: #fff; }

    .toast-msg.dismissed { animation: toastOut 0.25s ease forwards; pointer-events: none; }

    @keyframes toastIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    @keyframes toastOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }

    /* ── Now-playing overlay ── */
    .now-playing-overlay {
        position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: var(--z-overlay);
        display: flex; align-items: center; justify-content: center;
    }
    .np-backdrop {
        position: absolute; inset: 0; background: rgba(15,10,30,0.92);
        backdrop-filter: blur(8px);
    }
    .np-content {
        position: relative; z-index: 1; width: 100%; max-width: 900px;
        height: 100%; max-height: 700px; display: flex; flex-direction: column;
        padding: 1.5rem;
    }
    .np-top { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
    .np-close-btn { font-size: 1.5rem; padding: 0; }
    .np-now-label { font-size: 0.9rem; color: var(--text-muted); font-weight: 500; }
    .np-body { flex: 1; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2rem; overflow: hidden; align-items: center; }
    .np-art-section { display: flex; justify-content: center; }
    .np-art-wrap {
        width: 250px; height: 250px; border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 4.5rem; font-weight: 700; color: #fff;
        box-shadow: 0 8px 40px rgba(0,0,0,0.5);
        transition: background 0.5s;
    }
    .np-art { font-size: 4.5rem; font-weight: 700; color: #fff; width: 100%; height: 100%; display: block; border-radius: inherit; }
    .np-info-section { display: flex; flex-direction: column; gap: 1.25rem; }
    .np-title { font-size: 1.75rem; font-weight: 700; line-height: 1.2; }
    .np-artist { font-size: 1.15rem; color: var(--text-muted); }
    .np-progress-wrap { display: flex; align-items: center; gap: 0.75rem; }
    .np-time { font-size: 0.9rem; color: var(--text-muted); min-width: 45px; text-align: center; font-variant-numeric: tabular-nums; }
    .np-progress { flex: 1; height: 7px; background: var(--border); border-radius: 3px; cursor: pointer; position: relative; }
    .np-progress-filled { height: 100%; background: var(--gradient); border-radius: 3px; width: 0; }
    .np-controls { display: flex; align-items: center; gap: 1.2rem; }
    .np-btn-lg { font-size: 1.8rem; }
    .np-play-btn { width: 54px; height: 54px; border-radius: 50%; background: var(--text); color: var(--bg-main); display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; }
    .np-play-btn:hover { background: var(--text); color: var(--bg-main); }
    .np-volume-wrap { display: flex; align-items: center; gap: 0.6rem; }
    .np-volume-slider { width: 110px; height: 5px; background: var(--border); border-radius: 3px; cursor: pointer; position: relative; }
    .np-volume-filled { height: 100%; background: var(--text); border-radius: 3px; }
    .np-queue-section { height: 100%; overflow: hidden; display: flex; flex-direction: column; }
    .np-queue-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; font-size: 0.8rem; color: var(--text-muted); font-weight: 500; }

    .np-lyrics-section { max-height: 0; overflow-y: auto; transition: max-height 0.3s ease, opacity 0.3s ease; opacity: 0; }
    .np-lyrics-section.open { max-height: 320px; opacity: 1; margin: 1rem 0; }
    .np-lyrics-content { white-space: pre-wrap; font-size: 0.9375rem; line-height: 1.7; color: var(--text-muted); padding: 0.5rem 0; }
    .np-queue-count { font-size: 0.8125rem; }
    .np-queue-list { flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
    .np-queue-item {
        display: flex; align-items: center; gap: 0.5rem; padding: 0.6rem 0.85rem;
        border-radius: 8px; cursor: pointer; transition: background 0.12s;
        font-size: 0.875rem;
    }
    .np-queue-item:hover { background: var(--hover-bg); }
    .np-queue-item-title { font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; }
    .np-queue-item-artist { color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px; font-size: 0.8125rem; }
    .np-queue-item-remove { font-size: 0.8125rem; padding: 2px; flex-shrink: 0; background: none; border: none; color: var(--text-muted); cursor: pointer; }

    @media (max-width: 768px) {
        .np-content { max-height: none; padding: 1rem; }
        .np-body { grid-template-columns: 1fr; gap: 1.5rem; }
        .np-art-wrap { width: 180px; height: 180px; font-size: 3rem; }
        .np-art { font-size: 3rem; width: 100%; height: 100%; }
        .np-queue-section { display: none; }
    }

    [data-theme="light"] .np-backdrop { background: rgba(248,247,252,0.95); }
    [data-theme="light"] .np-play-btn { background: var(--text); color: var(--bg-card); }
    [data-theme="light"] .np-play-btn:hover { background: var(--text); color: var(--bg-card); }

    /* ── Help modal ── */
    .help-modal {
        position: fixed; top: 50%; left: 50%; transform: translate(-50%,-50%);
        z-index: var(--z-modal); display: none;
    }
    .help-modal.show { display: block; }
    .help-modal-backdrop {
        position: fixed; inset: 0; z-index: calc(var(--z-modal) - 1);
        background: rgba(15,10,30,0.7); display: none;
    }
    .help-modal-backdrop.show { display: block; }
    .help-modal-content {
        background: var(--bg-card); border: 1px solid var(--border);
        border-radius: var(--radius-card); padding: 1.5rem 2rem;
        box-shadow: 0 8px 48px rgba(0,0,0,0.6);
        min-width: 320px;
    }
    .help-grid {
        display: grid; grid-template-columns: auto 1fr; gap: 8px 24px;
        align-items: center;
    }
    .help-key {
        display: inline-block; padding: 3px 10px; border-radius: 6px;
        background: rgba(139,92,246,0.12); color: var(--primary);
        font-size: 0.8rem; font-weight: 600; font-family: monospace;
        text-align: center; min-width: 48px;
    }
    .help-action { font-size: 0.875rem; color: var(--text); }

    /* ── Batch upload ── */
    .drop-zone {
        border: 2px dashed var(--border); border-radius: var(--radius-card);
        padding: 2.5rem 1.5rem; text-align: center; cursor: pointer;
        transition: border-color 0.3s, background 0.3s;
    }
    .drop-zone:hover, .drop-zone.drag-over { border-color: var(--primary); background: var(--hover-bg); }
    .drop-zone-icon { color: var(--text-muted); margin-bottom: 0.75rem; }
    .drop-zone-text { font-weight: 500; font-size: 0.9375rem; color: var(--text); }
    .drop-zone-hint { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem; }
    [data-theme="light"] .drop-zone { background: var(--bg-card); }
    .file-input-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }

    /* ── Context menu ── */
    .ctx-menu {
        position: fixed; z-index: var(--z-modal); background: var(--bg-card);
        border: 1px solid var(--border); border-radius: var(--radius-btn);
        box-shadow: 0 8px 32px rgba(0,0,0,0.5); padding: 4px 0;
        min-width: 180px; display: none;
    }
    .ctx-menu.show { display: block; }
    .ctx-item {
        display: block; width: 100%; padding: 8px 16px;
        background: none; border: none; color: var(--text);
        font-size: 0.8125rem; text-align: left; cursor: pointer;
        font-family: inherit; transition: background 0.12s;
    }
    .ctx-item:hover { background: var(--hover-bg); }
    .ctx-item.danger { color: #f87171; }
    .ctx-divider { height: 1px; background: var(--border); margin: 4px 0; }
    .ctx-submenu { position: relative; }
    .ctx-submenu::after { content: '>'; position: absolute; right: 12px; color: var(--text-muted); }
    .ctx-submenu-wrap {
        display: none; position: absolute; left: 100%; top: -4px;
        background: var(--bg-card); border: 1px solid var(--border);
        border-radius: var(--radius-btn); box-shadow: 0 8px 32px rgba(0,0,0,0.5);
        padding: 4px 0; min-width: 160px;
    }
    .ctx-submenu:hover > .ctx-submenu-wrap { display: block; }
    [data-theme="light"] .ctx-menu { background: #fff; }

    /* ── Skeleton ── */

    .skeleton { display: flex; flex-direction: column; gap: 12px; padding: 12px 0; }

    /* Hero carousel */
    .hero-carousel { position: relative; margin-bottom: 1.5rem; border-radius: 12px; overflow: hidden; }
    .hero-track { display: flex; transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1); }
    .hero-slide {
        min-width: 100%; height: 220px; background-size: cover; background-position: center;
        display: flex; align-items: flex-end; text-decoration: none; position: relative;
    }
    .hero-overlay {
        position: absolute; inset: 0;
        background: linear-gradient(to top, rgba(15,10,26,0.95) 0%, rgba(15,10,26,0.3) 50%, rgba(15,10,26,0.1) 100%);
    }
    .hero-info { position: relative; z-index: 1; padding: 1.5rem; display: flex; flex-direction: column; gap: 4px; }
    .hero-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: var(--accent); font-weight: 600; }
    .hero-title { font-size: 1.25rem; font-weight: 700; color: #fff; }
    .hero-artist { font-size: 0.85rem; color: rgba(255,255,255,0.7); }
    .hero-dots { position: absolute; bottom: 1rem; right: 1.5rem; display: flex; gap: 6px; }
    .hero-dot { width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.3); cursor: pointer; transition: background 0.3s, transform 0.3s; }
    .hero-dot.active { background: var(--accent); transform: scale(1.3); }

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
        color: #f87171; font-size: 0.75rem; line-height: 1.4; margin: 0.375rem 0 0;
        display: none;
    }

    .field-error.visible { display: block; }

    input.error { border-color: #f87171; }

    /* ── Bottom navigation (mobile) ── */
    .bottom-nav { display: none; }
    .sidebar-toggle { display: none; }

    .offcanvas {
        --bs-offcanvas-width: 280px;
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: var(--z-offcanvas);
        display: flex;
        flex-direction: column;
        width: var(--bs-offcanvas-width);
        max-width: 100%;
        visibility: hidden;
        transform: translateX(-100%);
        transition: transform 0.3s ease-in-out, visibility 0.3s ease-in-out;
    }
    .offcanvas.show,
    .offcanvas.showing {
        visibility: visible;
        transform: none;
    }
    .offcanvas.hiding {
        visibility: visible;
    }
    @media (min-width: 768px) {
        .d-md-none { display: none !important; }
        .offcanvas.d-md-none { display: none !important; }
    }
    .offcanvas .sidebar-avatar { width: 36px; min-width: 36px; height: 36px; font-size: 0.875rem; }
    .offcanvas .sidebar-username { font-size: 0.875rem; max-width: 180px; }
    .offcanvas .sidebar-user { padding: 1rem; margin: 0; border: none; background: none; }
    .offcanvas .sidebar-link { font-size: 0.9375rem; }
    .offcanvas .sidebar-nav hr { margin: 1rem 0; }

    @media (max-width: 768px) {
        .sidebar { display: none; }
        .sidebar-toggle { display: block; }
        .bottom-nav {
            display: flex; position: fixed; bottom: 60px; left: 0; right: 0;
            height: 56px; background: var(--bg-card); border-top: 1px solid var(--border);
            z-index: 998; align-items: center; justify-content: space-around;
            padding: 0 0.25rem;
        }
        .bottom-nav-link {
            display: flex; flex-direction: column; align-items: center; gap: 2px;
            text-decoration: none; color: var(--text-muted); font-size: 0.6rem;
            padding: 6px 8px; border-radius: 8px; transition: color 0.2s;
            min-width: 0;
        }
        .bottom-nav-link.active { color: var(--primary); }
        .bottom-nav-link span { line-height: 1; }
        .app-layout { flex-direction: column; padding-bottom: calc(86px + 56px); height: auto; min-height: 100vh; }
        .main-content { padding: 1rem 1rem calc(60px + 56px + 1rem); }
        .song-list-header { display: none; }
        .song-row { flex-wrap: wrap; gap: 0.5rem; }
        .s-col-title { width: calc(100% - 80px); }
        .s-col-play { width: 100%; padding-left: 36px; }
        .s-col-play audio { width: 100%; }
        .stats-grid { grid-template-columns: 1fr; }
        nav { padding: 1rem; flex-wrap: wrap; gap: 0.75rem; }
        .grid { grid-template-columns: 1fr; }
        .playlist-layout { grid-template-columns: 1fr; }
        .playlist-detail-header { flex-direction: column; align-items: stretch; }
        .playlist-detail-cover { width: 80px; min-width: 80px; height: 80px; font-size: 1.25rem; }
        .profile-grid { grid-template-columns: 1fr; }
    }
</style>
