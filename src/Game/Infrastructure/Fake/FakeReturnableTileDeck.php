<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\TileDeck;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use Override;

final class FakeReturnableTileDeck implements TileDeck
{
    /** @var list<Tile> */
    public array $returned = [];

    #[Override]
    public function draw(Direction $opening): Tile
    {
        return new TunnelTile([Direction::North]);
    }

    #[Override]
    public function return(Tile $tile): void
    {
        $this->returned[] = $tile;
    }
}
