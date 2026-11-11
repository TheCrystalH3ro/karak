<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\ApiException;
use App\Entity\Models\User;
use App\Enums\Direction;
use App\Mercure\GameSessionTopicResolver;
use App\Message\Command\ActionCommand;
use App\Message\Command\AttackCommand;
use App\Message\Command\MoveCommand;
use App\ReadModel\GameStateProvider;
use App\Requests\MoveRequest;
use App\Service\ProcessAttackService;
use App\Service\ProcessMoveService;
use App\Service\SessionAccess;
use App\Service\TurnGuard;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Mercure\HubInterface;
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
        private readonly HubInterface $hub,
        private readonly GameSessionTopicResolver $topicResolver,
        private readonly SessionAccess $sessionAccess,
        private readonly TurnGuard $turnGuard,
        private readonly GameStateProvider $stateProvider,
    ) {
    }

    #[Route('/api/{sessionId}/state', requirements: ['sessionId' => '\d+'], methods: ['GET'])]
    public function state(int $sessionId, #[CurrentUser()] User $user): JsonResponse
    {
        $hero = $this->sessionAccess->requireHero($sessionId, $user->getId());

        return new JsonResponse($this->stateProvider->build($hero->getGameSession(), $user->getId()));
    }

    #[Route('/api/{sessionId}/subscribe', methods: ['GET'])]
    public function subscribe(int $sessionId, #[CurrentUser()] User $user) : Response
    {
        $this->sessionAccess->requireHero($sessionId, $user->getId());

        $topics = [
            $this->topicResolver->resolve($sessionId),
            $this->topicResolver->resolveForUser($sessionId, $user->getId())
        ];

        $token = $this->tokenFactory->create(subscribe: $topics);

        return new JsonResponse([
            'status' => 'ok',
            'token' => $token,
            'hubUrl' => $this->hub->getPublicUrl(),
            'topics' => $topics
        ]);
    }

    #[Route('/api/{sessionId}/move', methods: ['POST'])]
    public function move(#[MapRequestPayload()] MoveRequest $request, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $this->precheck($sessionId, $user, ProcessMoveService::ACCEPTED_STATES);

        $direction = Direction::fromString($request->direction);

        return $this->dispatch(new MoveCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $user->getId(),
            direction: $direction
        ));
    }

    #[Route('/api/{sessionId}/attack', methods: ['POST'])]
    public function attack(int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $this->precheck($sessionId, $user, ProcessAttackService::ACCEPTED_STATES);

        return $this->dispatch(new AttackCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $user->getId()
        ));
    }

    private function precheck(int $sessionId, User $user, array $acceptedStates): void
    {
        $hero = $this->sessionAccess->requireHero($sessionId, $user->getId());

        $reason = $this->turnGuard->check($hero->getGameSession(), $user->getId(), $acceptedStates);

        if ($reason !== null)
            throw ApiException::rejected($reason);
    }

    private function dispatch(ActionCommand $command): JsonResponse
    {
        $this->bus->dispatch($command);

        return new JsonResponse(
            ['status' => 'accepted', 'commandId' => $command->commandId],
            JsonResponse::HTTP_ACCEPTED
        );
    }
}
