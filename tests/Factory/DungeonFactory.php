<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Token;
use App\Game\Infrastructure\Fake\FakeTokenBag;

final class DungeonFactory
{
    public static function dungeon() : Dungeon
    {
        return Dungeon::startingWith(new TunnelTile([Direction::North, Direction::West]));
    }

    public static function withTunnelWest(?Token $token = null): Dungeon
    {
        $dungeon = self::dungeon();
        $dungeon->placeTile(new Position(0, 0), Direction::West, new TunnelTile([Direction::East]), new FakeTokenBag());

        if ($token !== null)
            $dungeon->placeToken($token, new Position(-1, 0));

        return $dungeon;
    }
}
