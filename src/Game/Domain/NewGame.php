<?php

declare(strict_types=1);

namespace App\Game\Domain;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Hero\Health;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Turn\Turn;
use InvalidArgumentException;

final readonly class NewGame
{
    /** @param array<int, Hero> $heroes */
    private function __construct(
        public Turn $turn,
        public array $heroes,
        public Dungeon $dungeon
    ) {}

    /** @param list<PlayerId> $players */
    public static function standard(array $players): self
    {
        $ids = array_map(fn (PlayerId $player) => $player->value, $players);
        sort($ids);

        if (count($ids) < 2)
            throw new InvalidArgumentException('Hra potrebuje aspoň dvoch hráčov.');

        if (count(array_unique($ids)) !== count($ids))
            throw new InvalidArgumentException('Hráči sa nesmú opakovať.');

        $heroes = [];

        foreach ($ids as $id)
            $heroes[$id] = new Hero(new Position(0, 0), Health::MAX);

        return new self(
            Turn::start(new PlayerId($ids[0])),
            $heroes,
            Dungeon::startingWith(new TunnelTile([Direction::North, Direction::East, Direction::South, Direction::West]))
        );
    }
}
