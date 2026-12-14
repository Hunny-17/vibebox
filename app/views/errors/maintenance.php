<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth" style="text-align:center">
        <div class="card-body">
            <div style="font-size:4rem;margin-bottom:0.5rem">&mdash;</div>
            <h1>Under Maintenance</h1>
            <p style="color:var(--text-muted)">Vibebox is currently being updated. Please check back shortly.</p>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <form method="POST" action="<?= BASE_PATH ?>/logout">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <button type="submit" class="btn btn-primary mt-3">Logout</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
