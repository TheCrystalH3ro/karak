<?php

declare(strict_types=1);

namespace App\Repository\Fake;

use App\Entity\Models\User;
use App\Repository\UserRepositoryInterface;
use Override;

final class FakeUserRepository implements UserRepositoryInterface
{
    /**
     * @var array<int, User>
     */
    private array $users = [];

    private int $lastInsertId =  0;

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
        if ($user->getId() === null)
            $user->setId($this->lastInsertId++);

        $id = $user->getId();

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
            if ($user->getUsername() === $username)
                return $user;
        }

        return null;
    }
}
