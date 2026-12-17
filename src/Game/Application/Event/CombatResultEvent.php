<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\LootOutcome;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Turn\TurnState;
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
    public function eventType(): string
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
