<?php

require_once __DIR__ . '/../../core/Model.php';

class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function deleteById(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function toggleRole(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, email_verified, verification_token, created_at)
             VALUES (:username, :email, :password, :role, :email_verified, :verification_token, NOW())'
        );
        $stmt->execute([
            'username'           => $data['username'],
            'email'              => $data['email'],
            'password'           => $data['password'],
            'role'               => $data['role'],
            'email_verified'     => $data['email_verified'] ?? 0,
            'verification_token' => $data['verification_token'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findByVerificationToken(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE verification_token = :token LIMIT 1');
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function verifyEmail(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function setVerificationToken(int $id, string $token): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET verification_token = :token WHERE id = :id');
        return $stmt->execute(['token' => $token, 'id' => $id]);
    }

    public function updateUsername(int $id, string $username): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET username = :username WHERE id = :id');
        return $stmt->execute(['username' => $username, 'id' => $id]);
    }

    public function updateRememberToken(int $id, ?string $token): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET remember_token = :token WHERE id = :id');
        return $stmt->execute(['token' => $token, 'id' => $id]);
    }

    public function findByRememberToken(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE remember_token = :token LIMIT 1');
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function setBanned(int $id, bool $banned): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_banned = :ban, session_version = session_version + 1 WHERE id = :id');
        return $stmt->execute(['ban' => $banned ? 1 : 0, 'id' => $id]);
    }

    public function bumpSessionVersion(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET session_version = session_version + 1 WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
