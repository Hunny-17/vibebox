<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth">
        <div class="card-body">
            <h1>Login to Vibebox</h1>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="toast-msg toast-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/login" data-validate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" required
                       data-validate-msg="email-err">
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
            <div class="text-center mt-2"><a href="<?= BASE_URL ?>/forgot-password" style="color:#94a3b8;font-size:0.8rem;text-decoration:none">Forgot password?</a></div>
            </form>

            <p class="link">Don't have an account? <a href="<?= BASE_URL ?>/register">Register</a></p>
        </div>
    </div>
</body>
</html>
