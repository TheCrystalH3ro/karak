<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Models\User;

interface UserRepositoryInterface
{
    public function get(int $id) : ?User;
    public function save(User $user) : void;
    public function persist(User $user) : void;

    public function findByUsername(string $username) : ?User;
}
