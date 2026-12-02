<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

/** Regla de negocio incumplida (p. ej. existencias insuficientes). Se muestra al usuario tal cual. */
class BusinessException extends RuntimeException
{
}
