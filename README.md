# ORB RBAC

**Модуль управления ролями и правами доступа для ORB micro framework**

[![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--3.0--only-blue.svg)](LICENSE)
[![PDO](https://img.shields.io/badge/DB-PDO%20%2F%20MySQL-informational.svg)](#модель-данных)

> Гибкий RBAC-модуль: не только хранит и редактирует роли и права, но и отвечает на главный вопрос —
> **может ли конкретный пользователь выполнить конкретное действие**.

---

## Содержание

- [О модуле](#о-модуле)
- [Возможности](#возможности)
- [Архитектура](#архитектура)
- [Модель данных](#модель-данных)
- [Установка](#установка)
- [Быстрый старт](#быстрый-старт)
- [Проверка доступа](#проверка-доступа)
- [Коллекции](#коллекции)
- [Принципы реализации](#принципы-реализации)
- [Структура проекта](#структура-проекта)
- [Статус и планы](#статус-и-планы)
- [Лицензия](#лицензия)

---

## О модуле

**ORB RBAC** закрывает две задачи:

1. **Управление** — создание, изменение и удаление ролей и прав, назначение ролей пользователям.
2. **Проверка доступа** — единая точка ответа на вопрос «доступно ли пользователю это действие / пункт
   системы»: по роли, по праву, по списку прав (любое / все), с исключением `AccessDenied`.

Модуль спроектирован как набор небольших независимых слоёв: доменные модели-значения, коллекции,
PDO-репозитории и `AccessChecker`. Каждый слой можно использовать отдельно, а хранилище — заменить
своей реализацией интерфейса-репозитория.

---

## Возможности

**Управление доступом**

- Роли с набором прав: `Role` (`name`, `description`, `permissions`).
- Права как самостоятельные сущности: `Permission` (`name`, `description`).
- Пользователь с набором ролей: `User` (`id`, `email`, `roles`).
- Назначение/снятие ролей в неизменяемом стиле: `withRole()`, `withoutRole()`.

**Проверка прав**

- `User::hasPermission()`, `hasRole()`, `hasAnyPermission()`, `hasAllPermissions()`.
- `AccessChecker`: `can()`, `canById()`, `canAny()`, `canAll()`, `denyUnless()`.
- Исключение `AccessDenied` с полем `$permission` — удобно ловить и логировать.

**Хранение**

- Репозитории на PDO: роли, права, пользователи.
- Транзакции при сохранении/удалении, пакетная загрузка прав (без N+1).
- Интерфейсы `IRoleRepository`, `IPermissionRepository`, `IUserRepository` — легко подменить реализацию.

**Коллекции**

- `RolesCollection` и `PermissionsCollection`: дедупликация по имени, `union`, `intersects`,
  `containsAll`, `with`/`without`, `has`, `isEmpty`, `count`, итерация через `foreach`.

---

## Архитектура

| Слой | Классы | Назначение |
|---|---|---|
| Доменные модели | `Role`, `Permission`, `User`, `UserId` | Иммутабельные (`readonly`/неизменяемые) объекты предметной области |
| Коллекции | `RolesCollection`, `PermissionsCollection` | Упорядоченные наборы без дублей, операции объединения/пересечения |
| Репозитории (интерфейсы) | `IRoleRepository`, `IPermissionRepository`, `IUserRepository` | Контракты хранения |
| Репозитории (PDO) | `PdoRoleRepository`, `PdoPermissionRepository`, `PdoUserRepository`, `UserHydrator` | Реализация на PDO/MySQL |
| Проверка доступа | `AccessChecker`, `AccessDenied` | Проверка прав и отказ в доступе |

Маппинг namespace → каталог (PSR-4, `composer.json`):

| Namespace | Каталог |
|---|---|
| `F16inkin\ORB\RBAC\User` | `src/User` |
| `F16inkin\ORB\RBAC\Roles` | `src/Roles` |
| `F16inkin\ORB\RBAC\Permissions` | `src/Permissions` |
| `F16inkin\ORB\RBAC\Authorizer` | `src/AccessChecker` |
| `F16inkin\ORB\RBAC\Test` | `src/Test` |

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : "назначены"
    ROLES ||--o{ USER_ROLES : "назначена"
    ROLES ||--o{ ROLE_PERMISSIONS : "включает"
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : "входит в"
```

---

## Модель данных

> Схема ниже — **ориентир**, восстановленный по SQL-запросам репозиториев. Типы и длины полей
> подберите под свой проект.

| Таблица | Назначение | Ключевые поля |
|---|---|---|
| `users` | Пользователи | `id` (PK), `email` (UNIQUE) |
| `roles` | Роли | `name` (PK), `description` |
| `permissions` | Права | `name` (PK), `description` |
| `user_roles` | Роли пользователя | `user_id`, `role_name` (PK пара) |
| `role_permissions` | Права роли | `role_name`, `permission_name` (PK пара) |

```sql
CREATE TABLE users (
    id    VARCHAR(36)  NOT NULL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE
) ENGINE = InnoDB;

CREATE TABLE roles (
    name        VARCHAR(64)  NOT NULL PRIMARY KEY,
    description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE = InnoDB;

CREATE TABLE permissions (
    name        VARCHAR(128) NOT NULL PRIMARY KEY,
    description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE = InnoDB;

CREATE TABLE user_roles (
    user_id   VARCHAR(36) NOT NULL,
    role_name VARCHAR(64) NOT NULL,
    PRIMARY KEY (user_id, role_name),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id)   REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_name) REFERENCES roles(name) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE role_permissions (
    role_name       VARCHAR(64)  NOT NULL,
    permission_name VARCHAR(128) NOT NULL,
    PRIMARY KEY (role_name, permission_name),
    CONSTRAINT fk_role_permissions_role       FOREIGN KEY (role_name)       REFERENCES roles(name)       ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_name) REFERENCES permissions(name) ON DELETE CASCADE
) ENGINE = InnoDB;
```

Модуль использует MySQL-синтаксис `INSERT ... ON DUPLICATE KEY UPDATE` и явно удаляет связи при
`delete()`, поэтому `ON DELETE CASCADE` в схеме — подстраховка, а не обязательное условие.

---

## Установка

**Требования**

- PHP **>= 8.2** (`readonly`-классы, `strict_types`)
- `ext-pdo` и PDO-драйвер MySQL/MariaDB
- Composer

**Подключение**

```bash
composer install
```

Пакет не публикуется на Packagist, поэтому как зависимость его подключают через VCS-репозиторий:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/<your-account>/orb_rbac" }
  ],
  "require": {
    "f16inkin/orb-rbac": "*"
  }
}
```

**Настройка DI (пример для ORB engine)**

```php
// configs/dependencies.php
use F16inkin\ORB\RBAC\Permissions\IPermissionRepository;
use F16inkin\ORB\RBAC\Permissions\PdoPermissionRepository;
use F16inkin\ORB\RBAC\Roles\IRoleRepository;
use F16inkin\ORB\RBAC\Roles\PdoRoleRepository;
use F16inkin\ORB\RBAC\User\IUserRepository;
use F16inkin\ORB\RBAC\User\PdoUserRepository;

return [
    PDO::class => DI\factory(fn () => new PDO(
        $_ENV['DB_DSN'],
        $_ENV['DB_USER'],
        $_ENV['DB_PASSWORD'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    )),
    IPermissionRepository::class => DI\get(PdoPermissionRepository::class),
    IRoleRepository::class       => DI\get(PdoRoleRepository::class),
    IUserRepository::class       => DI\get(PdoUserRepository::class),
];
```

---

## Быстрый старт

### 1. Права и роли

```php
use F16inkin\ORB\RBAC\Permissions\Permission;
use F16inkin\ORB\RBAC\Permissions\PermissionsCollection;
use F16inkin\ORB\RBAC\Permissions\PdoPermissionRepository;
use F16inkin\ORB\RBAC\Roles\PdoRoleRepository;
use F16inkin\ORB\RBAC\Roles\Role;

// $pdo — готовый экземпляр PDO (см. «Установка → Настройка DI»)
$permissionRepository = new PdoPermissionRepository($pdo);
$roleRepository       = new PdoRoleRepository($pdo);

// Права
$permissionRepository->save(new Permission('users.view', 'Просмотр пользователей'));
$permissionRepository->save(new Permission('users.edit', 'Редактирование пользователей'));

// Роль с набором прав
$roleRepository->save(new Role(
    name: 'admin',
    description: 'Администратор',
    permissions: PermissionsCollection::fromIterable([
        new Permission('users.view', 'Просмотр пользователей'),
        new Permission('users.edit', 'Редактирование пользователей'),
    ]),
));

// Роль без прав
$roleRepository->save(new Role('guest', 'Гость', PermissionsCollection::empty()));
```

### 2. Назначение роли пользователю

```php
use F16inkin\ORB\RBAC\User\PdoUserRepository;
use F16inkin\ORB\RBAC\User\UserHydrator;

$userRepository = new PdoUserRepository($pdo, new UserHydrator());

$user = $userRepository->findByEmail('alice@example.com');
$role = $roleRepository->findByName('admin');

if ($user !== null && $role !== null) {
    $userRepository->save($user->withRole($role));        // добавить роль
    // $userRepository->save($user->withoutRole('guest'));  // снять роль
}
```

---

## Проверка доступа

```php
use F16inkin\ORB\RBAC\Authorizer\AccessChecker;
use F16inkin\ORB\RBAC\Authorizer\AccessDenied;

$checker = new AccessChecker($userRepository);

// Точечные проверки
$checker->can($user, 'users.edit');            // есть ли право у пользователя
$checker->canById($user->id, 'users.edit');    // то же, но пользователь подгружается по id

// Любое из прав / все права
$checker->canAny($user, 'users.edit', 'users.view');
$checker->canAll($user, 'users.view', 'users.edit');

// Исключение при отказе
try {
    $checker->denyUnless($user, 'users.delete');
} catch (AccessDenied $e) {
    echo $e->permission;   // имя недостающего права
    echo $e->getMessage(); // "Access denied: missing permission 'users.delete'"
}

// Прямые проверки на модели пользователя
$user->hasRole('admin');
$user->hasPermission('users.view');
$user->hasAnyPermission('users.edit', 'users.view');
$user->hasAllPermissions('users.view', 'users.edit');
```

Права пользователя — это **объединение прав всех его ролей**:

```text
user -> roles -> permissions (union) -> PermissionsCollection (кэш на экземпляре User)
```

Результат объединения вычисляется один раз при первом обращении (`User::permissions()`) и кэшируется
в объекте; дубликаты прав из разных ролей схлопываются по имени.

---

## Коллекции

```php
use F16inkin\ORB\RBAC\Roles\RolesCollection;

// $admin, $guest — ранее загруженные роли (например, через IRoleRepository::findByName())
$roles = RolesCollection::fromIterable([$admin, $guest]);

$roles->has('admin');            // true
$roles->count();                 // 2
$roles->isEmpty();               // false
$roles->intersects($otherRoles); // есть ли общие роли
$roles->containsAll($subset);    // содержит ли все роли из subset
$roles->with($managerRole);      // новая коллекция с добавленной/заменённой ролью
$roles->without('guest');        // новая коллекция без роли

$union = RolesCollection::union([$rolesA, $rolesB]); // объединение нескольких коллекций
```

`PermissionsCollection` поддерживает `empty()`, `fromIterable()`, `union()`, `has()`, `isEmpty()`,
`count()` и итерацию.

---

## Принципы реализации

- **Иммутабельность.** `Role` и `Permission` — `final readonly`, `UserId` — объект-значение с проверкой.
  Изменение состава ролей/прав возвращает новый объект.
- **Валидация на входе.** Пустое имя роли или права — `InvalidArgumentException`.
- **Дедупликация.** Коллекции хранят элементы по имени — одинаковые имена не дублируются.
- **Транзакции.** `save()` и `delete()` в PDO-репозиториях обёрнуты в `beginTransaction`/`commit`
  с `rollBack` при ошибке.
- **Экономия запросов.** Роли и права для нескольких пользователей/ролей загружаются пакетно
  (`IN (...)`) — без N+1.
- **Проверка — отдельный сервис.** `AccessChecker` ничего не знает о хранилище, кроме `IUserRepository`,
  и легко тестируется с моками.

---

## Структура проекта

```text
src/
├── AccessChecker/
│   ├── AccessChecker.php        # can / canById / canAny / canAll / denyUnless
│   └── AccessDenied.php         # исключение с полем $permission
├── Permissions/
│   ├── Permission.php           # доменная модель права
│   ├── PermissionsCollection.php # коллекция прав
│   ├── IPermissionRepository.php
│   ├── PdoPermissionRepository.php
│   └── PermissionsManager.php   # заготовка под будущий менеджер
├── Roles/
│   ├── Role.php                 # доменная модель роли
│   ├── RolesCollection.php      # коллекция ролей
│   ├── IRoleRepository.php
│   └── PdoRoleRepository.php
├── User/
│   ├── User.php                 # пользователь: роли, права, проверки
│   ├── UserId.php               # объект-значение идентификатора
│   ├── UserHydrator.php         # сборка User из строк БД
│   ├── IUserRepository.php
│   └── PdoUserRepository.php
└── Test/
    └── Controllers/TestController.php  # демо-контроллер
```

---

## Статус и планы

- [x] Доменные модели `Role`, `Permission`, `User` и коллекции
- [x] PDO-репозитории ролей, прав и пользователей
- [x] `AccessChecker` и `AccessDenied`
- [ ] Автотесты (PHPUnit)
- [ ] `PermissionsManager` — управление правами/ролями на уровне сервиса
- [ ] Нормализация имён (trim/регистр), объект-значение `RoleName`
- [ ] Кэширование прав вне экземпляра `User` (PSR-16)

---

## Лицензия

[GPL-3.0-only](LICENSE)
