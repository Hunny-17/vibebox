<?php

require_once __DIR__ . '/../../core/Model.php';

class ApiToken extends Model
{
    public function issue(int $userId, int $sessionVersion, string $deviceName, int $ttlDays = 30): array
    {
        $plainToken = 'vb1_' . bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $ttlDays = max(1, min(90, $ttlDays));

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'DELETE FROM api_tokens
                 WHERE user_id = :user_id
                   AND (revoked_at IS NOT NULL OR expires_at <= NOW())'
            )->execute(['user_id' => $userId]);

            $stmt = $this->db->prepare(
                'INSERT INTO api_tokens
                    (user_id, token_hash, device_name, session_version, expires_at, created_at)
                 VALUES
                    (:user_id, :token_hash, :device_name, :session_version,
                     DATE_ADD(NOW(), INTERVAL ' . $ttlDays . ' DAY), NOW())'
            );
            $stmt->execute([
                'user_id' => $userId,
                'token_hash' => $tokenHash,
                'device_name' => $deviceName,
                'session_version' => $sessionVersion,
            ]);
            $tokenId = (int) $this->db->lastInsertId();

            $prune = $this->db->prepare(
                'DELETE FROM api_tokens
                 WHERE user_id = :user_id
                   AND id NOT IN (
                       SELECT id FROM (
                           SELECT id FROM api_tokens
                           WHERE user_id = :inner_user_id AND revoked_at IS NULL
                           ORDER BY created_at DESC LIMIT 10
                       ) newest_tokens
                   )'
            );
            $prune->execute(['user_id' => $userId, 'inner_user_id' => $userId]);

            $expires = $this->db->prepare('SELECT expires_at FROM api_tokens WHERE id = :id');
            $expires->execute(['id' => $tokenId]);
            $expiresAt = (string) $expires->fetchColumn();
            $this->db->commit();

            return ['id' => $tokenId, 'token' => $plainToken, 'expires_at' => $expiresAt];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function findActive(string $plainToken): ?array
    {
        if (!preg_match('/^vb1_[a-f0-9]{64}$/', $plainToken)) return null;

        $stmt = $this->db->prepare(
            'SELECT t.id AS token_id, t.user_id, t.device_name, t.expires_at,
                    u.username, u.email, u.avatar, u.role, u.is_banned,
                    u.email_verified, u.session_version
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash
               AND t.revoked_at IS NULL
               AND t.expires_at > NOW()
               AND t.session_version = u.session_version
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $plainToken)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function touch(int $tokenId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE api_tokens SET last_used_at = NOW()
             WHERE id = :id AND (last_used_at IS NULL OR last_used_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))'
        );
        $stmt->execute(['id' => $tokenId]);
    }

    public function revoke(int $tokenId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id AND user_id = :user_id'
        );
        return $stmt->execute(['id' => $tokenId, 'user_id' => $userId]);
    }
}
