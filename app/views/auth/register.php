<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page auth-page-register">
    <div class="auth-decor" aria-hidden="true">
        <div class="auth-decor-album auth-decor-album-one"><span class="auth-decor-art"></span><span class="auth-decor-line"></span><span class="auth-decor-line short"></span></div>
        <div class="auth-decor-album auth-decor-album-two"><span class="auth-decor-art"></span><span class="auth-decor-line"></span><span class="auth-decor-line short"></span></div>
        <div class="auth-decor-player">
            <span class="auth-decor-cover"></span>
            <span class="auth-decor-copy"><i></i><i></i></span>
            <span class="auth-decor-bars"><i></i><i></i><i></i><i></i><i></i></span>
        </div>
        <div class="auth-mobile-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
    </div>
    <main class="auth-shell">
        <a class="auth-brand" href="<?= BASE_PATH ?>/login" aria-label="Vibebox login">
            <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="32" height="32">
            <span>Vibebox</span>
        </a>
    <div class="card card-auth">
        <div class="card-body">
            <header class="auth-header">
                <h1>Create your account</h1>
                <p>Save favorites, playlists and listening history.</p>
            </header>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php foreach ($flashMessages as $msg): ?>
                    <div class="toast-msg toast-<?= htmlspecialchars($msg['type']) ?>">
                        <?= htmlspecialchars($msg['message']) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <form method="POST" action="<?= BASE_PATH ?>/register" class="auth-form" data-validate novalidate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <div class="auth-field">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required minlength="2" maxlength="50"
                           autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="user-hint user-err"
                           pattern="[A-Za-z0-9._-]+" data-validate-msg="user-err"
                           value="<?= htmlspecialchars($oldInput['username'] ?? '') ?>">
                    <div id="user-hint" class="field-hint">Letters, numbers, dots, hyphens and underscores.</div>
                    <div id="user-err" class="field-error" aria-live="polite"></div>
                </div>

                <div class="auth-field">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required maxlength="255"
                           autocomplete="email" inputmode="email" aria-describedby="email-err" data-validate-msg="email-err"
                           value="<?= htmlspecialchars($oldInput['email'] ?? '') ?>">
                    <div id="email-err" class="field-error" aria-live="polite"></div>
                </div>

                <div class="auth-field">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-control">
                        <input type="password" id="password" name="password" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>"
                               autocomplete="new-password" aria-describedby="password-hint pass-err"
                               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,128}" data-validate-msg="pass-err">
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                            <svg class="ui-icon password-show-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="ui-icon password-hide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 4.2A10.7 10.7 0 0 1 12 4c6.5 0 10 8 10 8a17.8 17.8 0 0 1-2.1 3.2"/><path d="M6.6 6.7C3.7 8.5 2 12 2 12s3.5 8 10 8a9.8 9.8 0 0 0 4-.8"/></svg>
                        </button>
                    </div>
                    <div id="password-hint" class="field-hint">8+ characters with uppercase, lowercase, number and symbol.</div>
                    <div id="pass-err" class="field-error" aria-live="polite"></div>
                </div>

                <div class="auth-field">
                    <label for="password_confirm" class="form-label">Confirm password</label>
                    <div class="password-control">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>"
                               autocomplete="new-password" aria-describedby="confirm-err" data-validate-msg="confirm-err">
                        <button type="button" class="password-toggle" data-password-toggle="password_confirm" aria-label="Show confirm password" aria-pressed="false">
                            <svg class="ui-icon password-show-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="ui-icon password-hide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 4.2A10.7 10.7 0 0 1 12 4c6.5 0 10 8 10 8a17.8 17.8 0 0 1-2.1 3.2"/><path d="M6.6 6.7C3.7 8.5 2 12 2 12s3.5 8 10 8a9.8 9.8 0 0 0 4-.8"/></svg>
                        </button>
                    </div>
                    <div id="confirm-err" class="field-error" aria-live="polite"></div>
                </div>

                <button type="submit" class="btn btn-primary w-100">Create account</button>
                <div class="auth-form-note">We'll email you a link to verify your account.</div>
            </form>

            <p class="link">Already have an account? <a href="<?= BASE_PATH ?>/login">Sign in</a></p>
        </div>
    </div>
    </main>
</body>
</html>
