<?php

declare(strict_types=1);

namespace F16inkin\ORB\RBAC\User;

interface IUserRepository
{
    public function findById(UserId $id): ?User;
    public function findByEmail(string $email): ?User;
    /** @return iterable<User> */
    public function all(): iterable;
    public function save(User $user): void;
    public function delete(UserId $id): void;
}