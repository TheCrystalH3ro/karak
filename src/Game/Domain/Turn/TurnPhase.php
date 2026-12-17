<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn;

abstract readonly class TurnPhase
{
    abstract public function state(): TurnState;
}
