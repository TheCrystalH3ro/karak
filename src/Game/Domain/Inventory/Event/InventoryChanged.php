<?php

declare(strict_types=1);

namespace App\Game\Domain\Inventory\Event;

use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Version;

final readonly class InventoryChanged extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public PlayerId $playerId,
        public Inventory $inventory
    )
    {
        return parent::__construct($gameId, $version);
    }
}
