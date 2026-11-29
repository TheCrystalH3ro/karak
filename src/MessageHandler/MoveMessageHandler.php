<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class MoveMessageHandler extends LockingActionHandler
{
    public function __construct(
        private readonly ProcessMoveService $service,
        LockFactory $lockFactory
    )
    {
        parent::__construct($lockFactory);
    }

    public function __invoke(MoveCommand $command) : void
    {
        $this->runLocked($command, $this->service);
    }
}
