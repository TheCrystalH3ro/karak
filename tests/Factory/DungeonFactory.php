<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Entity\Tiles\TunnelTile;
use App\Enums\Direction;
use App\Game\Dice;
use App\Game\FakeDice;
use App\Game\FakeTileBag;
use App\Game\FakeTokenBag;
use App\Manager\DungeonManager;
use App\Service\CombatResolver;
use App\Service\DungeonService;

final class DungeonFactory
{
    public static function createDungeonManager() : DungeonManager
    {
        $tokenBag = new FakeTokenBag();

        $dungeon = new DungeonManager([], [], $tokenBag);

        $exits = [
            Direction::North,
            Direction::West
        ];

        $startTile = new TunnelTile($exits);

        $dungeon->placeStartTile($startTile);

        return $dungeon;
    }

    public static function createDungeonService() : DungeonService
    {
        $dice = new FakeDice();
        return self::createDungeonServiceWithDice($dice);
    }

    public static function createDungeonServiceWithDice(Dice $dice) : DungeonService
    {
        $dungeonManager = self::createDungeonManager();

        $combatResolver = new CombatResolver($dice);

        $tileBag = new FakeTileBag();

        return new DungeonService($dungeonManager, $combatResolver, $tileBag);
    }
}
