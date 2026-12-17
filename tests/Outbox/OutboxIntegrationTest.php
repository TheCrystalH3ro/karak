<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Game\Application\Command\MoveCommand;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Infrastructure\Outbox\OutboxMessage;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class OutboxIntegrationTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    /** @return list<OutboxMessage> */
    private function outboxRows(): array
    {
        return self::getContainer()->get(EntityManagerInterface::class)->getRepository(OutboxMessage::class)->findAll();
    }

    public function testCommandStoresVersionedEventsInTheSameCommitAsTheState(): void
    {
        $user = $this->fakeUser();
        $session = $this->fakeGameSession(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $session->id(), $user->id(), Direction::West));

        $rows = $this->outboxRows();

        self::assertCount(1, $rows);
        self::assertSame('PlayerMoved', $rows[0]->getEventType());
        self::assertSame($session->stateVersion(), $rows[0]->getVersion());
    }

    public function testRejectionIsStoredWithoutVersion(): void
    {
        $user = $this->fakeUser();
        $session = $this->fakeGameSession(activeUserId: $user->id());
        $this->fakeHeroRecord($session, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $session->id(), $user->id(), Direction::East));

        $rows = $this->outboxRows();

        self::assertCount(1, $rows);
        self::assertSame('CommandRejected', $rows[0]->getEventType());
        self::assertNull($rows[0]->getVersion());
        self::assertSame(0, $session->stateVersion());
    }
}
