<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Messaging\Middleware;

use App\Game\Application\Command\MoveCommand;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Infrastructure\Messaging\LockAcquisitionException;
use App\Game\Infrastructure\Messaging\Middleware\GameLockMiddleware;
use DomainException;
use Override;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Throwable;

final class GameLockMiddlewareTest extends TestCase
{
    private LockFactory $locks;
    private GameLockMiddleware $middleware;

    #[Override]
    protected function setUp(): void
    {
        $this->locks = new LockFactory(new InMemoryStore());
        $this->middleware = new GameLockMiddleware($this->locks);
    }

    public function testThrowsWhenTheSessionIsAlreadyLocked(): void
    {
        $held = $this->locks->createLock('game-session-7');
        $held->acquire();
        $next = new CountingMiddleware();

        $thrown = $this->thrownBy(fn () => $this->runCommand($this->received(), $next));

        self::assertInstanceOf(LockAcquisitionException::class, $thrown);
        self::assertSame(0, $next->calls);
    }

    public function testLockIsReleasedAfterSuccess(): void
    {
        $next = new CountingMiddleware();

        $this->runCommand($this->received(), $next);

        self::assertSame(1, $next->calls);
        self::assertTrue($this->locks->createLock('game-session-7')->acquire());
    }

    public function testLockIsReleasedAfterAFailure(): void
    {
        $failing = new CountingMiddleware(effect: fn() => throw new DomainException('boom'));

        $thrown = $this->thrownBy(fn () => $this->runCommand($this->received(), $failing));

        self::assertInstanceOf(DomainException::class, $thrown);
        self::assertSame(1, $failing->calls);
        self::assertTrue($this->locks->createLock('game-session-7')->acquire());
    }

    public function testLockOnOneSessionDoesNotBlockAnother(): void
    {
        $this->locks->createLock('game-session-7')->acquire();
        $next = new CountingMiddleware();

        $this->runCommand($this->received(8), $next);

        self::assertSame(1, $next->calls);
    }

    public function testMessagesThatAreNotBeingConsumedAreNotLocked(): void
    {
        $this->locks->createLock('game-session-7')->acquire();
        $next = new CountingMiddleware();

        $this->runCommand(new Envelope(new MoveCommand('c', 7, 1, Direction::West)), $next);
        $this->runCommand(new Envelope(new \stdClass()), $next);

        self::assertSame(2, $next->calls);
    }

    private function received(int $game = 7): Envelope
    {
        return new Envelope(new MoveCommand('c', $game, 1, Direction::West), [new ReceivedStamp('async')]);
    }

    private function runCommand(Envelope $envelope, CountingMiddleware $next): void
    {
        $this->middleware->handle($envelope, new StackMiddleware($next));
    }

    private function thrownBy(callable $action): ?Throwable
    {
        try {
            $action();
        } catch (Throwable $e) {
            return $e;
        }

        return null;
    }
}
