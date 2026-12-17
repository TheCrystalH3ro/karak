<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Identity\AuthService;
use App\Identity\UI\Http\Request\AuthRegisterRequest;
use App\Identity\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use LogicException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly UserRepository $userRepository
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
            throw $this->usernameTaken();

        try {
            $this->authService->register($username, $password);
        } catch (UniqueConstraintViolationException) {
            throw $this->usernameTaken();
        }

        return new JsonResponse(["status" => "success"], JsonResponse::HTTP_CREATED);
    }

    private function usernameTaken(): ApiException
    {
        return ApiException::of(ErrorCode::UsernameTaken, ['username' => 'Username is already taken']);
    }
}
