<?php

declare(strict_types=1);

namespace App\Game\Domain\Exceptions;

use App\Game\Domain\PlayerId;
use DomainException;

final class PlayerNotInGame extends DomainException
{
    public function __construct(public readonly PlayerId $playerId)
    {
        parent::__construct("Hráč " . $playerId->value . " nie je v hre");
    }
}
