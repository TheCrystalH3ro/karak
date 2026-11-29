<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\Command\PickupItemCommand;
use App\Service\ProcessPickupService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PickupMessageHandler extends LockingActionHandler
{
    public function __construct(
        private readonly ProcessPickupService $service,
        LockFactory $lockFactory
    )
    {
        parent::__construct($lockFactory);
    }

    public function __invoke(PickupItemCommand $command) : void
    {
        $this->runLocked($command, $this->service);
    }
}
