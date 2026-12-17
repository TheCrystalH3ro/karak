<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Game\Application\Command\AttackCommand;
use App\Game\Application\Command\MoveCommand;
use App\Game\Application\Event\CombatResultEvent;
use App\Game\Application\Event\DiceRollEvent;
use App\Game\Application\Event\GameEvent;
use App\Game\Application\Event\TurnChangedEvent;
use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Turn\TurnState;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;
use Symfony\Component\Uid\Uuid;

final class ProcessAttackTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testAttackIsSuccessful() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSession(activeUserId: $user->id());
        $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->turnState());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id()));

        self::assertNotEquals(TurnState::AwaitingAttack, $gameSession->turnState());
    }

    public function testCombatAdvancesTurn() : void
    {
        $userA = $this->fakeUser("Adam");
        $userB = $this->fakeUser("Ben");

        $gameSession = $this->fakeGameSession(activeUserId: $userA->id());

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userA->id(), Direction::West));

        self::assertEquals($userA->id(), $gameSession->activeUserId());
        self::assertEquals(3, $gameSession->movesRemaining());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userA->id()));

        self::assertEquals($userB->id(), $gameSession->activeUserId());
        self::assertEquals(4, $gameSession->movesRemaining());
    }

    public function testMonsterIsRemovedOnVictory() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->id(), 1);
        $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->turnState());

        $snapshot = $this->serializer->deserialize($gameSession->dungeonState());

        self::assertCount(1, $snapshot->tokens());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id()));

        $snapshot = $this->serializer->deserialize($gameSession->dungeonState());

        self::assertCount(0, $snapshot->tokens());
    }

    public function testPlayerLoseHealthAndReturnsOnDefeat()
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->id(), 20);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        $hero = $this->heroOf($heroRecord);
        self::assertEquals(5, $hero->health()->value);
        self::assertEquals(new Position(-1, 0), $hero->position());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id()));

        $hero = $this->heroOf($heroRecord);
        self::assertEquals(4, $hero->health()->value);
        self::assertEquals(new Position(0, 0), $hero->position());
    }

    public function testPlayerKeepsHealthAndReturnsOnDraw()
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->id(), 12);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        $hero = $this->heroOf($heroRecord);
        self::assertEquals(5, $hero->health()->value);
        self::assertEquals(new Position(-1, 0), $hero->position());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id()));

        $hero = $this->heroOf($heroRecord);
        self::assertEquals(5, $hero->health()->value);
        self::assertEquals(new Position(0, 0), $hero->position());
    }

    public function testInvalidAttackIsDismissed() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSessionWithMonster($userA->id(), 1);

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->dungeonState();

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userA->id()));

        $found = $this->findGame($gameSession->id());

        self::assertEquals($userA->id(), $found->activeUserId());
        self::assertEquals($oldState, $found->dungeonState());
    }

    public function testNotUsersTurnAttackIsDismissed() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSessionWithMonster($userA->id(), 1);

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->dungeonState();

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userA->id(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->turnState());

        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userB->id()));

        $found = $this->findGame($gameSession->id());

        self::assertEquals($userA->id(), $found->activeUserId());
        self::assertEquals($oldState, $found->dungeonState());
    }

    public function testAttackIdempotency() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->id(), 20);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));
        $this->handle(new AttackCommand("attack", $gameSession->id(), $user->id()));

        $this->setTurn($gameSession, TurnState::AwaitingAttack, new Position(1, 0));

        $this->handle(new AttackCommand("attack", $gameSession->id(), $user->id()));

        $hero = $this->heroOf($heroRecord);
        self::assertEquals(4, $hero->health()->value);
        self::assertEquals(new Position(0, 0), $hero->position());
    }

    public function testCombatEventsDispatched() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSessionWithMonster($user->id(), 20);
        $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));
        $this->handle(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id()));

        $events = $this->relayedEvents();

        self::assertSame(
            ['PlayerMoved', 'DiceRoll', 'CombatResult', 'TurnChanged'],
            array_map(fn (GameEvent $e) => $e->eventType(), $events)
        );

        self::assertSame([1, 2, 3, 4], array_map(fn (GameEvent $e) => $e->version(), $events));

        [, $dice, $combat, $turn] = $events;

        self::assertInstanceOf(DiceRollEvent::class, $dice);
        self::assertEquals($user->id(), $dice->userId);
        self::assertEquals($gameSession->id(), $dice->sessionId);
        self::assertCount(2, $dice->rolls);

        self::assertInstanceOf(CombatResultEvent::class, $combat);
        self::assertEquals(CombatResult::DEFEAT, $combat->result);
        self::assertEquals(new Position(0, 0), $combat->newPosition);
        self::assertSame(4, $combat->heroHealth);
        self::assertSame(TurnState::Normal, $combat->turnState);
        self::assertNull($combat->loot);

        self::assertInstanceOf(TurnChangedEvent::class, $turn);
        self::assertSame($user->id(), $turn->activeUserId);
        self::assertSame(2, $turn->turnNumber);
    }
}
