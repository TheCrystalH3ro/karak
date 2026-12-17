<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Event;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\Version;

final readonly class TokenChanged extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public Position $position,
        public ?Token $token = null
    )
    {
        return parent::__construct($gameId, $version);
    }
}
