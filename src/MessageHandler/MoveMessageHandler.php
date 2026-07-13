<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Exceptions\LockAcquisitionException;
use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class MoveMessageHandler
{
    public function __construct(
        private readonly ProcessMoveService $service,
        private readonly LockFactory $lockFactory
    ) {
    }

    public function __invoke(MoveCommand $command) : void
    {
        $lock = $this->lockFactory->createLock('game-session-' . $command->sessionId);

        if (!$lock->acquire())
            throw new LockAcquisitionException($command->sessionId);

        try {
            $this->service->execute($command);
        } finally {
            $lock->release();
        }

    }
}
