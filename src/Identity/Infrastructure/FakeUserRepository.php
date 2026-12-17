<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure;

use App\Identity\User;
use App\Identity\UserRepository;
use Override;

final class FakeUserRepository implements UserRepository
{
    /**
     * @var array<int, User>
     */
    private array $users = [];

    private int $lastInsertId =  1;

    #[Override]
    public function get(int $id): ?User
    {
        if(!array_key_exists($id, $this->users))
            return null;

        return $this->users[$id];
    }

    #[Override]
    public function save(User $user): void
    {
        if ($user->id() === null)
            $user->setId($this->lastInsertId++);

        $id = $user->id();

        $this->users[$id] = $user;
    }

    #[Override]
    public function persist(User $user): void
    {
        $this->save($user);
    }

    #[Override]
    public function findByUsername(string $username): ?User
    {
        foreach($this->users as $user)
        {
            if ($user->username() === $username)
                return $user;
        }

        return null;
    }
}
