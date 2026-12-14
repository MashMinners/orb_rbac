<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\User;

use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;
use F16inkin\ORB\RBAC\Roles\Role;
use F16inkin\ORB\RBAC\Roles\RolesCollection;

final class User
{
    private ?PermissionsCollection $permissionsCache = null;
    public function __construct(
        public readonly UserId $id,
        public readonly string $email,
        private RolesCollection $roles,
    ) {}

    private function rolePermissions(): \Generator
    {
        foreach ($this->roles as $role) {
            yield $role->permissions;
        }
    }

    public function roles(): RolesCollection
    {
        return $this->roles;
    }

    public function hasRole(string $name): bool
    {
        return $this->roles->has($name);
    }

    public function hasPermission(string $name): bool
    {
        return $this->permissions()->has($name);
    }

    /**
     * Возвращает объединённые права всех ролей пользователя.
     * Результат кэшируется в объекте при первом вызове.
     */
    public function permissions(): PermissionsCollection
    {
        return $this->permissionsCache ??= PermissionsCollection::union(
            $this->rolePermissions()
        );
    }

    public function withRole(Role $role): self
    {
        return new self($this->id, $this->email, $this->roles->with($role));
    }

    public function withoutRole(string $name): self
    {
        return new self($this->id, $this->email, $this->roles->without($name));
    }

    public function hasAnyPermission(string ...$names): bool
    {
        $permissions = $this->permissions();
        foreach ($names as $name) {
            if ($permissions->has($name)) {
                return true;
            }
        }
        return false;
    }

    public function hasAllPermissions(string ...$names): bool
    {
        $permissions = $this->permissions();
        foreach ($names as $name) {
            if (!$permissions->has($name)) {
                return false;
            }
        }
        return true;
    }

}