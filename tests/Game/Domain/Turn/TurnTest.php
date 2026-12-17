<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Turn;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnState;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TurnTest extends TestCase
{
    public function testStartBeginsInTheNormalPhaseWithAllMoves(): void
    {
        $turn = Turn::start(new PlayerId(1));

        self::assertSame(TurnState::Normal, $turn->state());
        self::assertSame(4, $turn->movesRemaining);
        self::assertSame(1, $turn->number);
        self::assertNull($turn->retreatPosition());
        self::assertNull($turn->pendingItem());
    }

    public function testEnteringCombatReturnsANewTurnAndKeepsTheOriginal(): void
    {
        $turn = Turn::start(new PlayerId(1));
        $combat = $turn->enterCombat(new Position(0, 0));

        self::assertSame(TurnState::Normal, $turn->state());
        self::assertSame(TurnState::AwaitingAttack, $combat->state());
        self::assertEquals(new Position(0, 0), $combat->retreatPosition());
    }

    public function testExhaustedOnlyWhenMovesAreSpentInTheNormalPhase(): void
    {
        $normal = Turn::restore(new PlayerId(1), 1, TurnState::Normal, null, null, 1)->consumeMove();
        $fighting = Turn::restore(new PlayerId(1), 1, TurnState::AwaitingAttack, new Position(0, 0), null, 1)->consumeMove();

        self::assertTrue($normal->isExhausted());
        self::assertFalse($fighting->isExhausted());
    }

    public function testEndRotatesToTheNextPlayerAndResets(): void
    {
        [$a, $b] = $this->players();

        $next = Turn::start($a)->enterCombat(new Position(0, 0))->consumeMove()->end([$a, $b]);

        self::assertTrue($next->active->equals($b));
        self::assertSame(4, $next->movesRemaining);
        self::assertSame(2, $next->number);
        self::assertSame(TurnState::Normal, $next->state());
        self::assertNull($next->retreatPosition());
    }

    public function testRotationWrapsAround(): void
    {
        [$a, $b] = $this->players();

        self::assertTrue(Turn::start($b)->end([$a, $b])->active->equals($a));
    }

    public function testAwaitingAttackWithoutARetreatPositionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Turn::restore(new PlayerId(1), 3, TurnState::AwaitingAttack, null, null, 1);
    }

    public function testAwaitingLootChoiceWithoutAnItemIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Turn::restore(new PlayerId(1), 3, TurnState::AwaitingLootChoice, null, null, 1);
    }

    public function testLootChoicePhaseCarriesTheItem(): void
    {
        $turn = Turn::restore(new PlayerId(1), 3, TurnState::AwaitingLootChoice, null, new Weapon(3), 1);

        self::assertEquals(new Weapon(3), $turn->pendingItem());
    }

    private function players(): array
    {
        return [new PlayerId(1), new PlayerId(2)];
    }
}
