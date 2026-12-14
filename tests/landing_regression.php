<?php

$root = dirname(__DIR__);

$checks = [
    'public route uses landing controller' => str_contains(
        file_get_contents($root . '/public/index.php'),
        "\$router->get('/', 'LandingController', 'index');"
    ),
    'landing controller redirects authenticated users' => str_contains(
        file_get_contents($root . '/app/controllers/LandingController.php'),
        "\$this->redirect('/home')"
    ),
    'landing query does not expose audio file paths' => !str_contains(
        file_get_contents($root . '/app/controllers/LandingController.php'),
        'file_path'
    ),
    'landing view has primary registration CTA' => str_contains(
        file_get_contents($root . '/app/views/landing/index.php'),
        'Bắt đầu nghe miễn phí'
    ),
    'landing view has a skip link' => str_contains(
        file_get_contents($root . '/app/views/landing/index.php'),
        'class="skip-link"'
    ),
    'landing CSS has a dedicated mobile composition' => str_contains(
        file_get_contents($root . '/public/assets/css/landing.css'),
        '@media (max-width: 767px)'
    ),
    'landing CSS supports reduced motion' => str_contains(
        file_get_contents($root . '/public/assets/css/landing.css'),
        '@media (prefers-reduced-motion: reduce)'
    ),
];

$failed = [];
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$passed) {
        $failed[] = $label;
    }
}

if ($failed) {
    exit(1);
}

echo 'Landing regression checks passed.' . PHP_EOL;
