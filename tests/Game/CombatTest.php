<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\MonsterToken;
use App\Entity\Tokens\TreasureToken;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Game\FakeDice;
use App\Game\FakeTileBag;
use App\Service\CombatResolver;
use App\Service\DungeonService;
use App\Tests\Factory\DungeonFactory;
use PHPUnit\Framework\TestCase;

final class CombatTest extends TestCase
{
    public function testCombatWin()
    {
        $dice = new FakeDice();
        $combatResolver = new CombatResolver($dice);

        $monster = new MonsterToken(5);

        $combatResult = $combatResolver->resolveCombat($monster);

        self::assertEquals(CombatResult::VICTORY, $combatResult->result);
    }

    public function testCombatLose()
    {
        $dice = new FakeDice();
        $combatResolver = new CombatResolver($dice);

        $monster = new MonsterToken(20);

        $combatResult = $combatResolver->resolveCombat($monster);

        self::assertEquals(CombatResult::DEFEAT, $combatResult->result);
    }

    public function testCombatDraw()
    {
        $dice = new FakeDice();
        $combatResolver = new CombatResolver($dice);

        $monster = new MonsterToken(12);

        $combatResult = $combatResolver->resolveCombat($monster);

        self::assertEquals(CombatResult::DRAW, $combatResult->result);
    }

    public function testHealthLostOnDefeat()
    {
        $dungeonService = DungeonFactory::createDungeonService();

        $hero = new Hero(new Position(0, 0), 5);

        $monster = new MonsterToken(20);

        $dungeonService->monsterEncounter($hero, $monster, new Position(0, 0), new Position(1, 0));

        self::assertEquals(4, $hero->getHealth());
    }

    public function testPlayerStaysOnVictory()
    {
        $dungeonService = DungeonFactory::createDungeonService();

        $hero = new Hero(new Position(0, 0), 5);

        $moveResult = $dungeonService->movePlayer($hero, Direction::West);
        $dungeonService->playerAttack($hero, $moveResult->from);

        self::assertEquals(new Position(-1, 0), $hero->getPosition());
    }

    public function testPlayerReturnsOnDefeat()
    {
        $dice = new FakeDice();
        $dice->setThrow(1);

        $dungeonService = DungeonFactory::createDungeonServiceWithDice($dice);

        $hero = new Hero(new Position(0, 0), 5);

        $moveResult = $dungeonService->movePlayer($hero, Direction::West);
        $dungeonService->playerAttack($hero, $moveResult->from);

        self::assertEquals(new Position(0, 0), $hero->getPosition());
    }

    public function testPlayerReturnsOnDraw()
    {
        $dungeonService = DungeonFactory::createDungeonService();

        $hero = new Hero(new Position(-1, 0), 5);

        $monster = new MonsterToken(12);

        $dungeonService->monsterEncounter($hero, $monster, new Position(-1, 0), new Position(0, 0));

        self::assertEquals(new Position(0, 0), $hero->getPosition());
        self::assertEquals(5, $hero->getHealth());
    }

    public function testRollCountIncreasesInCombat()
    {
        $dice = new FakeDice();
        $combatResolver = new CombatResolver($dice);

        $monster = new MonsterToken(5);

        self::assertEquals(0, $dice->getRollCount());

        $combatResolver->resolveCombat($monster);

        self::assertEquals(2, $dice->getRollCount());
    }

    public function testTreasureEncounterWontStartCombat()
    {
        $dungeonManager = DungeonFactory::createDungeonManager();

        $dice = new FakeDice();
        $combatResolver = new CombatResolver($dice);

        $tileBag = new FakeTileBag();

        $dungeonService = new DungeonService($dungeonManager, $combatResolver, $tileBag);

        $tile = new TunnelTile([Direction::East]);

        $dungeonManager->placeTile(new Position(0, 0), Direction::West, $tile);

        $treasureToken = new TreasureToken(1);

        $dungeonManager->placeTokenAt($treasureToken, new Position(-1, 0));

        $player = new Hero(new Position(0, 0), 5);

        $moveResult = $dungeonService->movePlayer($player, Direction::West);

        self::assertFalse($moveResult->startedCombat);
    }

    public function testMoveToMonsterTokenStartsCombat()
    {
        $dungeonService = DungeonFactory::createDungeonService();

        $hero = new Hero(new Position(0, 0), 5);

        $moveResult = $dungeonService->movePlayer($hero, Direction::West);

        self::assertTrue($moveResult->startedCombat);
    }
}
