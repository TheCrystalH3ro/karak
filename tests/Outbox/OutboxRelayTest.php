<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Game\Application\Event\GameEvent;
use App\Game\Application\Event\TurnChangedEvent;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Outbox\DoctrineEventOutbox;
use App\Game\Infrastructure\Outbox\OutboxMessage;
use App\Game\Infrastructure\Outbox\OutboxMessageRepository;
use App\Game\Infrastructure\Outbox\OutboxRelay;
use App\Game\Infrastructure\Outbox\PhpOutboxEventSerializer;
use App\Game\Infrastructure\Persistence\UnitOfWorkInterface;
use App\Shared\Infrastructure\SystemClock;
use App\Tests\AbstractRepositoryTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Psr\Log\NullLogger;

final class OutboxRelayTest extends AbstractRepositoryTestCase
{
    private EntityManagerInterface $manager;
    private RecordingEventBus $bus;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = self::getContainer()->get(EntityManagerInterface::class);
        $this->bus = new RecordingEventBus();
    }

    private function event(int $session, int $version): TurnChangedEvent
    {
        $event = new TurnChangedEvent($session, "cmd-$version", 5, TurnState::Normal, 4, $version);
        $event->stamp($version);

        return $event;
    }

    private function append(GameEvent ...$events): void
    {
        $outbox = new DoctrineEventOutbox($this->manager, new PhpOutboxEventSerializer(), new SystemClock());

        foreach ($events as $event)
            $outbox->append($event);

        $this->manager->flush();
    }

    private function repository(): OutboxMessageRepository
    {
        return new OutboxMessageRepository(self::getContainer()->get('doctrine'));
    }

    private function relay(): OutboxRelay
    {
        return new OutboxRelay(
            $this->repository(),
            $this->bus,
            new PhpOutboxEventSerializer(),
            self::getContainer()->get(UnitOfWorkInterface::class),
            new SystemClock(),
            new NullLogger()
        );
    }

    private function versions(): array
    {
        return array_map(fn (GameEvent $e) => $e->version(), $this->bus->dispatched);
    }

    public function testDispatchesInOrderAndMarksPublished(): void
    {
        $a = $this->event(1, 1);
        $b = $this->event(1, 2);
        $this->append($a, $b);

        self::assertSame(2, $this->relay()->publishPending());
        self::assertSame([$a->eventId, $b->eventId], array_map(fn (GameEvent $e) => $e->eventId, $this->bus->dispatched));
        self::assertSame(0, $this->relay()->publishPending());
    }

    public function testFailureBlocksOnlyThatSessionAndResumesInOrder(): void
    {
        $this->append($this->event(1, 1), $this->event(1, 2), $this->event(2, 1));
        $this->bus->failWhen = fn (GameEvent $e) => $e->sessionId === 1;

        $this->relay()->publishPending();
        self::assertSame([2], array_map(fn (GameEvent $e) => $e->sessionId, $this->bus->dispatched));

        $this->bus->failWhen = null;
        $this->relay()->publishPending();

        self::assertSame(
            [[2, 1], [1, 1], [1, 2]],
            array_map(fn (GameEvent $e) => [$e->sessionId, $e->version()], $this->bus->dispatched)
        );
    }

    public function testPermanentlyFailedMessageDoesNotBlockLaterOnes(): void
    {
        $this->append($this->event(1, 1), $this->event(1, 2));
        $this->bus->failWhen = fn (GameEvent $e) => $e->version() === 1;

        for ($i = 0; $i < OutboxRelay::MAX_ATTEMPTS; $i++)
        {
            $this->relay()->publishPending();
        }

        self::assertSame([2], $this->versions());
        self::assertSame(0, $this->relay()->publishPending());
    }

    public function testUndeserializableRowIsSkippedAfterMaxAttempts(): void
    {
        $this->manager->persist(new OutboxMessage($this->event(1, 1), '###', new \DateTimeImmutable()));
        $this->manager->flush();
        $this->append($this->event(1, 2));

        for ($i = 0; $i < OutboxRelay::MAX_ATTEMPTS; $i++)
        {
            $this->relay()->publishPending();
        }

        self::assertSame([2], $this->versions());
    }
}
