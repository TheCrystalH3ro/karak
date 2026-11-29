<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Entity\Item;
use App\Enums\CombatResult;
use App\Enums\LootOutcome;
use App\Enums\TurnState;
use Override;

class CombatResultEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $userId,
        public readonly CombatResult $result,
        public readonly int $heroHealth,
        public readonly TurnState $turnState,
        public readonly ?Position $newPosition = null,
        public readonly ?Item $loot = null,
        public readonly LootOutcome $lootOutcome = LootOutcome::None
    ) {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function getEventType(): string
    {
        return 'CombatResult';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'result' => $this->result->toString(),
            'heroHealth' => $this->heroHealth,
            'turnState' => $this->turnState->value,
            'newPosition' => $this->newPosition?->toArray(),
            'loot' => $this->loot === null ? null : [
                'item' => $this->loot->serialize(),
                'outcome' => $this->lootOutcome->value
            ]
        ];
    }
}
