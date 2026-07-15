<?php

declare(strict_types=1);

namespace App\Entity\Tiles;

use App\Entity\DungeonTile;
use App\Signals\TileActionSignal;
use Override;

readonly class TunnelTile extends DungeonTile
{
    #[Override]
    public function onTilePlaced(): ?TileActionSignal
    {
        return null;
    }

    #[Override]
    public function getTypeName(): string
    {
        return "tunnel";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->getTypeName(),
            "exits" => $this->serializeExits()
        ];
    }
}
