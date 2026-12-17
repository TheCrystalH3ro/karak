<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Game\Domain\Combat\CombatResolver;
use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\Exceptions\InvalidTokenException;
use App\Game\Domain\Combat\Strength;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Item\Weapon;
use App\Game\Infrastructure\Fake\FakeDice;
use App\Tests\Factory\DungeonFactory;
use PHPUnit\Framework\TestCase;

final class CombatTest extends TestCase
{
    public function testCombatWin()
    {
        self::assertSame(CombatResult::VICTORY, CombatResolver::resolve(Strength::of(5), new FakeDice())->result);
    }

    public function testCombatLose()
    {
        self::assertSame(CombatResult::DEFEAT, CombatResolver::resolve(Strength::of(20), new FakeDice())->result);
    }

    public function testCombatDraw()
    {
        self::assertSame(CombatResult::DRAW, CombatResolver::resolve(Strength::of(12), new FakeDice())->result);
    }

    public function testRollCountIncreasesInCombat()
    {
        $dice = new FakeDice();

        self::assertSame(0, $dice->rollCount());

        CombatResolver::resolve(Strength::of(5), $dice);

        self::assertEquals(2, $dice->rollCount());
    }

    public function testVictoryRemovesTheMonsterAndReturnsTheDrop(): void
    {
        $dungeon = DungeonFactory::withTunnelWest(new MonsterToken(1, new Weapon(2)));

        $fight = $dungeon->fight(new Position(-1, 0), new FakeDice());

        self::assertSame(CombatResult::VICTORY, $fight->result);
        self::assertSame([6, 6], $fight->rolls->values());
        self::assertEquals(new Weapon(2), $fight->drop);
        self::assertNull($dungeon->tokenAt(new Position(-1, 0)));
    }

    public function testDefeatKeepsTheMonsterAndHasNoDrop(): void
    {
        $dice = new FakeDice();
        $dice->setThrow(1);
        $dungeon = DungeonFactory::withTunnelWest(new MonsterToken(20, new Weapon(2)));

        $fight = $dungeon->fight(new Position(-1, 0), $dice);

        self::assertSame(CombatResult::DEFEAT, $fight->result);
        self::assertSame([1, 1], $fight->rolls->values());
        self::assertNull($fight->drop);
        self::assertNotNull($dungeon->tokenAt(new Position(-1, 0)));
    }

    public function testFightWithoutMonsterIsRejected(): void
    {
        $this->expectException(InvalidTokenException::class);

        DungeonFactory::withTunnelWest()->fight(new Position(-1, 0), new FakeDice());
    }
}
