<?php

declare(strict_types=1);

namespace App\Game\Application\Query;

interface GameStateReader
{
    public function read(GetGameState $query): ?GameStateView;
}
