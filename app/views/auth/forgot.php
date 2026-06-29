<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth">
        <div class="card-body">
            <h1>Forgot Password</h1>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="toast-msg toast-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/forgot-password" data-validate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <label for="email" class="form-label">Enter your email</label>
                <input type="email" id="email" name="email" class="form-control" required
                       data-validate-msg="email-err">
                <div id="email-err" class="field-error"></div>

                <button type="submit" class="btn btn-primary w-100 mt-4">Send Reset Link</button>
            </form>

            <p class="link"><a href="<?= BASE_URL ?>/login">Back to Login</a></p>
        </div>
    </div>
</body>
</html>
