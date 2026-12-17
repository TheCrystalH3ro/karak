<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tiles;

use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\Signal\TileActionSignal;
use App\Game\Domain\Dungeon\Signal\TokenDrawRequestSignal;
use Override;

readonly class RoomTile extends Tile
{
    #[Override]
    public function onTilePlaced(): ?TileActionSignal
    {
        return new TokenDrawRequestSignal();
    }

    #[Override]
    public function typeName(): string
    {
        return "room";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->typeName(),
            "exits" => $this->serializeExits()
        ];
    }
}
