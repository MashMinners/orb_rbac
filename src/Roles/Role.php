<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Roles;

use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;

final readonly class Role
{
    public function __construct(
        public string $name,
        public string $description,
        public PermissionsCollection $permissions,
    )
    {
        if ($name === '') {
            throw new \InvalidArgumentException('Role name must not be empty');
        }
    }
}