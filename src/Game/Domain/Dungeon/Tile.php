<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use App\Game\Domain\Dungeon\Signal\TileActionSignal;
use App\Game\Domain\SerializableEntity;

readonly abstract class Tile implements SerializableEntity
{
    private Exits $exits;

    /**
    * @param list<Direction> $exits
    */
    public function __construct(array $exits)
    {
        $this->exits = new Exits(...$exits);
    }

    public function hasOpening(Direction $direction) : bool
    {
        return $this->exits->has($direction);
    }

    public abstract function onTilePlaced(): ?TileActionSignal;

    protected function serializeExits(): array
    {
        return array_map(fn(Direction $d) => $d->toString(), $this->exits->all());
    }
}
