<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Turn;

use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnRules;
use App\Game\Domain\Turn\TurnState;
use PHPUnit\Framework\TestCase;

final class TurnRulesTest extends TestCase
{
    public function testRules(): void
    {
        $a = new PlayerId(1);
        $b = new PlayerId(2);

        self::assertSame(RejectionReason::GameFinished, TurnRules::check(GameStatus::Finished, $a, TurnState::Normal, $a, TurnAction::Move));
        self::assertSame(RejectionReason::NotYourTurn, TurnRules::check(GameStatus::Active, $a, TurnState::Normal, $b, TurnAction::Move));
        self::assertNull(TurnRules::check(GameStatus::Active, $a, TurnState::Normal, $a, TurnAction::Move));
        self::assertNull(TurnRules::check(GameStatus::Active, $a, TurnState::AwaitingAttack, $a, TurnAction::Attack));
        self::assertNull(TurnRules::check(GameStatus::Active, $a, TurnState::AwaitingLootChoice, $a, TurnAction::ResolveLoot));
        self::assertSame(RejectionReason::AwaitingAttack, TurnRules::check(GameStatus::Active, $a, TurnState::AwaitingAttack, $a, TurnAction::Move));
        self::assertSame(RejectionReason::AwaitingLootChoice, TurnRules::check(GameStatus::Active, $a, TurnState::AwaitingLootChoice, $a, TurnAction::PickUp));
        self::assertSame(RejectionReason::NotAwaitingAttack, TurnRules::check(GameStatus::Active, $a, TurnState::Normal, $a, TurnAction::Attack));
        self::assertSame(RejectionReason::NotAwaitingLootChoice, TurnRules::check(GameStatus::Active, $a, TurnState::Normal, $a, TurnAction::ResolveLoot));
        self::assertSame(RejectionReason::AwaitingAttack, TurnRules::check(GameStatus::Active, $a, TurnState::AwaitingAttack, $a, TurnAction::ResolveLoot));
    }

    public function testEveryActionHasARequiredState(): void
    {
        self::assertSame(TurnState::Normal, TurnAction::Move->requiredState());
        self::assertSame(TurnState::Normal, TurnAction::PickUp->requiredState());
        self::assertSame(TurnState::Normal, TurnAction::OpenChest->requiredState());
        self::assertSame(TurnState::AwaitingAttack, TurnAction::Attack->requiredState());
        self::assertSame(TurnState::AwaitingLootChoice, TurnAction::ResolveLoot->requiredState());
    }
}
