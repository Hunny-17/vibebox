<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth" style="text-align:center">
        <div class="card-body">
            <div style="font-size:4rem;margin-bottom:0.5rem">&mdash;</div>
            <h1>Under Maintenance</h1>
            <p style="color:var(--text-muted)">Vibebox is currently being updated. Please check back shortly.</p>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>/logout" class="btn btn-primary mt-3">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
