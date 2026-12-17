<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Game\Application\Command\MoveCommand;
use App\Game\Application\Port\ProcessedCommands;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Infrastructure\Messaging\LockAcquisitionException;
use App\Game\Infrastructure\Outbox\OutboxMessage;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Lock\LockFactory;

final class CommandPipelineTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testSameCommandIdIsAppliedOnlyOnce(): void
    {
        $user = $this->fakeUser('A');
        $session = $this->fakeGameSessionWithSafeMove(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $this->handle(new MoveCommand('move', $session->id(), $user->id(), Direction::West));
        self::assertSame(3, $session->movesRemaining());

        $this->handle(new MoveCommand('move', $session->id(), $user->id(), Direction::West));
        self::assertSame(3, $session->movesRemaining());

        $this->handle(new MoveCommand('move2', $session->id(), $user->id(), Direction::West));
        self::assertSame(2, $session->movesRemaining());
    }

    public function testAcceptedCommandIsMarkedAndARejectedOneIsNot(): void
    {
        $user = $this->fakeUser('A');
        $session = $this->fakeGameSessionWithSafeMove(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $this->handle(new MoveCommand('accepted', $session->id(), $user->id(), Direction::West));
        $this->handle(new MoveCommand('rejected', $session->id(), $user->id(), Direction::North));

        $processed = self::getContainer()->get(ProcessedCommands::class);

        self::assertTrue($processed->has('accepted'));
        self::assertFalse($processed->has('rejected'));
    }

    public function testStateOutboxAndMarkerAreCommittedTogether(): void
    {
        $user = $this->fakeUser('A');
        $session = $this->fakeGameSessionWithSafeMove(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $this->handle(new MoveCommand('move', $session->id(), $user->id(), Direction::West));

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        self::assertSame(3, $this->findGame($session->id())->movesRemaining());
        self::assertCount(1, $em->getRepository(OutboxMessage::class)->findAll());
        self::assertTrue(self::getContainer()->get(ProcessedCommands::class)->has('move'));
    }

    public function testASessionLockedByAnotherWorkerIsRetriedLater(): void
    {
        $user = $this->fakeUser('A');
        $session = $this->fakeGameSessionWithSafeMove(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $held = self::getContainer()->get(LockFactory::class)->createLock('game-session-' . $session->id());
        $held->acquire();

        try {
            $this->handle(new MoveCommand('move', $session->id(), $user->id(), Direction::West));
            self::fail('Mala vyhodiť LockAcquistionException.');
        } catch (LockAcquisitionException) {
            self::assertSame(4, $session->movesRemaining());
        } finally {
            $held->release();
        }
    }
}
