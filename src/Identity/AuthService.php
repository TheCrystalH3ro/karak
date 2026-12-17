<?php

declare(strict_types=1);

namespace App\Identity;

use App\Identity\User;
use App\Identity\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AuthService
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository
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
