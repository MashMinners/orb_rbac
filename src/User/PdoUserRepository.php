<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\User;

use F16inkin\ORB\RBAC\Permissions\Permission;
use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;
use F16inkin\ORB\RBAC\Roles\Role;
use F16inkin\ORB\RBAC\Roles\RolesCollection;
use PDO;

class PdoUserRepository implements IUserRepository
{
    public function __construct(private PDO $pdo, private UserHydrator $userHydrator) {}

    private function findOne(string $column, string $value): ?User
    {
        $stmt = $this->pdo->prepare("SELECT id, email FROM users WHERE $column = :v");
        $stmt->execute(['v' => $value]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        return $this->userHydrator->hydrateUser($row, $this->loadRolesFor([$row['id']])[$row['id']] ?? []);
    }

    /**
     * Загружает роли (с правами) для набора пользователей одним-двумя запросами.
     *
     * @param string[] $userIds
     * @return array<string, array<int, array{name: string, description: string, permissions: Permission[]}>>
     *         user_id => список ролей с правами
     */
    private function loadRolesFor(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));

        // 1. Роли пользователей
        $stmt = $this->pdo->prepare(
            "SELECT ur.user_id, r.name, r.description
             FROM user_roles ur
             JOIN roles r ON r.name = ur.role_name
             WHERE ur.user_id IN ($placeholders)"
        );
        $stmt->execute($userIds);
        $roleRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($roleRows === []) {
            return [];
        }

        // 2. Права всех найденных ролей одним запросом
        $roleNames = array_values(array_unique(array_column($roleRows, 'name')));
        $permissionsByRole = $this->loadPermissionsByRole($roleNames);

        // 3. Группируем роли по пользователям
        $result = [];
        foreach ($roleRows as $row) {
            $result[$row['user_id']][] = [
                'name'        => $row['name'],
                'description' => $row['description'],
                'permissions' => $permissionsByRole[$row['name']] ?? [],
            ];
        }

        return $result;
    }

    /**
     * @param string[] $roleNames
     * @return array<string, Permission[]>  имя роли => права
     */
    private function loadPermissionsByRole(array $roleNames): array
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

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[$row['role_name']][] = new Permission(
                $row['name'],
                $row['description'],
            );
        }

        return $map;
    }

    public function findById(UserId $id): ?User
    {
        return $this->findOne('id', $id->value);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOne('email', $email);
    }

    /** @return iterable<User> */
    public function all(): iterable
    {
        $rows = $this->pdo->query('SELECT id, email FROM users')
            ->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return;
        }

        $rolesByUser = $this->loadRolesFor(array_column($rows, 'id'));

        foreach ($rows as $row) {
            yield $this->userHydrator->hydrateUser($row, $rolesByUser[$row['id']] ?? []);
        }
    }

    public function save(User $user): void
    {
        $this->pdo->beginTransaction();
        try {
            // 1. UPSERT пользователя (id/email)
            $stmt = $this->pdo->prepare(
                "INSERT INTO users (id, email) VALUES (:id, :email)
                       ON DUPLICATE KEY UPDATE email = VALUES(email)"
            );
            $stmt->execute([
                'id'    => $user->id->value,
                'email' => $user->email,
            ]);
            // 2. Удалить старые связи ролей
            $stmt = $this->pdo->prepare(
                "DELETE FROM user_roles WHERE user_id = :id"
            );
            $stmt->execute(['id' => $user->id->value]);
            // 3. Вставить актуальные роли
            $roleNames = [];
            foreach ($user->roles() as $role) {
                $roleNames[] = $role->name;
            }
            if ($roleNames !== []) {
                $placeholders = implode(',', array_fill(0, count($roleNames), '(?, ?)'));
                $params = [];
                foreach ($roleNames as $name) {
                    $params[] = $user->id->value;
                    $params[] = $name;
                }
                $stmt = $this->pdo->prepare(
                    "INSERT INTO user_roles (user_id, role_name) VALUES $placeholders"
                );
                $stmt->execute($params);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @throws \Throwable
     */
    public function delete(UserId $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('DELETE FROM user_roles WHERE user_id = :id');
            $stmt->execute(['id' => $id->value]);
            $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute(['id' => $id->value]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}