<?php

declare(strict_types=1);

namespace App\Game\Application\Query;

final readonly class GameStateView
{
    /**
     * @param list<int> $turnOrder
     * @param array<string, int> $inventoryCapacity
     * @param array<string, mixed>|null $pendingItem
     * @param list<array<string, mixed>> $players
     * @param list<array<string, mixed>> $tiles
     */
    public function __construct(
        public int $sessionId,
        public int $localUserId,
        public int $version,
        public string $status,
        public int $activeUserId,
        public array $turnOrder,
        public string $turnState,
        public int $movesRemaining,
        public int $turnNumber,
        public array $inventoryCapacity,
        public ?array $pendingItem,
        public array $players,
        public array $tiles
    ) {}

    public function toArray(): array
    {
        return [
            'sessionId' => $this->sessionId,
            'localUserId' => $this->localUserId,
            'version' => $this->version,
            'status' => $this->status,
            'activeUserId' => $this->activeUserId,
            'turnOrder' => $this->turnOrder,
            'turnState' => $this->turnState,
            'movesRemaining' => $this->movesRemaining,
            'turnNumber' => $this->turnNumber,
            'inventoryCapacity' => $this->inventoryCapacity,
            'pendingItem' => $this->pendingItem,
            'players' => $this->players,
            'tiles' => $this->tiles
        ];
    }
}
