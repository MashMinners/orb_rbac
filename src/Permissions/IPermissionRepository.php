<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Permissions;

interface IPermissionRepository
{
    public function findByName(string $name): ?Permission;
    /** @return iterable<Permission> */
    public function all(): iterable;
    public function save(Permission $permission): void;
    public function delete(string $name): void;

}