<?php

declare(strict_types=1);

namespace App\Entity\Tiles;

use App\Entity\DungeonTile;
use App\Signals\TileActionSignal;
use App\Signals\TokenDrawRequestSignal;
use Override;

readonly class RoomTile extends DungeonTile
{
    #[Override]
    public function onTilePlaced(): ?TileActionSignal
    {
        return new TokenDrawRequestSignal();
    }

    #[Override]
    public function getTypeName(): string
    {
        return "room";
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
