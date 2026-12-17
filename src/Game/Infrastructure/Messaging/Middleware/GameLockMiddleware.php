<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging\Middleware;

use App\Game\Infrastructure\Messaging\LockAcquisitionException;
use Override;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

final class GameLockMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LockFactory $locks
    ) {}

    #[Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $command = HandledCommand::from($envelope);

        if ($command === null)
            return $stack->next()->handle($envelope, $stack);

        $lock = $this->locks->createLock('game-session-' . $command->sessionId);

        if (!$lock->acquire())
            throw new LockAcquisitionException($command->sessionId);

        try {
            return $stack->next()->handle($envelope, $stack);
        } finally {
            $lock->release();
        }
    }
}
