<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Roles;

use Traversable;

final class RolesCollection implements \IteratorAggregate, \Countable
{
    private array $roles = [];

    private function __construct() {}

    public static function empty(): self
    {
        return new self();
    }

    public static function fromIterable(iterable $roles): self
    {
        $collection = new self();
        foreach ($roles as $role) {
            $collection->add($role);
        }
        return $collection;
    }

    private function add(Role $role): void
    {
        $this->roles[$role->name] = $role; // keyed by name — дедупликация
    }

    public function has(string $name): bool
    {
        return isset($this->roles[$name]);
    }

    public function isEmpty(): bool
    {
        return $this->roles === [];
    }

    public function intersects(RolesCollection $other): bool
    {
        foreach ($other as $role) {
            if ($this->has($role->name)) {
                return true;
            }
        }
        return false;
    }

    /**
     * True, если все роли из $other присутствуют. Для пустого $other — true.
     */
    public function containsAll(RolesCollection $other): bool
    {
        foreach ($other as $role) {
            if (!$this->has($role->name)) {
                return false;
            }
        }
        return true;
    }

    public static function union(iterable $collections): self
    {
        $result = new self();
        foreach ($collections as $collection) {
            foreach ($collection as $role) {
                $result->add($role);
            }
        }
        return $result;
    }

    public function without(string $name): self
    {
        $filtered = [];
        foreach ($this->roles as $role) {
            if ($role->name !== $name) {
                $filtered[] = $role;
            }
        }
        return self::fromIterable($filtered);
    }

    /**
     * Возвращает новую коллекцию с добавленной ролью.
     * Если роль с таким именем уже есть — она заменяется.
     */
    public function with(Role $role) : self
    {
        $result = clone $this;
        $result->add($role);
        return $result;
    }

    public function getIterator(): Traversable
    {
        yield from $this->roles;
    }

    public function count(): int
    {
        return count($this->roles);
    }
}