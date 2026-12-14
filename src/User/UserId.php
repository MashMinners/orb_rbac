<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\User;

final class UserId
{
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('User id must not be empty');
        }
    }
}