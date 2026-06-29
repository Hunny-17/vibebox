<?php require __DIR__ . '/../partials/head.php'; ?>
<body class="auth-page">
    <div class="card card-auth" style="text-align:center">
        <div class="card-body">
            <h1 style="font-size:4rem;margin-bottom:0">404</h1>
            <p style="color:var(--text-muted);font-size:1.2rem">Page not found</p>
            <a href="<?= !empty($_SESSION['user_id']) ? (BASE_URL . '/songs') : (BASE_URL . '/login') ?>" class="btn btn-primary mt-3">
                Go back home
            </a>
        </div>
    </div>
</body>
</html>
