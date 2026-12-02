<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Exceptions\BusinessException;
use App\DAO\TokenDAO;
use App\DAO\UserDAO;
use App\Helpers\Mailer;
use App\Helpers\Url;
use App\Models\User;

/**
 * Reglas de negocio de autenticación: inicio de sesión con bloqueo por intentos,
 * recuperación de contraseña por correo y cambio de contraseña.
 */
final class AuthService
{
    public function __construct(
        private readonly UserDAO $users = new UserDAO(),
        private readonly TokenDAO $tokens = new TokenDAO()
    ) {
    }

    /** @throws BusinessException con un mensaje para el usuario */
    public function attempt(string $email, string $password, bool $remember): User
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        $generic = 'Correo o contraseña incorrectos.';

        if (!$user) {
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // tiempo constante
            throw new BusinessException($generic);
        }
        if ($user->isLocked()) {
            $minutes = max(1, (int) ceil((strtotime((string) $user->lockedUntil) - time()) / 60));
            throw new BusinessException("Cuenta bloqueada temporalmente por intentos fallidos. Intenta en {$minutes} min.");
        }
        if (!password_verify($password, $user->passwordHash)) {
            $this->users->registerFailedAttempt(
                $user->id,
                (int) config('auth.max_attempts', 5),
                (int) config('auth.lockout_minutes', 10)
            );
            throw new BusinessException($generic);
        }
        if (!$user->active) {
            throw new BusinessException('Tu cuenta está desactivada. Contacta al administrador.');
        }
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
        }

        Auth::login($user, $remember);
        $this->tokens->purgeExpired();
        return $user;
    }

    /**
     * Genera un token de un solo uso y envía el enlace por correo.
     * No revela si el correo existe (evita enumeración de usuarios).
     */
    public function sendResetLink(string $email): void
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        if (!$user || !$user->active) {
            return;
        }
        $minutes = (int) config('auth.reset_token_minutes', 60);
        $token = bin2hex(random_bytes(32));
        $this->tokens->createPasswordReset($user->id, hash('sha256', $token), $minutes);

        Mailer::send($user->email, $user->name, 'Recupera tu contraseña', 'reset_password', [
            'name'    => $user->name,
            'link'    => Url::absolute('restablecer/' . $token),
            'minutes' => $minutes,
        ]);
    }

    public function isValidResetToken(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token)
            && $this->tokens->findValidPasswordReset(hash('sha256', $token)) !== null;
    }

    public function resetPassword(string $token, string $password): void
    {
        $reset = preg_match('/^[a-f0-9]{64}$/', $token)
            ? $this->tokens->findValidPasswordReset(hash('sha256', $token))
            : null;
        if (!$reset) {
            throw new BusinessException('El enlace de recuperación no es válido o ya expiró. Solicita uno nuevo.');
        }
        $userId = (int) $reset['user_id'];
        $this->users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->tokens->markPasswordResetUsed((int) $reset['id']);
        // Cierra las sesiones "recordadas" en otros dispositivos.
        $this->tokens->deleteRememberTokensForUser($userId);

        $user = $this->users->findById($userId);
        if ($user) {
            $this->notifyPasswordChanged($user);
        }
    }

    public function changePassword(User $user, string $current, string $new): void
    {
        $fresh = $this->users->findById($user->id);
        if (!$fresh || !password_verify($current, $fresh->passwordHash)) {
            throw new \App\Core\Exceptions\ValidationException(['current_password' => 'La contraseña actual es incorrecta.']);
        }
        if (password_verify($new, $fresh->passwordHash)) {
            throw new \App\Core\Exceptions\ValidationException(['password' => 'La nueva contraseña debe ser distinta de la actual.']);
        }
        $this->users->updatePassword($user->id, password_hash($new, PASSWORD_DEFAULT));
        $this->tokens->deleteRememberTokensForUser($user->id);
        $this->notifyPasswordChanged($fresh);
    }

    /** Aviso de seguridad; si el correo falla no se interrumpe la operación. */
    private function notifyPasswordChanged(User $user): void
    {
        try {
            Mailer::send($user->email, $user->name, 'Tu contraseña fue actualizada', 'password_changed', [
                'name' => $user->name,
                'date' => date('d/m/Y H:i'),
                'ip'   => $_SERVER['REMOTE_ADDR'] ?? 'desconocida',
                'link' => Url::absolute('recuperar'),
            ]);
        } catch (\Throwable) {
            // Se ignora: la contraseña ya se cambió correctamente.
        }
    }
}
