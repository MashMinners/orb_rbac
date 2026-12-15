<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Permissions;

use PDO;

class PdoPermissionRepository implements IPermissionRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByName(string $name): ?Permission
    {
        $stmt = $this->pdo->prepare(
            'SELECT name, description FROM permissions WHERE name = :name'
        );
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : new Permission($row['name'], $row['description']);
    }

    /** @return iterable<Permission> */
    public function all(): iterable
    {
        $rows = $this->pdo->query(
            'SELECT name, description FROM permissions ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            yield new Permission($row['name'], $row['description']);
        }
    }

    public function save(Permission $permission): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO permissions (name, description) VALUES (:name, :description)
             ON DUPLICATE KEY UPDATE  description = VALUES(description)'
        );
        $stmt->execute([
            'name'        => $permission->name,
            'description' => $permission->description,
        ]);
    }

    public function delete(string $name): void
    {
        // role_permissions.role_permission_name имеет FK — либо ON DELETE CASCADE,
        // либо явно удаляем связи
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'DELETE FROM role_permissions WHERE permission_name = :name'
            );
            $stmt->execute(['name' => $name]);

            $stmt = $this->pdo->prepare('DELETE FROM permissions WHERE name = :name');
            $stmt->execute(['name' => $name]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

}