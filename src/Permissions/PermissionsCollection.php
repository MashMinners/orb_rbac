<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Permissions;

use IteratorAggregate;
use Traversable;

final class PermissionsCollection implements \IteratorAggregate, \Countable
{
    private array $permissions = [];

    private function __construct() {}

    public static function empty(): self
    {
        return new self();
    }

    /** @param iterable<Permission> $permissions */
    public static function fromIterable(iterable $permissions): self
    {
        $collection = new self();
        foreach ($permissions as $permission) {
            $collection->add($permission);
        }
        return $collection;
    }

    /**
     * Объединение нескольких коллекций в одну.
     * Создаёт ровно один экземпляр — без промежуточных клонов.
     *
     * @param iterable<PermissionsCollection> $collections
     */
    public static function union(iterable $collections): self
    {
        $result = new self();
        foreach ($collections as $collection) {
            foreach ($collection as $permission) {
                $result->add($permission);
            }
        }
        return $result;
    }

    private function add(Permission $permission): void
    {
        $this->permissions[$permission->name] = $permission;
    }

    public function has(string $name): bool
    {
        return isset($this->permissions[$name]);
    }

    public function isEmpty(): bool
    {
        return $this->permissions === [];
    }

    public function getIterator(): Traversable
    {
        yield from $this->permissions;
    }

    public function count(): int
    {
        return count($this->permissions);
    }
}