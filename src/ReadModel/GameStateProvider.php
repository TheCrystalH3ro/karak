<?php

declare(strict_types=1);

namespace App\ReadModel;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Inventory;
use App\Entity\Models\GameSession;
use App\Enums\TurnState;
use App\Serializer\DungeonSerializer;
use App\Serializer\InventorySerializer;

final class GameStateProvider
{
    public function __construct(
        private readonly DungeonSerializer $dungeonSerializer,
        private readonly InventorySerializer $inventorySerializer
    )
    {
    }

    public function build(GameSession $session, int $localUserId): array
    {
        $dungeon = $this->dungeonSerializer->deserialize($session->getDungeonState());
        $tokens = $dungeon->getTokens();

        $tiles = [];

        foreach ($dungeon->getTiles() as $key => $tile)
        {
            $tiles[] = [
                'position' => Position::fromString((string) $key)->toArray(),
                'tile' => $tile->serialize(),
                'token' => isset($tokens[$key]) ? $tokens[$key]->toPublicArray() : null
            ];
        }

        $players = [];

        foreach ($session->getHeroRecords() as $hero)
        {
            $inventory = $this->inventorySerializer->deserialize($hero->getInventoryState());

            $players[] = [
                'userId' => $hero->getUser()->getId(),
                'username' => $hero->getUser()->getUsername(),
                'position' => $hero->getPosition()->toArray(),
                'health' => $hero->getHealth(),
                'maxHealth' => Hero::MAX_HEALTH
            ] + InventoryView::of($inventory);
        }

        $order = array_flip($session->getTurnOrder());
        usort($players, fn (array $a, array $b) => $order[$a['userId']] <=> $order[$b['userId']]);

        return [
            'sessionId' => $session->getId(),
            'localUserId' => $localUserId,
            'version' => $session->getStateVersion(),
            'status' => $session->getGameStatus()->value,
            'activeUserId' => $session->getActiveUserId(),
            'turnState' => $session->getTurnState(),
            'movesRemaining' => $session->getMovesRemaining(),
            'turnNumber' => $session->getTurnNumber(),
            'players' => $players,
            'tiles' => $tiles,
            'turnOrder' => $session->getTurnOrder(),
            'inventoryCapacity' => Inventory::capacities(),
            'pendingItem' => $session->getTurnState() === TurnState::AwaitingLootChoice ? $session->getPendingItemState() : null,
        ];
    }
}
