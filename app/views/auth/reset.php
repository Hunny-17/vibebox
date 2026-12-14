<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth">
        <div class="card-body">
            <h1>Reset Password</h1>

            <div id="toast-container">
                <?php if (!empty($error)): ?>
                    <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php foreach ($flashMessages as $msg): ?>
                    <div class="toast-msg toast-<?= $msg['type'] ?>"><?= htmlspecialchars($msg['message']) ?></div>
                <?php endforeach; ?>
            </div>

            <form method="POST" action="<?= BASE_PATH ?>/reset-password" data-validate>
                <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <label for="password" class="form-label">New Password</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>"
                       data-validate-msg="pass-err">
                <div id="pass-err" class="field-error"></div>

                <label for="password_confirm" class="form-label mt-3">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>"
                       data-validate-msg="confirm-err">
                <div id="confirm-err" class="field-error"></div>

                <button type="submit" class="btn btn-primary w-100 mt-4">Reset Password</button>
            </form>

            <p class="link"><a href="<?= BASE_PATH ?>/login">Back to Login</a></p>
        </div>
    </div>
</body>
</html>
