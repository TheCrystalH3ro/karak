<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Exceptions\LockAcquisitionException;
use App\Message\Command\ActionCommand;
use App\Service\AbstractGameActionService;
use Symfony\Component\Lock\LockFactory;

abstract class LockingActionHandler
{
    public function __construct(private readonly LockFactory $lockFactory) {}

    protected function runLocked(ActionCommand $command, AbstractGameActionService $service) : void
    {
        $lock = $this->lockFactory->createLock('game-session-' . $command->sessionId);

        if (!$lock->acquire())
            throw new LockAcquisitionException($command->sessionId);

        try {
            $service->execute($command);
        } finally {
            $lock->release();
        }
    }
}
