<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Messaging\Middleware;

use App\Game\Application\Command\MoveCommand;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Infrastructure\Messaging\Middleware\GameTransactionMiddleware;
use App\Game\Infrastructure\Persistence\ProcessedCommand;
use App\Tests\AbstractRepositoryTestCase;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

final class GameTransactionMiddlewareTest extends AbstractRepositoryTestCase
{
    public function testEverythingPersistedInsideTheStackIsCommittedAtTheEnd(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $next = new CountingMiddleware(effect: fn () => $em->persist(new ProcessedCommand('inside')));

        $this->runCommand($em, $next);

        self::assertSame(1, $next->calls);
        self::assertSame(1, $this->storedMarkers($em));
    }

    public function testAFailureRollsEverythingBack(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $next = new CountingMiddleware(effect: function () use ($em): void
        {
            $em->persist(new ProcessedCommand('inside'));
            $em->flush();

            throw new DomainException();
        });

        $thrown = null;

        try {
            $this->runCommand($em, $next);
        } catch (DomainException $e) {
            $thrown = $e;
        }

        self::assertNotNull($thrown);
        self::assertSame(1, $next->calls);
        self::assertSame(0, $this->storedMarkers($em));
    }

    private function received(): Envelope
    {
        return new Envelope(new MoveCommand('c', 7, 1, Direction::West), [new ReceivedStamp('async')]);
    }

    private function storedMarkers(EntityManagerInterface $em): int
    {
        $table = $em->getClassMetadata(ProcessedCommand::class)->getTableName();

        return (int) $em->getConnection()->fetchOne("SELECT COUNT(*) FROM $table");
    }

    private function runCommand(EntityManagerInterface $em, CountingMiddleware $next): void
    {
        (new GameTransactionMiddleware($em))->handle($this->received(), new StackMiddleware($next));
    }
}
