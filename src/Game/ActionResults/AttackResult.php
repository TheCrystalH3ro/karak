<?php

declare(strict_types=1);

namespace App\Game\ActionResults;

use App\Common\Position;
use App\Entity\Item;
use App\Enums\CombatResult;
use App\Enums\LootOutcome;
use App\Game\ActionResult;

final class AttackResult implements ActionResult
{
    /**
     * @param array<int, int> $rolls
     */
    public function __construct(
        public CombatResult $result,
        public array $rolls,
        public ?Position $newPosition = null,
        public ?Item $drop = null,
        public LootOutcome $loot = LootOutcome::None
    ) {
    }
}
