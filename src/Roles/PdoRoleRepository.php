<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Roles;

use F16inkin\ORB\RBAC\Permissions\Permission;
use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;
use PDO;

class PdoRoleRepository implements IRoleRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByName(string $name): ?Role
    {
        $stmt = $this->pdo->prepare(
            'SELECT name, description FROM roles WHERE name = :name'
        );
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return new Role(
            $row['name'],
            $row['description'],
            $this->loadPermissionsFor([$row['name']])[$row['name']] ?? PermissionsCollection::empty(),
        );
    }

    /** @return iterable<Role> */
    public function all(): iterable
    {
        $rows = $this->pdo->query(
            'SELECT name, description FROM roles ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return;
        }

        $names = array_column($rows, 'name');
        $permissionsByRole = $this->loadPermissionsFor($names);

        foreach ($rows as $row) {
            yield new Role(
                $row['name'],
                $row['description'],
                $permissionsByRole[$row['name']] ?? PermissionsCollection::empty(),
            );
        }
    }

    public function save(Role $role): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO roles (name, description) VALUES (:name, :description)
                 ON CON DUPLICATE KEY UPDATE description = VALUES(description)'
            );
            $stmt->execute([
                'name'        => $role->name,
                'description' => $role->description,
            ]);

            $stmt = $this->pdo->prepare(
                'DELETE FROM role_permissions WHERE role_name = :name'
            );
            $stmt->execute(['name' => $role->name]);

            $permissionNames = [];
            foreach ($role->permissions as $permission) {
                $permissionNames[] = $permission->name;
            }

            if ($permissionNames !== []) {
                $placeholders = implode(',', array_fill(0, count($permissionNames), '(?, ?)'));
                $params = [];
                foreach ($permissionNames as $pName) {
                    $params[] = $role->name;
                    $params[] = $pName;
                }
                $stmt = $this->pdo->prepare(
                    "INSERT INTO role_permissions (role_name, permission_name) VALUES $placeholders"
                );
                $stmt->execute($params);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(string $name): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('DELETE FROM role_permissions WHERE role_name = :name');
            $stmt->execute(['name' => $name]);

            $stmt = $this->pdo->prepare('DELETE FROM user_roles WHERE role_name = :name');
            $stmt->execute(['name' => $name]);

            $stmt = $this->pdo->prepare('DELETE FROM roles WHERE name = :name');
            $stmt->execute(['name' => $name]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @param string[] $roleNames
     * @return array<string, PermissionsCollection>
     */
    private function loadPermissionsFor(array $roleNames): array
    {
        if ($roleNames === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($roleNames), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT rp.role_name, p.name, p.description
             FROM role_permissions rp
             JOIN permissions p ON p.name = rp.permission_name
             WHERE rp.role_name IN ($placeholders)"
        );
        $stmt->execute($roleNames);

        $byRole = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byRole[$row['role_name']][] = new Permission(
                $row['name'],
                $row['description'],
            );
        }

        $result = [];
        foreach ($byRole as $roleName => $permissions) {
            $result[$roleName] = PermissionsCollection::fromIterable($permissions);
        }

        return $result;
    }

}