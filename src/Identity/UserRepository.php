<?php

declare(strict_types=1);

namespace App\Identity;

interface UserRepository
{
    public function get(int $id) : ?User;
    public function save(User $user) : void;
    public function persist(User $user) : void;

    public function findByUsername(string $username) : ?User;
}
