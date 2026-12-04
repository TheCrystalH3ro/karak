<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Enums\Direction;
use App\Game\Infrastructure\Outbox\OutboxMessage;
use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class OutboxIntegrationTest extends AbstractRepositoryTestCase
{
    /** @return list<OutboxMessage> */
    private function outboxRows(): array
    {
        return self::getContainer()->get(EntityManagerInterface::class)->getRepository(OutboxMessage::class)->findAll();
    }

    public function testCommandStoresVersionedEventsInTheSameCommitAsTheState(): void
    {
        $user = $this->fakeUser();
        $session = $this->fakeGameSession(activeUserId: $user->getId());
        $this->fakeHeroRecord($session, $user);

        self::getContainer()->get(ProcessMoveService::class)
            ->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $session->getId(), $user->getId(), Direction::West));

        $rows = $this->outboxRows();

        self::assertCount(1, $rows);
        self::assertSame('PlayerMoved', $rows[0]->getEventType());
        self::assertSame($session->getStateVersion(), $rows[0]->getVersion());
    }

    public function testRejectionIsStoredWithoutVersion(): void
    {
        $user = $this->fakeUser();
        $session = $this->fakeGameSession(activeUserId: $user->getId());
        $this->fakeHeroRecord($session, $user);

        self::getContainer()->get(ProcessMoveService::class)
            ->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $session->getId(), $user->getId(), Direction::East));

        $rows = $this->outboxRows();

        self::assertCount(1, $rows);
        self::assertSame('CommandRejected', $rows[0]->getEventType());
        self::assertNull($rows[0]->getVersion());
        self::assertSame(0, $session->getStateVersion());
    }
}
