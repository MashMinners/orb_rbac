<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\User;

use F16inkin\ORB\RBAC\Permissions\Permission;
use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;
use F16inkin\ORB\RBAC\Roles\Role;
use F16inkin\ORB\RBAC\Roles\RolesCollection;

class UserHydrator
{
    /**
     * @param array{id: string, email: string} $row
     * @param array<int, array{name: string, description: string, permissions: Permission[]}> $rolesData
     */
    public function hydrateUser(array $row, array $rolesData): User
    {
        $roles = [];
        foreach ($rolesData as $roleData) {
            $roles[] = new Role(
                $roleData['name'],
                $roleData['description'],
                PermissionsCollection::fromIterable($roleData['permissions']),
            );
        }

        return new User(
            new UserId($row['id']),
            $row['email'],
            RolesCollection::fromIterable($roles),
        );
    }

}