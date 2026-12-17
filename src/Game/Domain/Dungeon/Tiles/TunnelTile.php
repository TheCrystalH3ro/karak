<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tiles;

use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\Signal\TileActionSignal;
use Override;

readonly class TunnelTile extends Tile
{
    #[Override]
    public function onTilePlaced(): ?TileActionSignal
    {
        return null;
    }

    #[Override]
    public function typeName(): string
    {
        return "tunnel";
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
