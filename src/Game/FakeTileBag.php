<?php

declare(strict_types=1);

namespace App\Game;

use App\Entity\DungeonTile;
use App\Entity\Tiles\RoomTile;
use App\Enums\Direction;
use Override;

readonly class FakeTileBag implements TileBag
{
    #[Override]
    public function draw(Direction $entrance): DungeonTile
    {
        $exits = [
            $entrance
        ];

        return new RoomTile($exits);
    }

    #[Override]
    public function return(DungeonTile $tile): void
    {
    }
}