<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Entity;

/**
 * Tokens de seguridad: recuperación de contraseña y cookie "Recordarme".
 * En la BD solo se guardan hashes SHA-256 de los tokens.
 */
final class TokenDAO extends BaseDAO
{
    protected string $table = 'password_resets';
    protected string $entity = Entity::class;

    // ---- Recuperación de contraseña ----

    public function createPasswordReset(int $userId, string $tokenHash, int $minutes): void
    {
        // Un solo enlace vigente por usuario.
        $this->execute('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
        $this->execute(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
            [$userId, $tokenHash, $minutes]
        );
    }

    /** @return array{id:int,user_id:int}|null */
    public function findValidPasswordReset(string $tokenHash): ?array
    {
        return $this->fetchOne(
            'SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [$tokenHash]
        );
    }

    public function markPasswordResetUsed(int $id): void
    {
        $this->execute('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$id]);
    }

    // ---- Recordarme ----

    public function createRememberToken(int $userId, string $selector, string $validatorHash, int $days): void
    {
        $this->execute(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))',
            [$userId, $selector, $validatorHash, $days]
        );
    }

    /** @return array{id:int,user_id:int,validator_hash:string}|null */
    public function findRememberToken(string $selector): ?array
    {
        return $this->fetchOne(
            'SELECT id, user_id, validator_hash FROM remember_tokens WHERE selector = ? AND expires_at > NOW()',
            [$selector]
        );
    }

    public function deleteRememberToken(string $selector): void
    {
        $this->execute('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
    }

    public function deleteRememberTokensForUser(int $userId): void
    {
        $this->execute('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
    }

    public function purgeExpired(): void
    {
        $this->execute('DELETE FROM remember_tokens WHERE expires_at <= NOW()');
        $this->execute('DELETE FROM password_resets WHERE expires_at <= NOW() OR used_at IS NOT NULL');
    }
}
