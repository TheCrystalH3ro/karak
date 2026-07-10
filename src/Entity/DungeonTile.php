<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enums\Direction;
use App\Signals\TileActionSignal;

readonly abstract class DungeonTile
{
    /**
    * @param list<Direction> $exits
    */
    public function __construct(
        private array $exits
    )
    {}

    public function hasOpening(Direction $direction) : bool
    {
        return in_array($direction, $this->exits);
    }

    public abstract function onTilePlaced(): ?TileActionSignal;

    protected function serializeExits(): array
    {
        return array_map(fn(Direction $d) => $d->toString(), $this->exits);
    }

    public abstract function serialize(): array;
}
