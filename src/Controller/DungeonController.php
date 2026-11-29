<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Entity\Models\User;
use App\Enums\Direction;
use App\Enums\ItemType;
use App\Game\ItemSlot;
use App\Mercure\GameSessionTopicResolver;
use App\Message\Command\ActionCommand;
use App\Message\Command\AttackCommand;
use App\Message\Command\MoveCommand;
use App\Message\Command\OpenChestCommand;
use App\Message\Command\PickupItemCommand;
use App\Message\Command\ResolveLootCommand;
use App\ReadModel\GameStateProvider;
use App\Repository\ProcessedCommandRepositoryInterface;
use App\Requests\ItemSlotRequest;
use App\Requests\MoveRequest;
use App\Requests\PickupRequest;
use App\Requests\ResolveLootRequest;
use App\Service\ProcessAttackService;
use App\Service\ProcessLootChoiceService;
use App\Service\ProcessMoveService;
use App\Service\ProcessOpenChestService;
use App\Service\ProcessPickupService;
use App\Service\SessionAccess;
use App\Service\TurnGuard;
use Closure;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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
        private readonly ProcessedCommandRepositoryInterface $processedCommands
    ) {
    }

    private function precheck(int $sessionId, User $user, array $acceptedStates): void
    {
        $hero = $this->sessionAccess->requireHero($sessionId, $user->getId());

        $reason = $this->turnGuard->check($hero->getGameSession(), $user->getId(), $acceptedStates);

        if ($reason !== null)
            throw ApiException::rejected($reason);
    }

    private function accept(Request $http, int $sessionId, User $user, array $acceptedStates, Closure $build): JsonResponse
    {
        $commandId = $this->commandId($http);
        $hero = $this->sessionAccess->requireHero($sessionId, $user->getId());

        if ($this->processedCommands->get($commandId) === null)
        {
            $reason = $this->turnGuard->check($hero->getGameSession(), $user->getId(), $acceptedStates);

            if ($reason !== null)
                throw ApiException::rejected($reason);

            $this->bus->dispatch($build($commandId));
        }

        return new JsonResponse(['status' => 'accepted', 'commandId' => $commandId], JsonResponse::HTTP_ACCEPTED);
    }

    private function commandId(Request $http): string
    {
        $content = $http->getContent();
        $body = $content === '' ? [] : json_decode($content, true);
        $supplied = is_array($body) ? ($body['commandId'] ?? null) : null;

        if ($supplied === null)
            return Uuid::v4()->toRfc4122();

        if (!is_string($supplied) || !Uuid::isValid($supplied))
            throw ApiException::of(ErrorCode::ValidationFailed, ['commandId' => 'Must be a valid UUID']);

        return strtolower($supplied);
    }

    private function dispatch(ActionCommand $command): JsonResponse
    {
        $this->bus->dispatch($command);

        return new JsonResponse(
            ['status' => 'accepted', 'commandId' => $command->commandId],
            JsonResponse::HTTP_ACCEPTED
        );
    }

    private function slot(?ItemSlotRequest $request): ?ItemSlot
    {
        return $request === null ? null : new ItemSlot(ItemType::fromString($request->type), $request->index);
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
    public function move(#[MapRequestPayload()] MoveRequest $request, Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $direction = Direction::fromString($request->direction);

        return $this->accept($http, $sessionId, $user, ProcessMoveService::ACCEPTED_STATES,
            fn (string $id) => new MoveCommand(
                commandId: $id,
                sessionId: $sessionId,
                userId: $user->getId(),
                direction: $direction
            )
        );
    }

    #[Route('/api/{sessionId}/attack', methods: ['POST'])]
    public function attack(Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        return $this->accept($http, $sessionId, $user, ProcessAttackService::ACCEPTED_STATES,
            fn (string $id) => new AttackCommand(
                commandId: $id,
                sessionId: $sessionId,
                userId: $user->getId()
            )
        );
    }

    #[Route('/api/{sessionId}/loot', requirements: ['sessionId' => '\d+'], methods: ['POST'])]
    public function loot(#[MapRequestPayload()] ResolveLootRequest $request, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $this->precheck($sessionId, $user, ProcessLootChoiceService::ACCEPTED_STATES);

        return $this->dispatch(new ResolveLootCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $user->getId(),
            keepNew: $request->keepNew,
            discard: $this->slot($request->discard)
        ));
    }

    #[Route('/api/{sessionId}/pickup', requirements: ['sessionId' => '\d+'], methods: ['POST'])]
    public function pickup(#[MapRequestPayload()] PickupRequest $request, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $this->precheck($sessionId, $user, ProcessPickupService::ACCEPTED_STATES);

        return $this->dispatch(new PickupItemCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $user->getId(),
            discard: $this->slot($request->discard)
        ));
    }

    #[Route('/api/{sessionId}/open-chest', requirements: ['sessionId' => '\d+'], methods: ['POST'])]
    public function openChest(int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $this->precheck($sessionId, $user, ProcessOpenChestService::ACCEPTED_STATES);

        return $this->dispatch(new OpenChestCommand(
            commandId: Uuid::v4()->toRfc4122(),
            sessionId: $sessionId,
            userId: $user->getId()
        ));
    }
}
