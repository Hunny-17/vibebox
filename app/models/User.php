<?php

// ========================================
// User Model - Thao tac bang users
// Tim kiem user (email, username, id), tao user moi,
// cap nhat role, ban/unban, remember token, xac thuc email
// ========================================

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

    public function deleteById(int $id, ?string $expectedPasswordHash = null): array
    {
        $this->db->beginTransaction();
        try {
            $activeAdmins = $this->countActiveAdminsForUpdate();
            $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || ($expectedPasswordHash !== null && !hash_equals($user['password'], $expectedPasswordHash))) {
                throw new DomainException('The account changed. Please try again.');
            }
            if ($user['role'] === 'admin' && empty($user['is_banned']) && !empty($user['email_verified']) && $activeAdmins <= 1) {
                throw new DomainException('The last active administrator cannot be deleted.');
            }
            $covers = $this->db->prepare('SELECT cover_path FROM playlists WHERE user_id = :id FOR UPDATE');
            $covers->execute(['id' => $id]);
            $media = ['avatar' => $user['avatar'], 'covers' => $covers->fetchAll(PDO::FETCH_COLUMN)];
            $this->db->prepare('DELETE FROM password_resets WHERE email = :email')->execute(['email' => $user['email']]);
            $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            $this->db->commit();
            return $media;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function toggleRole(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin'),
            session_version = session_version + 1, remember_token = NULL WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function countActiveAdminsForUpdate(): int
    {
        $stmt = $this->db->query(
            "SELECT id FROM users WHERE role = 'admin' AND is_banned = 0 AND email_verified = 1 FOR UPDATE"
        );
        return count($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, email_verified, verification_token, verification_expires_at, created_at)
             VALUES (:username, :email, :password, :role, :email_verified, :verification_token, :verification_expires_at, NOW())'
        );
        $stmt->execute([
            'username'           => $data['username'],
            'email'              => $data['email'],
            'password'           => $data['password'],
            'role'               => $data['role'],
            'email_verified'     => $data['email_verified'] ?? 0,
            'verification_token' => $data['verification_token'] ?? null,
            'verification_expires_at' => $data['verification_expires_at'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findByVerificationToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users
             WHERE verification_token IN (:token_hash, :legacy_token)
               AND verification_expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([
            'token_hash' => hash('sha256', $token),
            'legacy_token' => $token,
        ]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function verifyEmail(int $id, string $token): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET email_verified = 1, verification_token = NULL, verification_expires_at = NULL
             WHERE id = :id AND verification_token IN (:token_hash, :legacy_token) AND verification_expires_at > NOW()'
        );
        $stmt->execute(['id' => $id, 'token_hash' => hash('sha256', $token), 'legacy_token' => $token]);
        return $stmt->rowCount() === 1;
    }

    public function setVerificationToken(int $id, string $token, string $email): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET verification_token = :token, verification_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
             WHERE id = :id AND email = :email AND email_verified = 0'
        );
        $stmt->execute(['token' => hash('sha256', $token), 'id' => $id, 'email' => $email]);
        return $stmt->rowCount() === 1;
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

    public function updatePasswordAndRevokeSessions(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET password = :password,
                 remember_token = NULL,
                 session_version = session_version + 1,
                 password_changed_at = NOW()
             WHERE id = :id'
        );
        return $stmt->execute(['password' => $passwordHash, 'id' => $id]);
    }

    public function revokeAllSessions(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET remember_token = NULL, session_version = session_version + 1 WHERE id = :id'
        );
        return $stmt->execute(['id' => $id]);
    }
}
