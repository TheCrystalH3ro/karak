<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\User;
use App\Repository\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AuthService
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    public function register(string $username, string $rawPassword) : void
    {
        $user = new User($username);

        $password = $this->passwordHasher->hashPassword($user, $rawPassword);

        $user->setPassword($password);

        $this->userRepository->save($user);
    }
}
