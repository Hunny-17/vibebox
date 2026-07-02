<?php

class Validator
{
    public static function password(string $pw): ?string
    {
        if (strlen($pw) < MIN_PASSWORD_LENGTH) {
            return 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.';
        }
        if (!preg_match('/[A-Z]/', $pw)) {
            return 'Password must contain at least one uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $pw)) {
            return 'Password must contain at least one lowercase letter.';
        }
        if (!preg_match('/[0-9]/', $pw)) {
            return 'Password must contain at least one number.';
        }
        if (!preg_match('/[^A-Za-z0-9]/', $pw)) {
            return 'Password must contain at least one special character.';
        }
        return null;
    }

    public static function email(string $email): ?string
    {
        if ($email === '') return 'Email is required.';
        if (strlen($email) > 255) return 'Email must be 255 characters or less.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Invalid email format.';
        return null;
    }

    public static function username(string $username): ?string
    {
        $len = strlen($username);
        if ($len < MIN_USERNAME_LENGTH) return 'Username must be at least ' . MIN_USERNAME_LENGTH . ' characters.';
        if ($len > MAX_USERNAME_LENGTH) return 'Username must be ' . MAX_USERNAME_LENGTH . ' characters or less.';
        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) return 'Username can only contain letters, numbers, dots, hyphens, and underscores.';
        return null;
    }

    public static function sanitizeFilename(string $name): string
    {
        return str_replace(['"', "\r", "\n"], '', $name);
    }
}
