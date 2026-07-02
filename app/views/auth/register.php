<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth">
        <div class="card-body">
            <h1>Create Account</h1>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/register" data-validate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control" required minlength="2" maxlength="50"
                       data-validate-msg="user-err">
                <div id="user-err" class="field-error"></div>

                <label for="email" class="form-label mt-3">Email</label>
                <input type="email" id="email" name="email" class="form-control" required maxlength="255"
                       data-validate-msg="email-err">
                <div id="email-err" class="field-error"></div>

                <label for="password" class="form-label mt-3">Password</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="6"
                       data-validate-msg="pass-err">
                <div id="pass-err" class="field-error"></div>

                <label for="password_confirm" class="form-label mt-3">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="6"
                       data-validate-msg="confirm-err">
                <div id="confirm-err" class="field-error"></div>

                <button type="submit" class="btn btn-primary w-100 mt-4">Register</button>
                <div class="text-center mt-2" style="font-size:0.75rem;color:var(--text-muted)">After registering, check your email to verify your account.</div>
            </form>

            <p class="link">Already have an account? <a href="<?= BASE_URL ?>/login">Login</a></p>
        </div>
    </div>
</body>
</html>
