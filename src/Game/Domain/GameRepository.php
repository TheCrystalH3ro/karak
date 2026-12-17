<?php

declare(strict_types=1);

namespace App\Game\Domain;

use App\Game\Domain\Game;

interface GameRepository
{
    public function get(GameId $id): ?Game;

    public function save(Game $game): void;

    public function create(NewGame $new): GameId;
}
