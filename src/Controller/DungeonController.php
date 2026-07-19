<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Models\User;
use App\Enums\Direction;
use App\Mercure\GameSessionTopicResolver;
use App\Message\Command\AttackCommand;
use App\Message\Command\MoveCommand;
use App\Repository\HeroRepositoryInterface;
use App\Requests\MoveRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final class DungeonController
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly TokenFactoryInterface $tokenFactory,
        private readonly GameSessionTopicResolver $topicResolver,
        private readonly HeroRepositoryInterface $heroRepository
    ) {
    }

    #[Route('/api/{sessionId}/subscribe', methods: ['GET'])]
    public function subscribe(int $sessionId, #[CurrentUser()] User $user) : Response
    {
        $userId = $user->getId();

        if ($this->heroRepository->findByGameSessionAndUser($sessionId, $userId) == null)
            return new JsonResponse(['errors' => ['sessionId' => 'User not found in requested session']], JsonResponse::HTTP_NOT_FOUND);

        $topic = $this->topicResolver->resolve($sessionId);
        $token = $this->tokenFactory->create(subscribe: [$topic]);

        return new JsonResponse(['status' => 'ok', 'token' => $token]);
    }

    #[Route('/api/{sessionId}/move', methods: ['POST'])]
    public function move(#[MapRequestPayload()] MoveRequest $request, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $userId = $user->getId();

        if ($this->heroRepository->findByGameSessionAndUser($sessionId, $userId) == null)
            return new JsonResponse(['errors' => ['sessionId' => 'User not found in requested session']], JsonResponse::HTTP_NOT_FOUND);

        $direction = Direction::fromString($request->direction);

        $this->bus->dispatch(new MoveCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $userId,
            direction: $direction
        ));

        return new JsonResponse(['status' => 'accepted'], JsonResponse::HTTP_ACCEPTED);
    }

    #[Route('/api/{sessionId}/attack', methods: ['POST'])]
    public function attack(int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $userId = $user->getId();

        if ($this->heroRepository->findByGameSessionAndUser($sessionId, $userId) == null)
            return new JsonResponse(['errors' => ['sessionId' => 'User not found in requested session']], JsonResponse::HTTP_NOT_FOUND);

        $this->bus->dispatch(new AttackCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $userId
        ));

        return new JsonResponse(['status' => 'accepted'], JsonResponse::HTTP_ACCEPTED);
    }
}
