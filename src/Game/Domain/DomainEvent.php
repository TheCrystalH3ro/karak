<?php

declare(strict_types=1);

namespace App\Game\Domain;

abstract readonly class DomainEvent
{
    public function __construct(public GameId $gameId, public Version $version) {}
}
