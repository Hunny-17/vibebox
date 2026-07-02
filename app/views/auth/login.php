<?php require __DIR__ . '/../partials/head.php'; ?>
<?php $unverified_email = $_SESSION['unverified_email'] ?? null; unset($_SESSION['unverified_email']); ?>
<body class="auth-page">
    <div class="card card-auth">
        <div class="card-body">
            <h1>Login to Vibebox</h1>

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
            </div>

            <?php if ($unverified_email): ?>
            <div class="alert alert-warning" style="font-size:0.85rem;border-radius:8px;margin-bottom:1rem">
                Your email is not yet verified. Check your inbox or
                <form method="POST" action="<?= BASE_URL ?>/resend-verification" style="display:inline">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($unverified_email) ?>">
                    <button type="submit" class="btn btn-sm btn-link p-0" style="color:var(--accent);vertical-align:baseline;font-size:0.85rem">resend verification</button>
                </form>.
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/login" data-validate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" required maxlength="255"
                       data-validate-msg="email-err" value="<?= htmlspecialchars($unverified_email ?? '') ?>">
                <div id="email-err" class="field-error"></div>

                <label for="password" class="form-label mt-3">Password</label>
                <input type="password" id="password" name="password" class="form-control" required
                       data-validate-msg="pass-err">
                <div id="pass-err" class="field-error"></div>

                <div class="form-check mt-3">
                    <input type="checkbox" id="remember" name="remember" class="form-check-input">
                    <label for="remember" class="form-check-label" style="color:var(--text-muted);font-size:0.85rem">Remember me</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-3">Login</button>
            <div class="text-center mt-2"><a href="<?= BASE_URL ?>/forgot-password" style="color:var(--text-muted);font-size:0.8rem;text-decoration:none">Forgot password?</a></div>
            </form>

            <p class="link">Don't have an account? <a href="<?= BASE_URL ?>/register">Register</a></p>
        </div>
    </div>
</body>
</html>
