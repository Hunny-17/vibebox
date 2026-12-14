<?php require __DIR__ . '/../partials/head.php'; ?>
<?php $unverified_email = $_SESSION['unverified_email'] ?? null; unset($_SESSION['unverified_email']); ?>
<body class="auth-page auth-page-login">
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
                <h1>Welcome back</h1>
                <p>Sign in to continue listening.</p>
            </header>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php foreach ($flashMessages as $msg): ?>
                    <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
                <?php endforeach; ?>
                <?php
                $reason = '';
                if (!empty($_GET['expired'])) $reason = 'expired';
                elseif (!empty($_GET['banned'])) $reason = 'banned';
                elseif (!empty($_GET['reauth'])) $reason = 'reauth';
                if ($reason === 'expired'): ?>
                    <div class="toast-msg toast-error">Session expired. Please login again.</div>
                <?php elseif ($reason === 'banned'): ?>
                    <div class="toast-msg toast-error">Account suspended. Contact an administrator.</div>
                <?php elseif ($reason === 'reauth'): ?>
                    <div class="toast-msg toast-error">Password changed. Please login again.</div>
                <?php endif; ?>
                <?php if (!empty($_GET['password_changed'])): ?>
                    <div class="toast-msg toast-success">Password changed. Please sign in with your new password.</div>
                <?php elseif (!empty($_GET['sessions_revoked'])): ?>
                    <div class="toast-msg toast-success">All sessions have been signed out.</div>
                <?php elseif (!empty($_GET['logged_out'])): ?>
                    <div class="toast-msg toast-success">You have been signed out.</div>
                <?php endif; ?>
            </div>

            <?php if ($unverified_email): ?>
            <div class="alert alert-warning" style="font-size:0.85rem;border-radius:8px;margin-bottom:1rem">
                Your email is not yet verified. Check your inbox or
                <form method="POST" action="<?= BASE_PATH ?>/resend-verification" style="display:inline">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($unverified_email) ?>">
                    <button type="submit" class="btn btn-sm btn-link p-0" style="color:var(--accent);vertical-align:baseline;font-size:0.85rem">resend verification</button>
                </form>.
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_PATH ?>/login" class="auth-form" data-validate novalidate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <div class="auth-field">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required maxlength="255"
                           autocomplete="username" inputmode="email" aria-describedby="email-err"
                           data-validate-msg="email-err" value="<?= htmlspecialchars($unverified_email ?? $oldEmail ?? '') ?>">
                    <div id="email-err" class="field-error" aria-live="polite"></div>
                </div>

                <div class="auth-field">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-control">
                        <input type="password" id="password" name="password" class="form-control" required maxlength="128"
                               autocomplete="current-password" aria-describedby="pass-err" data-validate-msg="pass-err">
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                            <svg class="ui-icon password-show-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="ui-icon password-hide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 4.2A10.7 10.7 0 0 1 12 4c6.5 0 10 8 10 8a17.8 17.8 0 0 1-2.1 3.2"/><path d="M6.6 6.7C3.7 8.5 2 12 2 12s3.5 8 10 8a9.8 9.8 0 0 0 4-.8"/></svg>
                        </button>
                    </div>
                    <div id="pass-err" class="field-error" aria-live="polite"></div>
                </div>

                <div class="auth-options">
                    <div class="form-check">
                        <input type="checkbox" id="remember" name="remember" class="form-check-input">
                        <label for="remember" class="form-check-label">Remember me</label>
                    </div>
                    <a href="<?= BASE_PATH ?>/forgot-password">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>

            <p class="link">Don't have an account? <a href="<?= BASE_PATH ?>/register">Register</a></p>
        </div>
    </div>
    </main>
</body>
</html>
