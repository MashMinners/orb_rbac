<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\Permissions;

final readonly class Permission
{
    public function __construct(
        public string $name,
        public string $description,
    ) {}

}