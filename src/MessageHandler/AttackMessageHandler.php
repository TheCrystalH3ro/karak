<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\Command\AttackCommand;
use App\Service\ProcessAttackService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class AttackMessageHandler extends LockingActionHandler
{
    public function __construct(
        private readonly ProcessAttackService $service,
        LockFactory $lockFactory
    )
    {
        parent::__construct($lockFactory);
    }

    public function __invoke(AttackCommand $command)
    {
        $this->runLocked($command, $this->service);
    }
}
