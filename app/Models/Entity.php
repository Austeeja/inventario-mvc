<?php

declare(strict_types=1);

namespace App\Models;

use JsonSerializable;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Entidad base: hidrata objetos desde filas de la BD (snake_case → camelCase)
 * con conversión de tipos según la declaración de cada propiedad.
 */
abstract class Entity implements JsonSerializable
{
    /** Propiedades que nunca se exponen en JSON. */
    protected array $hidden = [];

    public static function fromArray(array $row): static
    {
        $entity = new static();
        foreach ($row as $key => $value) {
            $prop = self::camel((string) $key);
            if (!property_exists($entity, $prop)) {
                continue;
            }
            $entity->{$prop} = self::cast(new ReflectionProperty($entity, $prop), $value);
        }
        return $entity;
    }

    public function toArray(): array
    {
        $data = [];
        foreach ((new \ReflectionObject($this))->getProperties(ReflectionProperty::IS_PUBLIC) as $p) {
            if (in_array($p->getName(), $this->hidden, true) || !$p->isInitialized($this)) {
                continue;
            }
            $value = $p->getValue($this);
            if (is_array($value)) {
                $value = array_map(static fn ($v) => $v instanceof Entity ? $v->toArray() : $v, $value);
            }
            $data[self::snake($p->getName())] = $value;
        }
        return $data;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function cast(ReflectionProperty $prop, mixed $value): mixed
    {
        $type = $prop->getType();
        if ($value === null || !$type instanceof ReflectionNamedType) {
            return $value;
        }
        return match ($type->getName()) {
            'int'    => (int) $value,
            'float'  => (float) $value,
            'bool'   => (bool) $value,
            'string' => (string) $value,
            'array'  => is_array($value) ? $value : (json_decode((string) $value, true) ?? []),
            default  => $value,
        };
    }

    private static function camel(string $key): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
    }

    private static function snake(string $key): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
    }
}
