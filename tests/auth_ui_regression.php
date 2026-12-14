<?php

$root = dirname(__DIR__);
$login = file_get_contents($root . '/app/views/auth/login.php');
$register = file_get_contents($root . '/app/views/auth/register.php');
$head = file_get_contents($root . '/app/views/partials/head.php');
$mobile = file_get_contents($root . '/public/assets/css/mobile.css');
$controller = file_get_contents($root . '/app/controllers/AuthController.php');

function authExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

authExpect(str_contains($login, 'data-validate novalidate'), 'login must use accessible inline validation');
authExpect(str_contains($register, 'data-validate novalidate'), 'register must use accessible inline validation');
authExpect(substr_count($register, 'minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>"') === 2, 'registration password lengths must match the server rule');
authExpect(substr_count($register, 'autocomplete="new-password"') === 2, 'registration password fields need autocomplete metadata');
authExpect(str_contains($login, 'autocomplete="current-password"'), 'login password needs autocomplete metadata');
authExpect(substr_count($register, 'data-password-toggle=') === 2, 'registration password toggles are missing');
authExpect(str_contains($head, "firstInvalid.focus()"), 'validation must focus the first invalid field');
authExpect(str_contains($head, "Passwords do not match."), 'password confirmation mismatch handling is missing');
authExpect(str_contains($mobile, '.auth-options .form-check-input { min-height: 1rem; }'), 'mobile checkbox sizing regression');
authExpect(str_contains($controller, "_auth_old_register"), 'registration values should survive server validation errors');
authExpect(str_contains($controller, "_auth_old_email"), 'login email should survive server validation errors');

echo "Auth UI regression checks passed.\n";
