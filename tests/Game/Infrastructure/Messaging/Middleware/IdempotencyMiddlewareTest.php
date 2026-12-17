<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Messaging\Middleware;

use App\Game\Application\Command\MoveCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Infrastructure\Fake\InMemoryProcessedCommands;
use App\Game\Infrastructure\Messaging\Middleware\IdempotencyMiddleware;
use Override;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

final class IdempotencyMiddlewareTest extends TestCase
{
    private InMemoryProcessedCommands $processed;
    private IdempotencyMiddleware $middleware;

    #[Override]
    protected function setUp(): void
    {
        $this->processed = new InMemoryProcessedCommands();
        $this->middleware = new IdempotencyMiddleware($this->processed);
    }

    public function testAcceptedCommandIsMarkedAndNotRunAgain(): void
    {
        $next = new CountingMiddleware(CommandOutcome::Accepted);

        $this->runCommand($this->received(), $next);
        $this->runCommand($this->received(), $next);

        self::assertSame(1, $next->calls);
        self::assertTrue($this->processed->has('cmd-1'));
    }

    public function testRejectedAndIgnoredCommandsAreNotMarked(): void
    {
        $this->runCommand($this->received('rejected'), new CountingMiddleware(CommandOutcome::Rejected));
        $this->runCommand($this->received('ignored'), new CountingMiddleware(CommandOutcome::Ignored));

        self::assertFalse($this->processed->has('rejected'));
        self::assertFalse($this->processed->has('ignored'));
    }

    public function testADifferentCommandIdIsHandled(): void
    {
        $next = new CountingMiddleware(CommandOutcome::Accepted);

        $this->runCommand($this->received('a'), $next);
        $this->runCommand($this->received('b'), $next);

        self::assertSame(2, $next->calls);
    }

    public function testMessagesThatAreNotBeingConsumedPassThrough(): void
    {
        $next = new CountingMiddleware(CommandOutcome::Accepted);

        $this->runCommand(new Envelope(new MoveCommand('cmd-1', 7, 1, Direction::West)), $next);

        self::assertSame(1, $next->calls);
        self::assertFalse($this->processed->has('cmd-1'));
    }

    private function received(string $commandId = 'cmd-1'): Envelope
    {
        return new Envelope(new MoveCommand($commandId, 7, 1, Direction::West), [new ReceivedStamp('async')]);
    }

    private function runCommand(Envelope $envelope, CountingMiddleware $next): void
    {
        $this->middleware->handle($envelope, new StackMiddleware($next));
    }
}
