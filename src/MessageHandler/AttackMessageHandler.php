<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Exceptions\LockAcquisitionException;
use App\Message\Command\AttackCommand;
use App\Service\ProcessAttackService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class AttackMessageHandler
{
    public function __construct(
        private readonly ProcessAttackService $service,
        private readonly LockFactory $lockFactory
    ) {
    }

    public function __invoke(AttackCommand $command)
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
