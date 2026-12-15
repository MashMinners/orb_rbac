<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Roles;

interface IRoleRepository
{
    public function findByName(string $name): ?Role;
    /** @return iterable<Role> */
    public function all(): iterable;
    public function save(Role $role): void;
    public function delete(string $name): void;

}