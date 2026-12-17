<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\TileDeck;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use Override;

readonly class FakeTileDeck implements TileDeck
{
    #[Override]
    public function draw(Direction $entrance): Tile
    {
        $exits = [
            $entrance
        ];

        return new RoomTile($exits);
    }

    #[Override]
    public function return(Tile $tile): void
    {
    }
}
