<?php

declare(strict_types=1);

namespace App\Game\UI\Http;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Command\AttackCommand;
use App\Game\Application\Command\MoveCommand;
use App\Game\Application\Command\OpenChestCommand;
use App\Game\Application\Command\PickupItemCommand;
use App\Game\Application\Command\ResolveLootCommand;
use App\Game\Application\CommandId;
use App\Game\Application\CommandSubmission;
use App\Game\Application\Exceptions\CommandNotAllowed;
use App\Game\Application\Exceptions\NotInGame;
use App\Game\Application\Query\GameStateReader;
use App\Game\Application\Query\GetGameState;
use App\Game\Application\SubscribeToGame;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\GameId;
use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\PlayerId;
use App\Game\UI\Http\Request\ItemSlotRequest;
use App\Game\UI\Http\Request\MoveRequest;
use App\Game\UI\Http\Request\PickupRequest;
use App\Game\UI\Http\Request\ResolveLootRequest;
use App\Identity\User;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/{sessionId}', requirements: ['sessionId' => '[1-9]\d*'])]
final class DungeonController
{
    public function __construct(
        private readonly CommandSubmission $commands,
        private readonly GameStateReader $gameState,
        private readonly SubscribeToGame $subscribe,
    ) {
    }

    #[Route('/state', methods: ['GET'])]
    public function state(int $sessionId, #[CurrentUser()] User $user): JsonResponse
    {
        $view = $this->gameState->read(new GetGameState(new GameId($sessionId), new PlayerId($user->id())));

        if ($view === null)
            throw ApiException::of(ErrorCode::NotInSession);

        return new JsonResponse($view->toArray());
    }

    #[Route('/subscribe', methods: ['GET'])]
    public function subscribe(int $sessionId, #[CurrentUser()] User $user) : Response
    {
        try {
            $subscription = ($this->subscribe)(new GameId($sessionId), new PlayerId($user->id()));
        } catch (NotInGame) {
            throw ApiException::of(ErrorCode::NotInSession);
        }

        return new JsonResponse([
            'status' => 'ok',
            'token' => $subscription->token,
            'hubUrl' => $subscription->hubUrl,
            'topics' => $subscription->topics
        ]);
    }

    #[Route('/move', methods: ['POST'])]
    public function move(#[MapRequestPayload()] MoveRequest $request, Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        $direction = Direction::fromString($request->direction);

        return $this->submit(new MoveCommand(
                commandId: $this->commandId($http),
                sessionId: $sessionId,
                userId: $user->id(),
                direction: $direction
            )
        );
    }

    #[Route('/attack', methods: ['POST'])]
    public function attack(Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        return $this->submit(new AttackCommand(
                commandId: $this->commandId($http),
                sessionId: $sessionId,
                userId: $user->id()
            )
        );
    }

    #[Route('/loot', methods: ['POST'])]
    public function loot(#[MapRequestPayload()] ResolveLootRequest $request, Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        return $this->submit(new ResolveLootCommand(
            commandId: $this->commandId($http),
            sessionId: $sessionId,
            userId: $user->id(),
            keepNew: $request->keepNew,
            discard: $this->slot($request->discard)
        ));
    }

    #[Route('/pickup', methods: ['POST'])]
    public function pickup(#[MapRequestPayload()] PickupRequest $request, Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        return $this->submit(new PickupItemCommand(
            commandId: $this->commandId($http),
            sessionId: $sessionId,
            userId: $user->id(),
            discard: $this->slot($request->discard)
        ));
    }

    #[Route('/open-chest', methods: ['POST'])]
    public function openChest(Request $http, int $sessionId, #[CurrentUser()] User $user) : JsonResponse
    {
        return $this->submit(new OpenChestCommand(
            commandId: $this->commandId($http),
            sessionId: $sessionId,
            userId: $user->id()
        ));
    }

    private function submit(ActionCommand $command): JsonResponse
    {
        try {
            $this->commands->submit($command);
        } catch (NotInGame) {
            throw ApiException::of(ErrorCode::NotInSession);
        } catch (CommandNotAllowed $e) {
            throw ApiException::rejected($e->reason);
        }

        return new JsonResponse(['status' => 'accepted', 'commandId' => $command->commandId], JsonResponse::HTTP_ACCEPTED);
    }

    private function commandId(Request $http): string
    {
        $content = $http->getContent();
        $body = $content === '' ? [] : json_decode($content, true);
        $supplied = is_array($body) ? ($body['commandId'] ?? null) : null;

        if ($supplied === null)
            return CommandId::generate()->toString();

        try {
            return CommandId::fromString(is_string($supplied) ? $supplied : '')->toString();
        } catch (InvalidArgumentException) {
            throw ApiException::of(ErrorCode::ValidationFailed, ['commandId' => 'Must be a valid UUID']);
        }
    }

    private function slot(?ItemSlotRequest $request): ?InventorySlot
    {
        return $request === null ? null : new InventorySlot(ItemType::fromString($request->type), $request->index);
    }
}
