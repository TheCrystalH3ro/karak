<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepositoryInterface;
use App\Requests\AuthRegisterRequest;
use App\Service\AuthService;
use LogicException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    #[Route('/api/login', methods: ['POST'])]
    public function login(): void
    {
        throw new LogicException("Invalid login method called");
    }

    #[Route('/api/register', methods: ['POST'])]
    public function register(#[MapRequestPayload()] AuthRegisterRequest $request) : JsonResponse
    {
        $username = $request->username;
        $password = $request->password;

        if ($this->userRepository->findByUsername($username) !== null)
            return new JsonResponse(["error" => ["username" => "Username is already taken"]], JsonResponse::HTTP_CONFLICT);

        $this->authService->register($username, $password);

        return new JsonResponse(["status" => "success"], JsonResponse::HTTP_CREATED);
    }
}
