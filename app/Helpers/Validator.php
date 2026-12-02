<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;

/**
 * Validación de datos de entrada con reglas declarativas:
 *   ['email' => 'required|email|max:150|unique:users,email,5']
 *
 * Reglas: required, nullable, string, email, min, max, numeric, integer, gt, gte,
 *         in, boolean, date, confirmed, different, regex, unique, exists.
 */
final class Validator
{
    private array $errors = [];
    private array $validated = [];

    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        private readonly array $labels = []
    ) {
        $this->run();
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string,string> primer error de cada campo */
    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleSet) {
            $rules = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $empty = $value === null || $value === '' || $value === [];

            if ($empty && !in_array('required', $rules, true)) {
                $this->validated[$field] = in_array('nullable', $rules, true) ? null : $value;
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = $this->check($field, $name, $param, $value, $empty);
                if ($message !== null) {
                    $this->errors[$field] = $message;
                    break;
                }
            }
            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }
    }

    private function check(string $field, string $rule, ?string $param, mixed $value, bool $empty): ?string
    {
        $label = $this->labels[$field] ?? str_replace('_', ' ', $field);
        $len = is_string($value) ? mb_strlen($value) : 0;

        return match ($rule) {
            'required' => $empty ? "El campo {$label} es obligatorio." : null,
            'nullable', 'string' => null,
            'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "El campo {$label} debe ser un correo válido.",
            'min'      => $len < (int) $param ? "El campo {$label} debe tener al menos {$param} caracteres." : null,
            'max'      => $len > (int) $param ? "El campo {$label} no debe exceder {$param} caracteres." : null,
            'numeric'  => is_numeric($value) ? null : "El campo {$label} debe ser numérico.",
            'integer'  => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "El campo {$label} debe ser un número entero.",
            'gt'       => is_numeric($value) && (float) $value > (float) $param ? null : "El campo {$label} debe ser mayor que {$param}.",
            'gte'      => is_numeric($value) && (float) $value >= (float) $param ? null : "El campo {$label} debe ser mayor o igual a {$param}.",
            'in'       => in_array((string) $value, explode(',', (string) $param), true) ? null : "El valor de {$label} no es válido.",
            'boolean'  => in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false', 'on', 'off'], true) ? null : "El campo {$label} debe ser verdadero o falso.",
            'date'     => strtotime((string) $value) !== false ? null : "El campo {$label} debe ser una fecha válida.",
            'confirmed' => ($this->data[$field . '_confirmation'] ?? null) === $value ? null : "La confirmación de {$label} no coincide.",
            'different' => ($this->data[$param] ?? null) != $value ? null : "El campo {$label} debe ser distinto de " . ($this->labels[$param] ?? $param) . '.',
            'regex'    => preg_match((string) $param, (string) $value) ? null : "El formato de {$label} no es válido.",
            'password' => self::strongPassword((string) $value) ? null : "La {$label} debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.",
            'unique'   => $this->unique((string) $param, $value) ? null : "El valor de {$label} ya está registrado.",
            'exists'   => $this->exists((string) $param, $value) ? null : "El valor seleccionado en {$label} no existe.",
            default    => throw new \InvalidArgumentException("Regla de validación desconocida: {$rule}"),
        };
    }

    public static function strongPassword(string $value): bool
    {
        return mb_strlen($value) >= 8
            && preg_match('/[A-Z]/', $value)
            && preg_match('/[a-z]/', $value)
            && preg_match('/\d/', $value);
    }

    /** unique:tabla,columna[,idExcluido] */
    private function unique(string $param, mixed $value): bool
    {
        [$table, $column, $exceptId] = array_pad(explode(',', $param), 3, null);
        $this->assertIdentifier($table, $column);
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?";
        $bindings = [$value];
        if ($exceptId !== null && $exceptId !== '') {
            $sql .= ' AND id <> ?';
            $bindings[] = (int) $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($bindings);
        return (int) $stmt->fetchColumn() === 0;
    }

    /** exists:tabla,columna */
    private function exists(string $param, mixed $value): bool
    {
        [$table, $column] = array_pad(explode(',', $param), 2, 'id');
        $this->assertIdentifier($table, $column);
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$value]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function assertIdentifier(?string ...$names): void
    {
        foreach ($names as $name) {
            if ($name === null || !preg_match('/^[a-z_][a-z0-9_]*$/i', $name)) {
                throw new \InvalidArgumentException('Identificador SQL inválido en regla de validación.');
            }
        }
    }
}
