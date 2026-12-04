<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Common\Position;
use App\Entity\Inventory;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Enums\TurnState;
use App\Events\CombatResultEvent;
use App\Events\DiceRollEvent;
use App\Events\GameEvent;
use App\Events\TurnChangedEvent;
use App\Message\Command\AttackCommand;
use App\Message\Command\MoveCommand;
use App\Service\ProcessAttackService;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Symfony\Component\Uid\Uuid;

final class ProcessAttackTest extends AbstractRepositoryTestCase
{
    public function testAttackIsSuccessful() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSession(activeUserId: $user->getId());
        $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->getTurnState());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId()));

        self::assertNotEquals(TurnState::AwaitingAttack, $gameSession->getTurnState());
    }

    public function testCombatAdvancesTurn() : void
    {
        $userA = $this->fakeUser("Adam");
        $userB = $this->fakeUser("Ben");

        $gameSession = $this->fakeGameSession(activeUserId: $userA->getId());

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userA->getId(), Direction::West));

        self::assertEquals($userA->getId(), $gameSession->getActiveUserId());
        self::assertEquals(3, $gameSession->getMovesRemaining());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userA->getId()));

        self::assertEquals($userB->getId(), $gameSession->getActiveUserId());
        self::assertEquals(4, $gameSession->getMovesRemaining());
    }

    public function testMonsterIsRemovedOnVictory() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->getId(), 1);
        $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->getTurnState());

        $record = $this->serializer->deserialize($gameSession->getDungeonState());

        self::assertCount(1, $record->getTokens());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId()));

        $record = $this->serializer->deserialize($gameSession->getDungeonState());

        self::assertCount(0, $record->getTokens());
    }

    public function testPlayerLoseHealthAndReturnsOnDefeat()
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->getId(), 20);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        $hero = $heroRecord->toHero(new Inventory());
        self::assertEquals(5, $hero->getHealth());
        self::assertEquals(new Position(-1, 0), $hero->getPosition());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId()));

        $hero = $heroRecord->toHero(new Inventory());
        self::assertEquals(4, $hero->getHealth());
        self::assertEquals(new Position(0, 0), $hero->getPosition());
    }

    public function testPlayerKeepsHealthAndReturnsOnDraw()
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->getId(), 12);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        $hero = $heroRecord->toHero(new Inventory());
        self::assertEquals(5, $hero->getHealth());
        self::assertEquals(new Position(-1, 0), $hero->getPosition());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId()));

        $hero = $heroRecord->toHero(new Inventory());
        self::assertEquals(5, $hero->getHealth());
        self::assertEquals(new Position(0, 0), $hero->getPosition());
    }

    public function testInvalidAttackIsDismissed() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSessionWithMonster($userA->getId(), 1);

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->getDungeonState();

        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userA->getId()));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals($userA->getId(), $found->getActiveUserId());
        self::assertEquals($oldState, $found->getDungeonState());
    }

    public function testNotUsersTurnAttackIsDismissed() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSessionWithMonster($userA->getId(), 1);

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->getDungeonState();

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userA->getId(), Direction::West));

        self::assertEquals(TurnState::AwaitingAttack, $gameSession->getTurnState());

        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userB->getId()));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals($userA->getId(), $found->getActiveUserId());
        self::assertEquals($oldState, $found->getDungeonState());
    }

    public function testAttackIdempotency() : void
    {
        $user = $this->fakeUser("John");
        $gameSession = $this->fakeGameSessionWithMonster($user->getId(), 20);
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));
        $attackService->execute(new AttackCommand("attack", $gameSession->getId(), $user->getId()));

        $gameSession->enterCombat(new Position(1, 0));

        $attackService->execute(new AttackCommand("attack", $gameSession->getId(), $user->getId()));

        $hero = $heroRecord->toHero(new Inventory());
        self::assertEquals(4, $hero->getHealth());
        self::assertEquals(new Position(0, 0), $hero->getPosition());
    }

    public function testCombatEventsDispatched() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSessionWithMonster($user->getId(), 20);
        $this->fakeHeroRecord($gameSession, $user);

        $moveService = self::getContainer()->get(ProcessMoveService::class);
        $attackService = self::getContainer()->get(ProcessAttackService::class);

        $moveService->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));
        $attackService->execute(new AttackCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId()));

        $events = $this->relayedEvents();

        self::assertSame(
            ['PlayerMoved', 'DiceRoll', 'CombatResult', 'TurnChanged'],
            array_map(fn (GameEvent $e) => $e->getEventType(), $events)
        );

        self::assertSame([1, 2, 3, 4], array_map(fn (GameEvent $e) => $e->getVersion(), $events));

        [, $dice, $combat, $turn] = $events;

        self::assertInstanceOf(DiceRollEvent::class, $dice);
        self::assertEquals($user->getId(), $dice->userId);
        self::assertEquals($gameSession->getId(), $dice->sessionId);
        self::assertCount(2, $dice->rolls);

        self::assertInstanceOf(CombatResultEvent::class, $combat);
        self::assertEquals(CombatResult::DEFEAT, $combat->result);
        self::assertEquals(new Position(0, 0), $combat->newPosition);
        self::assertSame(4, $combat->heroHealth);
        self::assertSame(TurnState::Normal, $combat->turnState);
        self::assertNull($combat->loot);

        self::assertInstanceOf(TurnChangedEvent::class, $turn);
        self::assertSame($user->getId(), $turn->activeUserId);
        self::assertSame(2, $turn->turnNumber);
    }
}
